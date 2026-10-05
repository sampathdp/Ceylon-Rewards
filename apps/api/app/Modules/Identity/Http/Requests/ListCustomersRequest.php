<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

/** Admin customer list: `status`, `q` (email prefix), `sort`. */
class ListCustomersRequest extends ListRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('viewAnyCustomers', User::class);
    }

    protected function filterRules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'min:2', 'max:100'],
            'status' => ['sometimes', Rule::enum(UserStatus::class)],
        ];
    }

    protected function sortable(): array
    {
        return ['created_at', 'email'];
    }

    public function status(): ?UserStatus
    {
        $status = $this->filter('status');

        return $status === null ? null : UserStatus::from($status);
    }
}
