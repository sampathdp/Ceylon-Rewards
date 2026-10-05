<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\Role;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Replaces an admin's roles. The rules that stop privilege escalation live here,
 * in one place, and apply no matter which endpoint calls it:
 *
 *  1. You cannot change your own roles.
 *  2. You can only add or remove a role whose every ability you hold yourself
 *     (an Admin can neither mint nor strip a Super Admin).
 *  3. The last active Super Admin cannot lose the role.
 *
 * The change is audited with the before/after role names (no secrets involved).
 */
final class SyncAdminRoles
{
    public const SUPER_ADMIN = 'super_admin';

    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  list<string>  $roleNames */
    public function __invoke(User $actor, User $target, array $roleNames): void
    {
        if ($actor->is($target)) {
            throw ProblemException::forbidden('cannot_change_own_roles', 'You cannot change your own roles.');
        }
        if (! $target->isAdmin()) {
            throw ProblemException::forbidden('not_an_admin', 'Roles can only be assigned to admin accounts.');
        }

        DB::transaction(function () use ($actor, $target, $roleNames): void {
            $profile = $target->adminProfile()->lockForUpdate()->firstOrFail();

            $requested = Role::query()->with('permissions')->whereIn('name', $roleNames)->get()->keyBy('name');
            $current = $profile->roles()->with('permissions')->get()->keyBy('name');

            $added = $requested->diffKeys($current);
            $removed = $current->diffKeys($requested);

            $mine = $actor->abilities();
            foreach ($added->merge($removed) as $role) {
                $missing = $role->permissions->pluck('name')->diff($mine);
                if ($missing->isNotEmpty()) {
                    throw ProblemException::forbidden('role_exceeds_actor_permissions', "You cannot grant or revoke the role '{$role->name}' because it includes permissions you do not hold.");
                }
            }

            if ($removed->has(self::SUPER_ADMIN) && ! $this->anotherSuperAdminExists($target)) {
                throw ProblemException::conflict('last_super_admin', 'At least one active Super Admin must remain.');
            }

            $profile->roles()->sync(
                $requested->mapWithKeys(fn (Role $r): array => [$r->id => ['assigned_by_user_id' => $actor->id]])->all(),
            );
            $target->forgetAbilityCache();

            $this->audit->record(
                'admin_user.roles_changed',
                $target,
                ['roles' => $current->keys()->sort()->values()->all()],
                ['roles' => $requested->keys()->sort()->values()->all()],
                $actor,
            );
        });
    }

    private function anotherSuperAdminExists(User $except): bool
    {
        return User::query()->admins()->active()
            ->whereKeyNot($except->id)
            ->whereHas('adminProfile.roles', fn ($q) => $q->where('roles.name', self::SUPER_ADMIN))
            ->lockForUpdate()
            ->exists();
    }
}
