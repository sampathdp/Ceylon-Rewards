<?php

return [

    /*
    | Rate limits (requests per minute). Starting values; tune with production data.
    */
    'rate_limits' => [
        'global_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 300),
    ],

    /*
    | First-party frontends. Used for CORS now and for mail links / Sanctum later.
    */
    'frontends' => [
        'web' => env('FRONTEND_WEB_URL', 'http://localhost:3000'),
        'admin' => env('FRONTEND_ADMIN_URL', 'http://localhost:3001'),
    ],

];
