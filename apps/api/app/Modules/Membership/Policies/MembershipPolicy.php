<?php

declare(strict_types=1);

namespace App\Modules\Membership\Policies;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;

/** Admin rules for memberships. Memberships are never deleted: they end by status change. */
class MembershipPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasAbility(Ability::MembershipsView);
    }

    public function view(User $actor, Membership $membership): bool
    {
        return $actor->hasAbility(Ability::MembershipsView);
    }

    public function create(User $actor): bool
    {
        return $actor->hasAbility(Ability::MembershipsCreate);
    }

    /** Activating a pending membership grants benefits, so it needs the same authority as creating one. */
    public function activate(User $actor, Membership $membership): bool
    {
        return $actor->hasAbility(Ability::MembershipsCreate);
    }

    public function renew(User $actor, Membership $membership): bool
    {
        return $actor->hasAbility(Ability::MembershipsRenew);
    }

    public function suspend(User $actor, Membership $membership): bool
    {
        return $actor->hasAbility(Ability::MembershipsSuspend);
    }
}
