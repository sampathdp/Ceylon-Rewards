<?php

use App\Modules\Identity\Models\User;

/*
| Two separate session guards over the one `users` table (ADR-0015, ADR-0005):
|
|   customer -> only users.type = 'customer'
|   admin    -> only users.type = 'admin'
|
| Both use the `typed` provider, which also refuses any account whose status is
| not `active`, so suspending an account ends its sessions on the next request.
| A customer session can therefore never authenticate an admin route, and the
| reverse, even if somebody forwards the other surface's cookie.
*/
return [

    'defaults' => [
        'guard' => 'customer',
        'passwords' => 'customers',
    ],

    'guards' => [
        // `remember` = minutes a "Remember me" sign-in lasts (30 days).
        'customer' => ['driver' => 'session', 'provider' => 'customers', 'remember' => 43200],
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
        // Bearer tokens for the customer mobile app (CustomerTokens). Same typed provider:
        // only active customers resolve. Never used for admin routes.
        'customer_token' => ['driver' => 'customer-token', 'provider' => 'customers'],
    ],

    'providers' => [
        'customers' => ['driver' => 'typed', 'model' => User::class, 'type' => 'customer'],
        'admins' => ['driver' => 'typed', 'model' => User::class, 'type' => 'admin'],
    ],

    /*
    | Password reset is offered to customers. Admin passwords are changed by the admin
    | themselves (authenticated) or reset by a Super Admin; there is deliberately no
    | public admin reset endpoint to attack.
    */
    'passwords' => [
        'customers' => [
            'provider' => 'customers',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => (int) env('AUTH_PASSWORD_TIMEOUT', 10800),

];
