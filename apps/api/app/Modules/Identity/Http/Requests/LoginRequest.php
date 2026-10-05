<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;
use App\Shared\Rules\PasswordPolicy;

/** Login input for both surfaces. Shape only: strength rules apply when a password is *set*, not checked. */
class LoginRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmail();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH],
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
