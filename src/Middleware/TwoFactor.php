<?php

namespace AliAkel\Admin\Middleware;

use AliAkel\Admin\Auth\TwoFactor as TwoFactorAuth;
use AliAkel\Admin\Facades\Admin;
use Closure;

class TwoFactor
{
    /**
     * Hold a logged-in user at the two-factor page until the second step is done.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = Admin::user();

        if (!TwoFactorAuth::available($user) || $this->shouldPassThrough($request)) {
            return $next($request);
        }

        if (TwoFactorAuth::enabled($user) ? TwoFactorAuth::passed($user) : !TwoFactorAuth::forced()) {
            return $next($request);
        }

        if (TwoFactorAuth::enabled($user) && TwoFactorAuth::deviceTrusted($user)) {
            TwoFactorAuth::markPassed($user);

            return $next($request);
        }

        if ($request->expectsJson() || ($request->ajax() && !$request->pjax())) {
            abort(403, trans('aliakel-admin::admin.two_factor_required'));
        }

        return redirect()->guest(admin_url('auth/two-factor'));
    }

    /**
     * @param \Illuminate\Http\Request $request
     *
     * @return bool
     */
    protected function shouldPassThrough($request)
    {
        foreach (['auth/two-factor', 'auth/two-factor/*', 'auth/login', 'auth/logout', 'locale/*'] as $path) {
            if ($request->is(trim(admin_base_path($path), '/'))) {
                return true;
            }
        }

        return false;
    }
}
