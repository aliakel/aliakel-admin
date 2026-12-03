<?php

namespace AliAkel\Admin\Middleware;

use Closure;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ThrottleLogin
{
    /**
     * Limit login attempts per IP address. Successful logins count too, otherwise
     * anyone with an account could reset the counter between guesses.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $maxAttempts = (int) config('admin.login_throttle.max_attempts', 5);

        if ($maxAttempts <= 0) {
            return $next($request);
        }

        $key = 'admin-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw ValidationException::withMessages([
                'username' => trans('aliakel-admin::admin.too_many_attempts', ['seconds' => RateLimiter::availableIn($key)]),
            ])->status(429)->redirectTo(admin_url('auth/login'));
        }

        RateLimiter::hit($key, (int) config('admin.login_throttle.decay_seconds', 60));

        return $next($request);
    }
}
