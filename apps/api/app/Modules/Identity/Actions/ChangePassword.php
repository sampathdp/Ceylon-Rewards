<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Auth\CustomerTokens;
use App\Modules\Identity\Models\CustomerAccessToken;
use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use Illuminate\Support\Str;

/**
 * Sets a new password for an authenticated user. The `hashed` cast hashes it; the
 * stored hash changes, which makes `AuthenticateSession` end every OTHER session of
 * this user on its next request, while the current one stays signed in. The
 * remember-me token is rotated too, and every mobile-app token is revoked except the
 * one making the request (when the change comes from the app).
 */
final class ChangePassword
{
    public function __construct(private readonly AuthEventRecorder $events, private readonly CustomerTokens $tokens) {}

    public function __invoke(User $user, string $newPassword, ?CustomerAccessToken $keepToken = null): void
    {
        $user->forceFill([
            'password' => $newPassword,
            'remember_token' => Str::random(60),
        ])->save();
        $this->tokens->revokeAll($user, $keepToken);

        $this->events->record(AuthenticationEventType::PasswordChanged, $user);
    }
}
