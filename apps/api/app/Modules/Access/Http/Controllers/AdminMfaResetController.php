<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Requests\ResetAdminMfaRequest;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

/** Peer-assisted reset: a fully verified manager must re-enter their password. */
final class AdminMfaResetController
{
    public function __invoke(ResetAdminMfaRequest $request, User $adminUser, AuditLogger $audit, AuthEventRecorder $events): Response
    {
        Gate::authorize('manageAdmin', $adminUser);
        /** @var User $actor */
        $actor = $request->user('admin');
        if ($actor->is($adminUser) || array_diff($adminUser->abilities(), $actor->abilities()) !== []) {
            throw ProblemException::forbidden('mfa_reset_forbidden', 'You cannot reset MFA for this administrator.');
        }
        if (! Hash::check((string) $request->validated('current_password'), $actor->password)) {
            throw ProblemException::forbidden('step_up_failed', 'Current password is incorrect.');
        }
        DB::transaction(function () use ($adminUser, $actor, $audit, $events): void {
            $profile = $adminUser->adminProfile()->lockForUpdate()->firstOrFail();
            $profile->forceFill([
                'mfa_secret' => null,
                'mfa_recovery_codes' => null,
                'mfa_confirmed_at' => null,
                'mfa_version' => $profile->mfa_version + 1,
            ])->save();
            $events->record(AuthenticationEventType::MfaReset, $adminUser);
            $audit->record('admin_user.mfa_reset', $adminUser, null, null, $actor);
        });

        return response()->noContent();
    }
}
