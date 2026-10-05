<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Shared\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

/** Admin partner list: `status`, `category` (slug), `featured`, `q`, `sort`, `page`, `per_page`. */
class ListPartnersRequest extends ListRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('viewAny', Partner::class);
    }

    protected function filterRules(): array
    {
        return [
            // Full-text search ignores words shorter than 3 characters, so shorter terms are refused rather than silently matching nothing.
            'q' => ['sometimes', 'string', 'min:3', 'max:100'],
            'status' => ['sometimes', Rule::enum(PartnerStatus::class)],
            'category' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'featured' => ['sometimes', 'boolean'],
        ];
    }

    protected function sortable(): array
    {
        return ['business_name', 'created_at', 'status'];
    }

    public function status(): ?PartnerStatus
    {
        $status = $this->filter('status');

        return $status === null ? null : PartnerStatus::from($status);
    }

    public function category(): ?string
    {
        return $this->filter('category');
    }

    public function featured(): ?bool
    {
        return $this->has('featured') ? $this->boolean('featured') : null;
    }
}
