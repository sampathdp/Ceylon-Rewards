<?php

declare(strict_types=1);

namespace App\Shared\Support;

/** Turns what people type into E.164 (Sri Lanka by default): 0771234567, 94771234567 and +94 77 123 4567 all become +94771234567. */
final class PhoneNumber
{
    public static function normalize(string $input): string
    {
        $value = preg_replace('/[\s\-().]/', '', trim($input)) ?? '';

        if (preg_match('/^0\d{9}$/', $value) === 1) {
            return '+94'.substr($value, 1);
        }
        if (preg_match('/^94\d{9}$/', $value) === 1) {
            return '+'.$value;
        }
        if (str_starts_with($value, '00')) {
            return '+'.substr($value, 2);
        }

        return $value;
    }
}
