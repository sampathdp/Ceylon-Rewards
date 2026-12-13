<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Support\Facades\DB;

/**
 * The tenant boundary for admins. An action on an organization needs the ability AND either central
 * scope (organizations.manage) or an assignment to that organization. Out-of-scope answers are 404, so
 * other tenants' identifiers cannot be probed.
 */
final class OrganizationAccess
{
    public function assigned(User $actor, Organization|int $organization): bool
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return DB::table('organization_user_assignments')->where('organization_id', $id)
            ->where('admin_user_id', $actor->id)->exists();
    }

    public function inScope(User $actor, Organization|int $organization): bool
    {
        return $actor->hasAbility(Ability::OrganizationsManage) || $this->assigned($actor, $organization);
    }

    public function allows(User $actor, Organization|int $organization, Ability $ability): bool
    {
        return $actor->hasAbility($ability) && $this->inScope($actor, $organization);
    }

    public function require(User $actor, Organization|int $organization, Ability $ability): void
    {
        abort_unless($this->allows($actor, $organization, $ability), 404);
    }

    /**
     * Organization ids the actor may see, or null for "all" (central staff).
     *
     * @return list<int>|null
     */
    public function scopeIds(User $actor): ?array
    {
        if ($actor->hasAbility(Ability::OrganizationsManage)) {
            return null;
        }

        return DB::table('organization_user_assignments')->where('admin_user_id', $actor->id)
            ->pluck('organization_id')->map(static fn ($id): int => (int) $id)->all();
    }
}
