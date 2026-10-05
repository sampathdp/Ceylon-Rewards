<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Requests;

use App\Shared\Http\Requests\ListRequest;

/** Public offers: `partner` (slug), `featured`, `page`, `per_page` (max 50). */
class ListPublicOffersRequest extends ListRequest
{
    public function authorize(): bool
    {
        return true; // public endpoint
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['per_page'] = ['sometimes', 'integer', 'min:1', 'max:50'];

        return $rules;
    }

    protected function filterRules(): array
    {
        return [
            'partner' => ['sometimes', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'featured' => ['sometimes', 'boolean'],
        ];
    }

    public function partner(): ?string
    {
        return $this->filter('partner');
    }

    public function featured(): ?bool
    {
        return $this->has('featured') ? $this->boolean('featured') : null;
    }
}
