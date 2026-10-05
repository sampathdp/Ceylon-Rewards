<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\ChangePassword;
use App\Modules\Identity\Http\Requests\ResetPasswordRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

final class ResetPasswordController
{
    public function __invoke(ResetPasswordRequest $request, ChangePassword $change): Response
    {
        $status = Password::broker('customers')->reset(
            $request->safe()->only(['email', 'password', 'token']) + ['password_confirmation' => $request->input('password_confirmation')],
            function (User $user, string $password) use ($change): void {
                $change($user, $password);
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            // One message for a bad token, an unknown email and an inactive account.
            throw ValidationException::withMessages(['email' => ['This password reset link is invalid or has expired.']]);
        }

        return response()->noContent();
    }
}
