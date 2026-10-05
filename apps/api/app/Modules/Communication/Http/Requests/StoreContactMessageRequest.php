<?php

declare(strict_types=1);

namespace App\Modules\Communication\Http\Requests;

use App\Modules\Communication\Enums\ContactMessageKind;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/** Public contact / become-a-partner form. Anonymous, so it is strictly bounded. */
class StoreContactMessageRequest extends ApiFormRequest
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
            'kind' => ['sometimes', 'string', Rule::enum(ContactMessageKind::class)],
            'name' => ['required', 'string', 'min:1', 'max:150'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'phone' => self::phoneRules(),
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            // Honeypot: real users never see or fill this; bots do.
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }
}
