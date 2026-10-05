<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\LoginOtp;
use App\Modules\Identity\Support\PhoneProof;
use App\Shared\Http\Problems\ProblemException;

/**
 * Checks the code texted to a number and, when right, returns a short-lived proof that the number
 * was confirmed (see PhoneProof). Same rules as phone login: a code dies after a few wrong
 * guesses, after use, and on expiry, and every failure is the same 401 `invalid_otp`.
 */
final class VerifyPhoneCode
{
    public function __invoke(string $phone, string $code): string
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

        if (! $valid) {
            $otp?->increment('attempts');

            throw ProblemException::invalidOtp();
        }

        $otp->forceFill(['consumed_at' => now()])->save();

        return PhoneProof::issue($phone);
    }
}
