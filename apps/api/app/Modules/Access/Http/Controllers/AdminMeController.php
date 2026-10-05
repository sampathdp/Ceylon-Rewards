<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Resources\AdminSelfResource;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;

final class AdminMeController
{
    public function __invoke(Request $request): AdminSelfResource
    {
        /** @var User $user */
        $user = $request->user();

        return new AdminSelfResource($user->load('adminProfile'));
    }
}
