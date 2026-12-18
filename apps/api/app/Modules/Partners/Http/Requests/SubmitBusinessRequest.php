<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Self-service business profile. The editable set is fixed here: slug, status, featured flag and
 * ownership can never be set by the owner.
 */
class SubmitBusinessRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'min:2', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'website_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'category_ids' => ['sometimes', 'array', 'max:5'],
            'category_ids.*' => ['string', 'size:26', 'distinct', Rule::exists('partner_categories', 'public_id')],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
        ];
    }
}
