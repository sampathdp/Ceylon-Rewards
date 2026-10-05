<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests;

use App\Shared\Http\Requests\ListRequest;

/** Public partner directory: `category` and `district` (slugs), `featured`, `q`, `page`, `per_page` (max 50). */
class ListPublicPartnersRequest extends ListRequest
{
    public const MAX_PUBLIC_PER_PAGE = 50;

    public function authorize(): bool
    {
        return true; // public endpoint
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['per_page'] = ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PUBLIC_PER_PAGE];

        return $rules;
    }

    protected function filterRules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'min:3', 'max:100'],
            'category' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'district' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'featured' => ['sometimes', 'boolean'],
        ];
    }

    public function category(): ?string
    {
        return $this->filter('category');
    }

    public function district(): ?string
    {
        return $this->filter('district');
    }

    public function featured(): ?bool
    {
        return $this->has('featured') ? $this->boolean('featured') : null;
    }
}
