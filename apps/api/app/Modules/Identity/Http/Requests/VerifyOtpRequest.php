<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;

class VerifyOtpRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone' => self::requiredPhoneRules(),
            'code' => ['required', 'string', 'regex:/^\d{'.(int) config('security.otp.length').'}$/'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
