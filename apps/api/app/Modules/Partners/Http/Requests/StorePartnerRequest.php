<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Partners\Models\Partner;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class StorePartnerRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', Partner::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'min:2', 'max:150'],
            // Slugs of soft-deleted partners stay reserved, so uniqueness is checked against every row.
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('partners', 'slug')],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'website_url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'is_featured' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array', 'max:5'],
            'category_ids.*' => ['string', 'size:26', 'distinct', Rule::exists('partner_categories', 'public_id')],
        ];
    }
}
