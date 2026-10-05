<?php

declare(strict_types=1);

namespace App\Modules\Identity\Policies;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;

/**
 * Record-level rules for admin actions on user accounts. Each method first requires
 * the matching ability (permission) and then the rule that makes the specific
 * target allowed: right account type, and never yourself where that is dangerous.
 * Route middleware (`can:*`) is the coarse check; this is the one that cannot be skipped.
 */
class UserPolicy
{
    public function viewAnyCustomers(User $actor): bool
    {
        return $actor->hasAbility(Ability::CustomersView);
    }

    public function viewCustomer(User $actor, User $target): bool
    {
        return $actor->hasAbility(Ability::CustomersView) && $target->isCustomer();
    }

    public function suspendCustomer(User $actor, User $target): bool
    {
        return $actor->hasAbility(Ability::CustomersSuspend) && $target->isCustomer();
    }

    public function viewAnyAdmins(User $actor): bool
    {
        return $actor->hasAbility(Ability::UsersView);
    }

    public function createAdmin(User $actor): bool
    {
        return $actor->hasAbility(Ability::UsersManage);
    }

    public function manageAdmin(User $actor, User $target): bool
    {
        return $actor->hasAbility(Ability::UsersManage) && $target->isAdmin();
    }
}
