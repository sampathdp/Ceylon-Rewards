<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Requests\ApiFormRequest;

/** Activation takes no input: what happens is decided by the stored membership and plan, never by the caller. */
class ActivateMembershipRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $membership = $this->route('membership');

        return $user instanceof User && $membership instanceof Membership && $user->can('activate', $membership);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
