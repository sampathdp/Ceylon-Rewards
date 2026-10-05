<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Offers\Models\PartnerOffer;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

/** Admin offer list: `partner` (public id), `status`, `featured`, `q` (title prefix), `sort`. */
class ListOffersRequest extends ListRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('viewAny', PartnerOffer::class);
    }

    protected function filterRules(): array
    {
        return [
            'partner' => ['sometimes', 'string', 'size:26'],
            'status' => ['sometimes', Rule::enum(LifecycleStatus::class)],
            'featured' => ['sometimes', 'boolean'],
        ];
    }

    protected function sortable(): array
    {
        return ['title', 'starts_at', 'ends_at', 'created_at', 'display_order'];
    }

    public function partner(): ?string
    {
        return $this->filter('partner');
    }

    public function status(): ?LifecycleStatus
    {
        $status = $this->filter('status');

        return $status === null ? null : LifecycleStatus::from($status);
    }

    public function featured(): ?bool
    {
        return $this->has('featured') ? $this->boolean('featured') : null;
    }
}
