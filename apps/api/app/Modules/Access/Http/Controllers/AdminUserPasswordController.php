<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\ResetAdminPassword;
use App\Modules\Access\Http\Requests\ResetAdminPasswordRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class AdminUserPasswordController
{
    public function update(ResetAdminPasswordRequest $request, User $adminUser, ResetAdminPassword $reset): Response
    {
        Gate::authorize('manageAdmin', $adminUser);

        /** @var User $actor */
        $actor = $request->user();

        $reset($actor, $adminUser, (string) $request->validated('password'));

        return response()->noContent();
    }
}
