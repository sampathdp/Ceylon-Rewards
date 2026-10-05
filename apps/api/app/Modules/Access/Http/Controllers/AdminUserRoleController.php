<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\SyncAdminRoles;
use App\Modules\Access\Http\Requests\SyncRolesRequest;
use App\Modules\Access\Http\Resources\AdminUserResource;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Gate;

final class AdminUserRoleController
{
    public function update(SyncRolesRequest $request, User $adminUser, SyncAdminRoles $sync): AdminUserResource
    {
        Gate::authorize('manageAdmin', $adminUser);

        /** @var User $actor */
        $actor = $request->user();
        /** @var list<string> $roles */
        $roles = $request->validated('roles');

        $sync($actor, $adminUser, $roles);

        return new AdminUserResource($adminUser->fresh()->load('adminProfile.roles'));
    }
}
