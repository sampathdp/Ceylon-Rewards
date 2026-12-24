<?php

/*
| Security settings in one place (SECURITY-ARCHITECTURE.md). Everything tunable
| is an environment variable with a safe default.
*/
return [

    /*
    | Per-surface session settings. Different cookie names so a browser holding a
    | customer session and an admin session never mixes them; the admin session is
    | short (idle) and capped (absolute) and has no "remember me".
    */
    'sessions' => [
        'customer' => [
            'cookie' => env('CUSTOMER_SESSION_COOKIE', 'cr_session'),
            'idle_minutes' => (int) env('CUSTOMER_SESSION_MINUTES', 120),
        ],
        'admin' => [
            'cookie' => env('ADMIN_SESSION_COOKIE', 'cr_admin_session'),
            'idle_minutes' => (int) env('ADMIN_SESSION_MINUTES', 30),
            'absolute_minutes' => (int) env('ADMIN_SESSION_ABSOLUTE_MINUTES', 720),
        ],
    ],

    /*
    | Rate limits (attempts). Authentication limits are intentionally strict.
    | "per_email_ip" keys on identifier + client IP; "per_ip" on the IP alone.
    */
    'rate_limits' => [
        'login' => ['per_email_ip_per_minute' => 5, 'per_ip_per_minute' => 20, 'per_ip_per_hour' => 100],
        'admin_login' => ['per_email_ip_per_minute' => 3, 'per_ip_per_minute' => 10, 'per_ip_per_hour' => 40],
        'admin_mfa' => ['per_user_per_minute' => 5, 'per_ip_per_hour' => 30],
        'register' => ['per_ip_per_hour' => 5, 'per_ip_per_day' => 20],
        'password' => ['per_email_ip_per_hour' => 3, 'per_ip_per_hour' => 10],
        'verification' => ['per_minute' => 6],
        // SMS login codes cost money: strict per phone and per client.
        'otp' => ['per_phone_per_hour' => 5, 'per_ip_per_hour' => 20, 'verify_per_phone_per_minute' => 10],
        // Card verification (QR/NFC), public. Requests per client per minute and hour, plus a lockout
        // after repeated WRONG tokens (unknown or malformed) within the window.
        'card_verify' => ['per_ip_per_minute' => 30, 'per_ip_per_hour' => 600, 'invalid_per_window' => 10, 'window_seconds' => 600],
        'contact' => ['per_ip_per_hour' => 5, 'per_ip_per_day' => 20],
        'newsletter' => ['per_ip_per_hour' => 5, 'per_ip_per_day' => 20],
        'sensitive' => ['per_user_per_minute' => 30],
        'admin' => ['per_user_per_minute' => 600],
        'me' => ['per_user_per_minute' => 120],
    ],

    /* Verification logs are high volume and low value after a while (ADR-0010): older rows are purged daily. */
    'verification_log_retention_days' => (int) env('VERIFICATION_LOG_RETENTION_DAYS', 180),

    /*
    | Customer mobile-app bearer tokens (CustomerTokens). A token ends after `idle_days` without
    | use or `absolute_days` after sign-in, whichever comes first; each account keeps at most
    | `max_per_user` signed-in devices.
    */
    'mobile_tokens' => [
        'idle_days' => (int) env('MOBILE_TOKEN_IDLE_DAYS', 30),
        'absolute_days' => (int) env('MOBILE_TOKEN_ABSOLUTE_DAYS', 180),
        'max_per_user' => (int) env('MOBILE_TOKEN_MAX_PER_USER', 10),
    ],

    /* SMS login codes. */
    'otp' => [
        'length' => 6,
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
        'max_attempts' => 5,
        'resend_cooldown_seconds' => 60,
    ],

    'registration' => [
        // A live selfie is part of joining. Tests turn it off; production keeps it on.
        'require_photo' => (bool) env('REGISTRATION_REQUIRE_PHOTO', true),
    ],

    'cards' => [
        // Members hold the physical cards from the manufactured stock. The self-service DIGITAL card (a QR
        // minted with its own random number when a member opens "My card") is off unless switched on.
        'digital_enabled' => (bool) env('DIGITAL_CARD_ENABLED', false),
        // Platform cards 1..N are held back (friends): never given automatically, only picked by hand.
        'held_numbers' => (int) env('CARD_HELD_NUMBERS', 10),
    ],

    'password' => [
        'min_length' => 8,
        // Have I Been Pwned k-anonymity lookup (sends only a 5-char hash prefix). On in production.
        'check_breached' => (bool) env('PASSWORD_CHECK_BREACHED', env('APP_ENV') === 'production'),
    ],

    /* Version of the terms/privacy text a customer consents to at registration. */
    'consent_version' => env('CONSENT_VERSION', 'terms-2026-10'),

    /* HMAC key for IP / identifier hashing. Falls back to APP_KEY so it is never empty. */
    'hash_key' => env('IP_HASH_KEY', env('APP_KEY', '')),

    /* Laravel skips CSRF checks while running unit tests; set true in a test to exercise it. */
    'csrf_enforced_in_tests' => false,

];
