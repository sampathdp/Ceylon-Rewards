<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use Illuminate\Support\Facades\Auth;

/**
 * Sends a login code to a customer's phone. Nothing here says whether the number
 * belongs to an account: unknown numbers, suspended accounts and cooldown hits all
 * return normally, so this cannot be used to find out who is registered.
 */
final class RequestLoginOtp
{
    public function __construct(private readonly SendPhoneCode $send) {}

    public function __invoke(string $phone): void
    {
        $user = Auth::createUserProvider('customers')?->retrieveByCredentials(['phone' => $phone]);
        if ($user === null) {
            return;
        }

        ($this->send)($phone);
    }
}
