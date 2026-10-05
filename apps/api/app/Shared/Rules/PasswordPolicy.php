<?php

declare(strict_types=1);

namespace App\Shared\Rules;

use Illuminate\Validation\Rules\Password;

/**
 * One password policy for registration, reset, change and admin creation:
 * long (not "complex"), capped (argon2id cost grows with input), and checked
 * against known-breached passwords when enabled (production).
 */
final class PasswordPolicy
{
    public const MAX_LENGTH = 128;

    /** @return list<mixed> */
    public static function rules(bool $confirmed = true): array
    {
        $password = Password::min((int) config('security.password.min_length'));

        if (config('security.password.check_breached') === true) {
            $password = $password->uncompromised(3);
        }

        $rules = ['required', 'string', 'max:'.self::MAX_LENGTH, $password];
        if ($confirmed) {
            array_splice($rules, 1, 0, ['confirmed']);
        }

        return $rules;
    }
}
