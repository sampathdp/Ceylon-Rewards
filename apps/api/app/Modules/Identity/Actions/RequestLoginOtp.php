<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\LoginOtp;
use App\Shared\Sms\SmsSender;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends a login code to a customer's phone. Nothing here says whether the number
 * belongs to an account: unknown numbers, suspended accounts and cooldown hits all
 * return normally, so this cannot be used to find out who is registered.
 */
final class RequestLoginOtp
{
    public function __construct(private readonly SmsSender $sms) {}

    public function __invoke(string $phone): void
    {
        $user = Auth::createUserProvider('customers')?->retrieveByCredentials(['phone' => $phone]);
        if ($user === null) {
            return;
        }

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
            Log::error('Login code SMS failed', ['error' => $e->getMessage()]);
        }
    }
}
