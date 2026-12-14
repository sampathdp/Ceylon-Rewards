<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Requests;

use App\Shared\Http\Requests\ListRequest;

/**
 * Offer listings: `partner` and `category` (slugs), `featured`, `q` (title/summary/partner name),
 * `expiring_within_days` (ending in the next N days), `page`, `per_page` (max 50).
 */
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
            'q' => ['sometimes', 'string', 'min:2', 'max:100'],
            'category' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'expiring_within_days' => ['sometimes', 'integer', 'min:1', 'max:90'],
        ];
    }

    public function partner(): ?string
    {
        return $this->filter('partner');
    }

    public function category(): ?string
    {
        return $this->filter('category');
    }

    public function expiringWithinDays(): ?int
    {
        return $this->has('expiring_within_days') ? (int) $this->validated('expiring_within_days') : null;
    }

    public function featured(): ?bool
    {
        return $this->has('featured') ? $this->boolean('featured') : null;
    }
}
