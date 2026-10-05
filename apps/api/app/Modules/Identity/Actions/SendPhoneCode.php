<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\LoginOtp;
use App\Shared\Sms\SmsSender;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Issues a one-time code for a phone number and texts it. Used for phone login (where the
 * number must belong to an account) and for confirming a number before registration (where it
 * does not exist yet). It never says whether an SMS went out, and a code requested inside the
 * resend cooldown is silently not issued.
 */
final class SendPhoneCode
{
    public function __construct(private readonly SmsSender $sms) {}

    public function __invoke(string $phone): void
    {
        $cooldown = (int) config('security.otp.resend_cooldown_seconds');
        $recent = LoginOtp::query()->where('phone', $phone)->where('created_at', '>', now()->subSeconds($cooldown))->exists();
        if ($recent) {
            return;
        }

        // Older codes stop working the moment a new one is issued.
        LoginOtp::query()->where('phone', $phone)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        $length = (int) config('security.otp.length');
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        $otp = (new LoginOtp)->fill([
            'phone' => $phone,
            'code_hash' => LoginOtp::hash($phone, $code),
            'expires_at' => now()->addMinutes((int) config('security.otp.ttl_minutes')),
        ]);
        $otp->created_at = now();
        $otp->save();

        try {
            $this->sms->send($phone, "Your Ceylon Rewards code is {$code}. It expires in ".config('security.otp.ttl_minutes').' minutes. Do not share it.');
        } catch (Throwable $e) {
            // The caller must not learn whether an SMS went out; operators see it in the log.
            Log::error('Phone code SMS failed', ['error' => $e->getMessage()]);
        }
    }
}
