<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Modules\Identity\Models\User;
use App\Shared\Support\PhoneNumber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Named rate limiters (SECURITY-ARCHITECTURE §5). Values live in config/security.php.
 * Authentication limits key on identifier + IP *and* on IP alone, so both a single
 * account being hammered and one client spraying many accounts are throttled.
 * Responses are 429 problem+json with Retry-After.
 */
final class RateLimiters
{
    public static function register(): void
    {
        RateLimiter::for('api', static fn (Request $r): Limit => Limit::perMinute(
            (int) config('api.rate_limits.global_per_minute'),
        )->by('api|'.$r->ip()));

        RateLimiter::for('auth-login', static fn (Request $r): array => self::login($r, 'login'));
        RateLimiter::for('admin-login', static fn (Request $r): array => self::login($r, 'admin_login'));
        RateLimiter::for('admin-mfa', static fn (Request $r): array => [
            Limit::perMinute((int) config('security.rate_limits.admin_mfa.per_user_per_minute'))->by('admin-mfa-u|'.self::subject($r)),
            Limit::perHour((int) config('security.rate_limits.admin_mfa.per_ip_per_hour'))->by('admin-mfa-ip|'.$r->ip()),
        ]);

        RateLimiter::for('auth-register', static fn (Request $r): array => [
            Limit::perHour((int) config('security.rate_limits.register.per_ip_per_hour'))->by('reg-h|'.$r->ip()),
            Limit::perDay((int) config('security.rate_limits.register.per_ip_per_day'))->by('reg-d|'.$r->ip()),
        ]);

        RateLimiter::for('auth-password', static fn (Request $r): array => [
            Limit::perHour((int) config('security.rate_limits.password.per_email_ip_per_hour'))
                ->by('pw|'.self::email($r).'|'.$r->ip()),
            Limit::perHour((int) config('security.rate_limits.password.per_ip_per_hour'))->by('pw-ip|'.$r->ip()),
        ]);

        // Sending an SMS costs money: limit per phone and per client. Verifying is limited per phone to stop code guessing.
        RateLimiter::for('auth-otp-request', static fn (Request $r): array => [
            Limit::perHour((int) config('security.rate_limits.otp.per_phone_per_hour'))->by('otp-p|'.self::phone($r)),
            Limit::perHour((int) config('security.rate_limits.otp.per_ip_per_hour'))->by('otp-ip|'.$r->ip()),
        ]);
        RateLimiter::for('auth-otp-verify', static fn (Request $r): array => [
            Limit::perMinute((int) config('security.rate_limits.otp.verify_per_phone_per_minute'))->by('otpv-p|'.self::phone($r)),
            Limit::perMinute((int) config('security.rate_limits.login.per_ip_per_minute'))->by('otpv-ip|'.$r->ip()),
        ]);

        RateLimiter::for('auth-verification', static fn (Request $r): Limit => Limit::perMinute(
            (int) config('security.rate_limits.verification.per_minute'),
        )->by('verify|'.self::subject($r)));

        RateLimiter::for('card-verify', static fn (Request $r): array => [
            Limit::perMinute((int) config('security.rate_limits.card_verify.per_ip_per_minute'))->by('card-verify-m|'.$r->ip()),
            Limit::perHour((int) config('security.rate_limits.card_verify.per_ip_per_hour'))->by('card-verify-h|'.$r->ip()),
        ]);

        RateLimiter::for('contact', static fn (Request $r): array => [
            Limit::perHour((int) config('security.rate_limits.contact.per_ip_per_hour'))->by('contact-h|'.$r->ip()),
            Limit::perDay((int) config('security.rate_limits.contact.per_ip_per_day'))->by('contact-d|'.$r->ip()),
        ]);
        RateLimiter::for('newsletter', static fn (Request $r): array => [
            Limit::perHour((int) config('security.rate_limits.newsletter.per_ip_per_hour'))->by('newsletter-h|'.$r->ip()),
            Limit::perDay((int) config('security.rate_limits.newsletter.per_ip_per_day'))->by('newsletter-d|'.$r->ip()),
        ]);

        // Authenticated, state-changing or privileged endpoints.
        RateLimiter::for('sensitive', static fn (Request $r): Limit => Limit::perMinute(
            (int) config('security.rate_limits.sensitive.per_user_per_minute'),
        )->by('sensitive|'.self::subject($r)));

        RateLimiter::for('admin', static fn (Request $r): Limit => Limit::perMinute(
            (int) config('security.rate_limits.admin.per_user_per_minute'),
        )->by('admin|'.self::subject($r)));

        RateLimiter::for('me', static fn (Request $r): Limit => Limit::perMinute(
            (int) config('security.rate_limits.me.per_user_per_minute'),
        )->by('me|'.self::subject($r)));
    }

    /** @return list<Limit> */
    private static function login(Request $r, string $key): array
    {
        $c = (array) config("security.rate_limits.{$key}");

        return [
            Limit::perMinute((int) $c['per_email_ip_per_minute'])->by("{$key}|".self::email($r).'|'.$r->ip()),
            Limit::perMinute((int) $c['per_ip_per_minute'])->by("{$key}-ip|".$r->ip()),
            Limit::perHour((int) $c['per_ip_per_hour'])->by("{$key}-ip-h|".$r->ip()),
        ];
    }

    /** The signed-in user's id, else the client IP: limits follow the account when there is one. */
    private static function subject(Request $r): string
    {
        $user = $r->user();

        return $user instanceof User ? 'u'.$user->id : 'ip'.$r->ip();
    }

    private static function phone(Request $r): string
    {
        $phone = $r->input('phone');

        return is_string($phone) ? PhoneNumber::normalize($phone) : 'none';
    }

    private static function email(Request $r): string
    {
        $email = $r->input('email');

        return is_string($email) ? mb_strtolower(trim($email)) : 'none';
    }
}
