<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use Illuminate\Support\Str;

/**
 * Sets a new password for an authenticated user. The `hashed` cast hashes it; the
 * stored hash changes, which makes `AuthenticateSession` end every OTHER session of
 * this user on its next request, while the current one stays signed in. The
 * remember-me token is rotated too.
 */
final class ChangePassword
{
    public function __construct(private readonly AuthEventRecorder $events) {}

    public function __invoke(User $user, string $newPassword): void
    {
        $user->forceFill([
            'password' => $newPassword,
            'remember_token' => Str::random(60),
        ])->save();

        $this->events->record(AuthenticationEventType::PasswordChanged, $user);
    }
}
