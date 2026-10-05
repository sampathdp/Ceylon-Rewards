<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Partners\Models\Partner;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdatePartnerRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $partner = $this->route('partner');

        return $user instanceof User && $partner instanceof Partner && $user->can('update', $partner);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Partner $partner */
        $partner = $this->route('partner');

        return [
            'business_name' => ['sometimes', 'string', 'min:2', 'max:150'],
            'slug' => ['sometimes', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('partners', 'slug')->ignore($partner->id)],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'website_url' => ['sometimes', 'nullable', 'string', 'max:255', 'url:http,https'],
            'is_featured' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array', 'max:5'],
            'category_ids.*' => ['string', 'size:26', 'distinct', Rule::exists('partner_categories', 'public_id')],
        ];
    }
}
