<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Resources\RoleResource;
use App\Modules\Access\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class RoleController
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAnyAdmins', User::class);

        return RoleResource::collection(Role::query()->with('permissions')->orderBy('name')->get());
    }
}
