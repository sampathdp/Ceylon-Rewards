<?php

declare(strict_types=1);

namespace App\Shared\Http\Requests;

use App\Shared\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for all API form requests. Validation is the only way input reaches an
 * Action: controllers use `validated()`, never `all()` / `input()`.
 */
abstract class ApiFormRequest extends FormRequest
{
    /** Emails are compared case-insensitively and stored lowercase. */
    protected function normalizeEmail(): void
    {
        $email = $this->input('email');
        if (is_string($email)) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }
    }

    /** Accepts 0771234567 / 94771234567 / +94 77 123 4567 and stores E.164. */
    protected function normalizePhone(): void
    {
        $phone = $this->input('phone');
        if (is_string($phone) && trim($phone) !== '') {
            $this->merge(['phone' => PhoneNumber::normalize($phone)]);
        }
    }

    /**
     * A person's name: letters (any script), marks, spaces and . ' - only.
     *
     * @return list<string>
     */
    protected static function nameRules(): array
    {
        return ['required', 'string', 'min:1', 'max:100', "regex:/^[\\p{L}\\p{M}][\\p{L}\\p{M}\\s.'\\-]*$/u"];
    }

    /**
     * A required mobile number in E.164.
     *
     * @return list<string>
     */
    protected static function requiredPhoneRules(): array
    {
        return ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/'];
    }

    /**
     * E.164 international format.
     *
     * @return list<string>
     */
    protected static function phoneRules(): array
    {
        return ['nullable', 'string', 'regex:/^\\+[1-9]\\d{7,14}$/'];
    }
}
