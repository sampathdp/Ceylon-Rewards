<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\ChangePassword;
use App\Modules\Identity\Auth\CustomerTokens;
use App\Modules\Identity\Http\Requests\ChangePasswordRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Response;

/** Change password for the signed-in user of whichever surface the route is mounted on. */
final class ChangePasswordController
{
    public function __invoke(ChangePasswordRequest $request, ChangePassword $change): Response
    {
        /** @var User $user */
        $user = $request->user();

        $change($user, (string) $request->validated('password'), CustomerTokens::current($request));

        return response()->noContent();
    }
}
