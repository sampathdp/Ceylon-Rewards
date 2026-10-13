<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Str;

/**
 * Sets a new password for ANOTHER admin (`users.manage`), for a colleague who is locked out.
 * Resetting a password is taking over the account, so the same escalation rule as for roles applies:
 * you can only reset an admin whose every ability you hold yourself (an Admin cannot reset a Super
 * Admin). Your own password changes through the self-service endpoint, which asks for the current one.
 *
 * The hash changes, so every session of the target ends on its next request (AuthenticateSession),
 * and the remember-me token is rotated. The password itself is never logged.
 */
final class ResetAdminPassword
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AuthEventRecorder $events,
    ) {}

    public function __invoke(User $actor, User $target, string $newPassword): void
    {
        if ($actor->is($target)) {
            throw ProblemException::forbidden('use_change_password', 'Change your own password from your account page; it asks for the current one.');
        }
        if (! $target->isAdmin()) {
            throw ProblemException::forbidden('not_an_admin', 'Only admin accounts can be reset here.');
        }

        if (array_diff($target->abilities(), $actor->abilities()) !== []) {
            throw ProblemException::forbidden('target_exceeds_actor_permissions', 'You cannot reset the password of an admin who holds permissions you do not.');
        }

        $target->forceFill([
            'password' => $newPassword,
            'remember_token' => Str::random(60),
        ])->save();

        $this->events->record(AuthenticationEventType::PasswordChanged, $target);
        $this->audit->record('admin_user.password_reset', $target, null, null, $actor);
    }
}
