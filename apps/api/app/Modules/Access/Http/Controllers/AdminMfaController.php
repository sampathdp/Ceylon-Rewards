<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Requests\MfaCodeRequest;
use App\Modules\Access\Http\Requests\MfaRecoveryRequest;
use App\Modules\Access\Services\Totp;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\AdminProfile;
use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use App\Shared\Http\Middleware\RequireAdminMfa;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Only the MFA endpoints can be reached while an admin session is pending. */
final class AdminMfaController
{
    public function status(Request $request): JsonResponse
    {
        $user = $this->admin($request);

        return response()->json(['data' => [
            'state' => $user->adminProfile?->mfa_confirmed_at === null ? 'enroll' :
                ($request->session()->get(RequireAdminMfa::SESSION_KEY) === $user->id.':'.$user->adminProfile->mfa_version ? 'ready' : 'challenge'),
        ]]);
    }

    public function enroll(Request $request): JsonResponse
    {
        $user = $this->admin($request);
        $profile = $user->adminProfile()->firstOrFail();
        if ($profile->mfa_confirmed_at !== null) {
            throw ProblemException::conflict('mfa_already_enabled', 'MFA is already enabled.');
        }
        $secret = Totp::secret();
        $profile->forceFill(['mfa_secret' => $secret])->save();

        return response()->json(['data' => [
            'secret' => $secret,
            'provisioning_uri' => 'otpauth://totp/'.rawurlencode('Ceylon Rewards:'.$user->email)
                .'?secret='.$secret.'&issuer='.rawurlencode('Ceylon Rewards').'&algorithm=SHA1&digits=6&period=30',
        ]]);
    }

    public function confirm(MfaCodeRequest $request, AuthEventRecorder $events, AuditLogger $audit): JsonResponse
    {
        $user = $this->admin($request);
        $profile = $user->adminProfile()->firstOrFail();
        if ($profile->mfa_confirmed_at !== null || ! is_string($profile->mfa_secret)) {
            throw ProblemException::conflict('mfa_enrollment_missing', 'Start MFA enrollment first.');
        }
        if (! Totp::verify($profile->mfa_secret, (string) $request->validated('code'))) {
            $events->record(AuthenticationEventType::MfaFailed, $user);
            throw ProblemException::invalidOtp();
        }
        $codes = array_map(static fn (): string => strtoupper(bin2hex(random_bytes(10))), range(1, 8));
        DB::transaction(function () use ($profile, $codes, $events, $audit, $user): void {
            $profile->forceFill([
                'mfa_confirmed_at' => now(),
                'mfa_recovery_codes' => json_encode(array_map(self::hashCode(...), $codes), JSON_THROW_ON_ERROR),
            ])->save();
            $events->record(AuthenticationEventType::MfaEnrolled, $user);
            $events->record(AuthenticationEventType::LoginSucceeded, $user);
            $audit->record('admin_user.mfa_enrolled', $user);
        });
        $this->markVerified($request, $user);

        return response()->json(['data' => ['recovery_codes' => $codes]]);
    }

    public function verify(MfaCodeRequest $request, AuthEventRecorder $events): JsonResponse
    {
        $user = $this->admin($request);
        $profile = $user->adminProfile;
        if ($profile?->mfa_confirmed_at === null || ! is_string($profile->mfa_secret) ||
            ! Totp::verify($profile->mfa_secret, (string) $request->validated('code'))) {
            $events->record(AuthenticationEventType::MfaFailed, $user);
            throw ProblemException::invalidOtp();
        }
        $this->markVerified($request, $user);
        $events->record(AuthenticationEventType::MfaVerified, $user);
        $events->record(AuthenticationEventType::LoginSucceeded, $user);

        return response()->json(['data' => ['state' => 'ready']]);
    }

    public function recover(MfaRecoveryRequest $request, AuthEventRecorder $events, AuditLogger $audit): JsonResponse
    {
        $user = $this->admin($request);
        $codeHash = self::hashCode((string) $request->validated('code'));
        $used = DB::transaction(function () use ($user, $codeHash): bool {
            $profile = AdminProfile::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($profile->mfa_confirmed_at === null) {
                return false;
            }
            $hashes = json_decode((string) $profile->mfa_recovery_codes, true);
            if (! is_array($hashes)) {
                return false;
            }
            foreach ($hashes as $index => $hash) {
                if (is_string($hash) && hash_equals($hash, $codeHash)) {
                    unset($hashes[$index]);
                    $profile->forceFill(['mfa_recovery_codes' => json_encode(array_values($hashes), JSON_THROW_ON_ERROR)])->save();

                    return true;
                }
            }

            return false;
        });
        if (! $used) {
            $events->record(AuthenticationEventType::MfaFailed, $user);
            throw ProblemException::invalidOtp();
        }
        $this->markVerified($request, $user);
        $events->record(AuthenticationEventType::MfaRecoveryUsed, $user);
        $events->record(AuthenticationEventType::LoginSucceeded, $user);
        $audit->record('admin_user.mfa_recovery_used', $user);

        return response()->json(['data' => ['state' => 'ready']]);
    }

    private function admin(Request $request): User
    {
        $user = $request->user('admin');
        abort_unless($user instanceof User && $user->isAdmin(), 401);

        return $user;
    }

    private function markVerified(Request $request, User $user): void
    {
        $request->session()->regenerate();
        $request->session()->put(RequireAdminMfa::SESSION_KEY, $user->id.':'.$user->adminProfile->mfa_version);
        $user->forceFill(['last_login_at' => now()])->save();
    }

    private static function hashCode(string $code): string
    {
        return hash_hmac('sha256', strtoupper($code), (string) config('app.key'));
    }
}
