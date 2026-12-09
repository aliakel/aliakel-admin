<?php

namespace AliAkel\Admin\Auth;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Authenticator-app (TOTP) two-factor authentication for admin users.
 *
 * Works on the raw columns, so a custom users_model needs no trait or casts.
 */
class TwoFactor
{
    const SESSION_KEY = 'admin_two_factor_passed';

    /**
     * Whether two-factor applies to this user. False until the migration has run:
     * without the columns nobody could enrol, so enforcing it would lock everyone out.
     */
    public static function available($user): bool
    {
        return config('admin.two_factor.enable')
            && $user instanceof Model
            && array_key_exists('two_factor_secret', $user->getAttributes());
    }

    public static function forced(): bool
    {
        return (bool) config('admin.two_factor.force');
    }

    public static function enabled(Model $user): bool
    {
        return !empty($user->getAttributes()['two_factor_secret']);
    }

    /**
     * Whether this session already passed the second step.
     */
    public static function passed(Model $user): bool
    {
        return static::enabled($user)
            && hash_equals(static::sessionToken($user), (string) session(self::SESSION_KEY));
    }

    public static function markPassed(Model $user): void
    {
        session()->regenerate();
        session()->put(self::SESSION_KEY, static::sessionToken($user));
    }

    /**
     * Tied to the user and the current secret, so enrolling again ends older sessions' access.
     */
    protected static function sessionToken(Model $user): string
    {
        return hash('sha256', $user->getKey().'|'.$user->getAttributes()['two_factor_secret']);
    }

    /**
     * Days a browser may skip the code after "Trust this device" (0: never).
     */
    public static function trustDays(): int
    {
        return max(0, (int) config('admin.two_factor.trust_days'));
    }

    /**
     * Remember this browser. The cookie is signed with the app key and tied to the
     * current secret and password, so resetting two-factor or changing the password
     * stops every trusted device.
     */
    public static function trustDevice(Model $user): void
    {
        if (!$days = static::trustDays()) {
            return;
        }

        $expires = now()->addDays($days)->getTimestamp();

        Cookie::queue(Cookie::make(
            static::trustCookieName($user),
            $expires.'|'.static::trustSignature($user, $expires),
            $days * 1440,
            admin_base_path(),
            null,
            request()->secure() ?: null,
            true,
            false,
            'lax'
        ));
    }

    public static function deviceTrusted(Model $user): bool
    {
        $parts = explode('|', (string) request()->cookie(static::trustCookieName($user)), 2);

        if (!static::trustDays() || count($parts) !== 2 || !ctype_digit($parts[0])) {
            return false;
        }

        [$expires, $signature] = $parts;

        return (int) $expires > now()->getTimestamp()
            && (int) $expires <= now()->addDays(static::trustDays())->getTimestamp()
            && hash_equals(static::trustSignature($user, (int) $expires), $signature);
    }

    protected static function trustCookieName(Model $user): string
    {
        return 'admin_2fa_trust_'.$user->getKey();
    }

    protected static function trustSignature(Model $user, int $expires): string
    {
        $attributes = $user->getAttributes();

        return hash_hmac('sha256', implode('|', [
            $user->getKey(),
            $expires,
            $attributes['two_factor_secret'] ?? '',
            $attributes['password'] ?? '',
        ]), (string) config('app.key'));
    }

    public static function generateSecret(): string
    {
        return (new Google2FA())->generateSecretKey(32);
    }

    public static function qrCode(Model $user, string $secret): string
    {
        $url = (new Google2FA())->getQRCodeUrl(
            strip_tags((string) config('admin.name')),
            (string) ($user->username ?? $user->getKey()),
            $secret
        );

        $svg = (new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd())))->writeString($url);

        // Drop the XML declaration, the SVG is inlined in HTML.
        return substr($svg, strpos($svg, '<svg'));
    }

    /**
     * Enrol the user if the code matches the new secret.
     *
     * @return string[]|null Recovery codes, or null when the code is wrong.
     */
    public static function enable(Model $user, string $secret, string $code): ?array
    {
        $timestamp = (new Google2FA())->verifyKeyNewer($secret, $code, 0);

        if ($timestamp === false) {
            return null;
        }

        $recoveryCodes = array_map(function () {
            return strtolower(Str::random(6).'-'.Str::random(6));
        }, range(1, 8));

        $user->forceFill([
            'two_factor_secret'         => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
            'two_factor_last_used'      => $timestamp,
        ])->save();

        return $recoveryCodes;
    }

    public static function disable(Model $user): void
    {
        $user->forceFill([
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_used'      => null,
        ])->save();
    }

    /**
     * Check an authenticator or recovery code. Each code is accepted only once.
     */
    public static function verify(Model $user, string $code): bool
    {
        $code = strtolower(preg_replace('/\s+/', '', $code));

        return $user->getConnection()->transaction(function () use ($user, $code) {
            $locked = $user->newQuery()->lockForUpdate()->find($user->getKey());

            if (!$locked || !static::enabled($locked)) {
                return false;
            }

            $timestamp = (new Google2FA())->verifyKeyNewer(
                Crypt::decryptString($locked->two_factor_secret),
                $code,
                (int) $locked->two_factor_last_used
            );

            if ($timestamp !== false) {
                return $locked->forceFill(['two_factor_last_used' => $timestamp])->save();
            }

            $recoveryCodes = json_decode(Crypt::decryptString($locked->two_factor_recovery_codes), true);

            if (!in_array($code, $recoveryCodes, true)) {
                return false;
            }

            return $locked->forceFill([
                'two_factor_recovery_codes' => Crypt::encryptString(
                    json_encode(array_values(array_diff($recoveryCodes, [$code])))
                ),
            ])->save();
        });
    }
}
