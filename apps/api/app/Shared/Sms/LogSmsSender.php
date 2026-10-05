<?php

declare(strict_types=1);

namespace App\Shared\Sms;

use Illuminate\Support\Facades\Log;

/** Development/test sender: writes the SMS to the log instead of sending it. */
final class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info('SMS (not sent, no provider configured)', ['phone' => $phone, 'message' => $message]);
    }
}
