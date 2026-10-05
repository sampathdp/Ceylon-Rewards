<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Access\Http\Resources\AdminSelfResource;
use App\Modules\Identity\Actions\AttemptLogin;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Resources\CustomerResource;
use App\Shared\Http\Middleware\SurfaceSession;
use Illuminate\Http\Resources\Json\JsonResource;

/** Login for both surfaces; the guard comes from the URL (admin vs customer), never from the body. */
final class LoginController
{
    public function __invoke(LoginRequest $request, AttemptLogin $login): JsonResource
    {
        $guard = SurfaceSession::for($request);

        $user = $login(
            $request,
            $guard,
            (string) $request->validated('email'),
            (string) $request->validated('password'),
            (bool) $request->validated('remember', false),
        );

        return $guard === 'admin'
            ? new AdminSelfResource($user->load('adminProfile'))
            : new CustomerResource($user->load('customerProfile.district'));
    }
}
