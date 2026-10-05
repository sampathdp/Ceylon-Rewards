<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;

/** Start an email change. Re-entering the current password stops a hijacked session from taking over the account. */
class ChangeEmailRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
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
            'current_password' => ['required', 'string', 'max:128'],
        ];
    }
}
