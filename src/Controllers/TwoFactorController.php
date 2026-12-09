<?php

namespace AliAkel\Admin\Controllers;

use AliAkel\Admin\Auth\TwoFactor;
use AliAkel\Admin\Facades\Admin;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    const PENDING_SECRET = 'admin_two_factor_pending_secret';

    /**
     * Setup, code prompt or settings, depending on where the user stands.
     */
    public function show(Request $request)
    {
        $user = $this->user();

        if (TwoFactor::enabled($user)) {
            return response()->view('admin::two-factor', [
                'step' => TwoFactor::passed($user) ? 'manage' : 'challenge',
            ])->header('Cache-Control', 'no-store');
        }

        $secret = $request->session()->get(self::PENDING_SECRET) ?: TwoFactor::generateSecret();
        $request->session()->put(self::PENDING_SECRET, $secret);

        return response()->view('admin::two-factor', [
            'step'   => 'setup',
            'secret' => $secret,
            'qrCode' => TwoFactor::qrCode($user, $secret),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Second step of the login.
     */
    public function verify(Request $request)
    {
        $user = $this->user();

        $this->checkCode($request, $user);

        TwoFactor::markPassed($user);
        $this->trustDeviceIfAsked($request, $user);

        return redirect()->intended(admin_url('/'));
    }

    /**
     * Finish the setup.
     */
    public function enable(Request $request)
    {
        $user = $this->user();

        // Never replace an existing secret here: the caller may not have passed the second step.
        abort_if(TwoFactor::enabled($user), 403);

        $secret = $request->session()->get(self::PENDING_SECRET);
        $code = preg_replace('/\s+/', '', $this->code($request));
        $recoveryCodes = $secret ? TwoFactor::enable($user, $secret, $code) : null;

        if (!$recoveryCodes) {
            $this->fail(trans('aliakel-admin::admin.two_factor_invalid'));
        }

        $request->session()->forget(self::PENDING_SECRET);
        TwoFactor::markPassed($user);
        $this->trustDeviceIfAsked($request, $user);

        return redirect(admin_url('auth/two-factor'))->with('two_factor_recovery_codes', $recoveryCodes);
    }

    /**
     * Turn it off, or start over with a new device when two-factor is forced.
     */
    public function disable(Request $request)
    {
        $user = $this->user();

        $this->checkCode($request, $user);

        TwoFactor::disable($user);
        $request->session()->forget(TwoFactor::SESSION_KEY);

        return redirect(admin_url('/'));
    }

    protected function trustDeviceIfAsked(Request $request, $user): void
    {
        if ($request->boolean('trust_device')) {
            TwoFactor::trustDevice($user->fresh());
        }
    }

    protected function user()
    {
        $user = Admin::user();

        abort_unless(TwoFactor::available($user), 404);

        return $user;
    }

    protected function code(Request $request): string
    {
        $code = $request->input('code');

        return is_string($code) ? $code : '';
    }

    protected function checkCode(Request $request, $user): void
    {
        $key = 'admin-two-factor:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->fail(trans('aliakel-admin::admin.too_many_attempts', ['seconds' => RateLimiter::availableIn($key)]));
        }

        RateLimiter::hit($key, 300);

        if (!TwoFactor::verify($user, $this->code($request))) {
            $this->fail(trans('aliakel-admin::admin.two_factor_invalid'));
        }

        RateLimiter::clear($key);
    }

    protected function fail(string $message): void
    {
        throw ValidationException::withMessages(['code' => $message])->redirectTo(admin_url('auth/two-factor'));
    }
}
