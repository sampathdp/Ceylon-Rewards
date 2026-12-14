<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\LoginOtp;
use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Exchanges a phone + code for a customer session. Every failure is the same 401
 * `invalid_otp`. A code dies after a few wrong guesses, after use, and on expiry.
 */
final class VerifyLoginOtp
{
    public function __construct(private readonly AuthEventRecorder $events) {}

    public function __invoke(Request $request, string $phone, string $code, bool $remember = false): User
    {
        $user = $this->verify($phone, $code);

        Auth::guard('customer')->login($user, $remember);
        $request->session()->regenerate();

        return $user;
    }

    /**
     * Checks the code and consumes it, without starting a session (the mobile app exchanges
     * the result for a bearer token). Records the outcome either way.
     */
    public function verify(string $phone, string $code): User
    {
        $otp = LoginOtp::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        $valid = $otp !== null
            && $otp->attempts < (int) config('security.otp.max_attempts')
            && hash_equals($otp->code_hash, LoginOtp::hash($phone, $code));

        $user = $valid
            ? Auth::createUserProvider('customers')?->retrieveByCredentials(['phone' => $phone])
            : null;

        if (! $user instanceof User) {
            $otp?->increment('attempts');
            $this->events->record(AuthenticationEventType::LoginFailed, null, $phone);

            throw ProblemException::invalidOtp();
        }

        $otp->forceFill(['consumed_at' => now()])->save();

        // Receiving the code proves the number.
        $user->forceFill(['last_login_at' => now(), 'phone_verified_at' => $user->phone_verified_at ?? now()])->save();
        $this->events->record(AuthenticationEventType::LoginSucceeded, $user, $phone);

        return $user;
    }
}
