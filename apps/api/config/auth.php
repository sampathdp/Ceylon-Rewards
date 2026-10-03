<?php

/*
| Intentionally empty. Identity is introduced in Phase 2 as separate guards
| (customer, admin) on separate tables (ADR-0005). There is no default `users`
| table or web guard.
*/
return [

    'defaults' => [
        'guard' => null,
        'passwords' => null,
    ],

    'guards' => [],

    'providers' => [],

    'passwords' => [],

    'password_timeout' => (int) env('AUTH_PASSWORD_TIMEOUT', 10800),

];
