<?php

/*
| Exact-origin allow-list taken from config/api.php (never "*"). Credentials are
| allowed because first-party SPAs use cookie auth (ADR-0005, Phase 2).
*/
return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    // The admin panel is served by the web app on the same origin, so one origin is all there is.
    'allowed_origins' => [env('FRONTEND_WEB_URL', 'http://localhost:3000')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept', 'Content-Type', 'X-Requested-With', 'X-XSRF-TOKEN', 'X-Request-Id', 'Idempotency-Key', 'If-Match',
    ],

    'exposed_headers' => ['X-Request-Id', 'Retry-After', 'ETag'],

    'max_age' => 600,

    'supports_credentials' => true,

];
