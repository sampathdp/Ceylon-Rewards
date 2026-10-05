<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\AdminProfile;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates an admin account (`users.manage`). Roles go through SyncAdminRoles so the
 * same escalation rules apply to the very first role as to any later change.
 */
final class CreateAdminUser
{
    public function __construct(
        private readonly SyncAdminRoles $syncRoles,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{email: string, password: string, display_name: string, job_title?: string|null, roles: list<string>}  $data
     */
    public function __invoke(User $actor, array $data): User
    {
        return DB::transaction(function () use ($actor, $data): User {
            $user = (new User)->forceFill([
                'type' => UserType::Admin,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ])->fill(['email' => $data['email'], 'password' => $data['password']]);
            $user->save();

            (new AdminProfile)->forceFill(['user_id' => $user->id, 'user_type' => 'admin'])->fill([
                'display_name' => $data['display_name'],
                'job_title' => $data['job_title'] ?? null,
            ])->save();

            ($this->syncRoles)($actor, $user, $data['roles']);

            $this->audit->record('admin_user.created', $user, null, ['email' => $data['email'], 'roles' => $data['roles']], $actor);

            return $user;
        });
    }
}
