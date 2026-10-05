<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\ForgotPasswordRequest;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

final class ForgotPasswordController
{
    public function __invoke(ForgotPasswordRequest $request, AuthEventRecorder $events): JsonResponse
    {
        $email = (string) $request->validated('email');

        // The outcome (sent, throttled, unknown email, inactive account) is deliberately ignored:
        // the response must not reveal whether an account exists.
        Password::broker('customers')->sendResetLink(['email' => $email]);

        $events->record(AuthenticationEventType::PasswordResetRequested, null, $email);

        return response()->json(['data' => ['status' => 'reset_link_sent_if_account_exists']], 202);
    }
}
