<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreMembershipRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', Membership::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'string', 'size:26', Rule::exists('users', 'public_id')->where('type', 'customer')],
            'plan_id' => ['required', 'string', 'size:26', Rule::exists('membership_plans', 'public_id')],
            // A membership may start now or be scheduled up to a year ahead; back-dating would grant unpaid time.
            // `pending` records the membership without granting benefits until an admin activates it (e.g. after payment).
            'status' => ['sometimes', 'string', Rule::in(['pending', 'active'])],
            'starts_at' => ['nullable', 'date', 'after_or_equal:today', 'before:+1 year'],
        ];
    }
}
