<?php

declare(strict_types=1);

namespace App\Modules\Communication\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;

class SubscribeNewsletterRequest extends ApiFormRequest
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
        return ['email' => ['required', 'string', 'email:rfc', 'max:254']];
    }
}
