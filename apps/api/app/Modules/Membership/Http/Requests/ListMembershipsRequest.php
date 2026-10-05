<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

/**
 * Admin membership list: `status`, `plan` (public id), `expires_before` (date),
 * `q` (membership number or customer email, both prefix matches), `sort`.
 */
class ListMembershipsRequest extends ListRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('viewAny', Membership::class);
    }

    protected function filterRules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'min:2', 'max:100'],
            'status' => ['sometimes', Rule::enum(MembershipStatus::class)],
            'plan' => ['sometimes', 'string', 'size:26'],
            'expires_before' => ['sometimes', 'date'],
        ];
    }

    protected function sortable(): array
    {
        return ['expires_at', 'starts_at', 'created_at'];
    }

    public function status(): ?MembershipStatus
    {
        $status = $this->filter('status');

        return $status === null ? null : MembershipStatus::from($status);
    }

    public function plan(): ?string
    {
        return $this->filter('plan');
    }

    public function expiresBefore(): ?string
    {
        return $this->filter('expires_before');
    }
}
