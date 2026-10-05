<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\CreateAdminUser;
use App\Modules\Access\Http\Requests\StoreAdminUserRequest;
use App\Modules\Access\Http\Resources\AdminUserResource;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class AdminUserController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAnyAdmins', User::class);

        return AdminUserResource::collection(
            User::query()->admins()->with('adminProfile.roles')->orderBy('email')->paginate(25),
        );
    }

    public function store(StoreAdminUserRequest $request, CreateAdminUser $create): JsonResponse
    {
        Gate::authorize('createAdmin', User::class);

        /** @var User $actor */
        $actor = $request->user();
        /** @var array{email: string, password: string, display_name: string, job_title?: string|null, roles: list<string>} $data */
        $data = $request->validated();

        $user = $create($actor, $data);

        return (new AdminUserResource($user->load('adminProfile.roles')))->response()->setStatusCode(201);
    }
}
