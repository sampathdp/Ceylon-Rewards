<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class RenewMembershipRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $membership = $this->route('membership');

        return $user instanceof User && $membership instanceof Membership && $user->can('renew', $membership);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Omit to renew on the current plan; send a plan to upgrade or switch.
            'plan_id' => ['nullable', 'string', 'size:26', Rule::exists('membership_plans', 'public_id')],
        ];
    }
}
