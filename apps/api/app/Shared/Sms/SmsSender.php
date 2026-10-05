<?php

declare(strict_types=1);

namespace App\Shared\Sms;

interface SmsSender
{
    /** @param  string  $phone  E.164, e.g. +94771234567 */
    public function send(string $phone, string $message): void;
}
