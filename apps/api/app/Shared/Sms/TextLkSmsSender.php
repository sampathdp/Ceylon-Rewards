<?php

declare(strict_types=1);

namespace App\Shared\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Sends through Text.lk (https://app.text.lk/developers/docs): POST /sms/send with a bearer token. */
final class TextLkSmsSender implements SmsSender
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $token,
        private readonly string $senderId,
    ) {}

    public function send(string $phone, string $message): void
    {
        $response = Http::withToken($this->token)
            ->acceptJson()
            ->asJson()
            ->timeout(10)
            ->post(rtrim($this->baseUrl, '/').'/sms/send', [
                // Text.lk wants the number without the leading "+".
                'recipient' => ltrim($phone, '+'),
                'sender_id' => $this->senderId,
                'type' => 'plain',
                'message' => $message,
            ]);

        if ($response->failed() || $response->json('status') === 'error') {
            // Never include the message (it holds a code) or the full number in the exception.
            throw new RuntimeException('Text.lk rejected the SMS (HTTP '.$response->status().').');
        }
    }
}
