<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Offers\Models\PartnerOffer;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreOfferRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', PartnerOffer::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'partner_id' => ['required', 'string', 'size:26', Rule::exists('partners', 'public_id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'cta_label' => ['nullable', 'string', 'max:60', 'required_with:cta_url'],
            'cta_url' => ['nullable', 'string', 'max:255', 'url:http,https', 'required_with:cta_label'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_featured' => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // `after:starts_at` needs a start to compare with; default to now like the action does.
        if ($this->input('starts_at') === null && $this->input('ends_at') !== null) {
            $this->merge(['starts_at' => now()->toIso8601String()]);
        }
    }
}
