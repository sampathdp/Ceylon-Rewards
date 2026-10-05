<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;

/**
 * Self-service profile edit. The set of editable fields is fixed here; email,
 * type, status and verification can never be changed through this request.
 */
class UpdateProfileRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', ...self::nameRules()],
            'last_name' => ['sometimes', ...self::nameRules()],
            'phone' => ['sometimes', ...self::phoneRules()],
            'date_of_birth' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before:-13 years'],
            'address_line' => ['sometimes', 'nullable', 'string', 'max:255'],
            'district' => ['sometimes', 'nullable', 'string', 'max:60', 'exists:districts,slug'],
            'marketing_opt_in' => ['sometimes', 'boolean'],
        ];
    }
}
