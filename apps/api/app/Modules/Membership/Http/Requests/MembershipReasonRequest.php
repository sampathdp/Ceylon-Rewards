<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Requests\ApiFormRequest;

/** Suspend / reinstate a membership with an optional reason that goes into its history. */
class MembershipReasonRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $membership = $this->route('membership');

        return $user instanceof User && $membership instanceof Membership && $user->can('suspend', $membership);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['nullable', 'string', 'max:500']];
    }
}
