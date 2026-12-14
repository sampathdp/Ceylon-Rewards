<?php

declare(strict_types=1);

/*
 * Organization platform settings (docs/ORGANIZATION_PLATFORM_ARCHITECTURE.md).
 *
 * `reserved_slugs` must contain every top-level path of the public web app and the API host, so an
 * organization website at /{slug} can never shadow a global page. The web app mirrors this list in
 * apps/web/src/lib/org-site/reserved.ts; tests on both sides fail if the lists drift.
 */
return [
    'reserved_slugs' => [
        '_', '_next', 'about', 'account', 'admin', 'api', 'app', 'assets', 'backend', 'become-a-partner', 'blog',
        'brand', 'categories', 'ceylon-rewards', 'contact', 'dashboard', 'favicon-ico', 'forgot-password', 'help',
        'home', 'how-it-works', 'images', 'index', 'login', 'logout', 'media', 'mediapipe', 'membership', 'news', 'offers',
        'org', 'organization', 'organizations', 'partners', 'preview', 'privacy', 'public', 'register',
        'reset-password', 'robots-txt', 'search', 'settings', 'signin', 'signup', 'sitemap', 'sitemap-xml',
        'static', 'storage', 'support', 'terms', 'verify', 'www',
    ],

    /** Font library keys; the web app maps each key to a self-hosted next/font face. */
    'fonts' => [
        'manrope', 'inter', 'poppins', 'montserrat', 'dm-sans', 'work-sans', 'nunito',
        'cinzel', 'playfair-display', 'lora', 'merriweather', 'cormorant-garamond', 'source-serif', 'system',
    ],

    /** Seconds a public website payload may stay cached (the content version invalidates it sooner). */
    'public_cache_ttl' => (int) env('ORGANIZATION_SITE_CACHE_TTL', 600),
];
