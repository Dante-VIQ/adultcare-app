<?php

/*
| Security settings (headers, CSP, HTTPS). Read from the environment here so they survive
| `php artisan config:cache`.
|
| CSP_ENABLED=false         turns the Content-Security-Policy header off entirely
| CSP_REPORT_ONLY=true      sends it as Content-Security-Policy-Report-Only (log, don't block)
*/

$list = fn (?string $value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

return [
    'headers' => [
        'enabled' => env('SECURITY_HEADERS_ENABLED', true),
        // Strict-Transport-Security is only sent over HTTPS in production.
        'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),
        'hsts_preload' => env('HSTS_PRELOAD', false),
    ],

    'csp' => [
        'enabled' => env('CSP_ENABLED', true),
        'report_only' => env('CSP_REPORT_ONLY', false),
        'report_uri' => '/csp-report',

        /*
         | Every third-party host the public site and admin area load from. Add a host here
         | (or via the *_EXTRA env lists) if you add a new CDN, font, map or analytics script.
         |
         | 'unsafe-inline' / 'unsafe-eval' are required today because the pages use inline
         | <script>/<style>, and Livewire's Alpine build. Removing them
         | means moving inline scripts to nonce'd/bundled files - see SECURITY.md.
         */
        'script_src' => array_merge([
            "'self'", "'unsafe-inline'", "'unsafe-eval'",
            'https://cdn.jsdelivr.net',
            'https://cdnjs.cloudflare.com',
            'https://code.jquery.com',
            'https://analytics.ahrefs.com',
        ], $list(env('CSP_SCRIPT_EXTRA'))),

        'style_src' => array_merge([
            "'self'", "'unsafe-inline'",
            'https://fonts.googleapis.com',
            'https://fonts.bunny.net',
            'https://cdn.jsdelivr.net',
            'https://cdnjs.cloudflare.com',
        ], $list(env('CSP_STYLE_EXTRA'))),

        'font_src' => [
            "'self'", 'data:',
            'https://fonts.gstatic.com',
            'https://fonts.bunny.net',
            'https://cdnjs.cloudflare.com',
            'https://cdn.jsdelivr.net',
        ],

        // Photos come from our own uploads plus Unsplash/QR/placeholder services.
        'img_src' => ["'self'", 'data:', 'blob:', 'https:'],

        'connect_src' => array_merge(["'self'", 'https://analytics.ahrefs.com'], $list(env('CSP_CONNECT_EXTRA'))),

        // The contact page embeds an OpenStreetMap iframe.
        'frame_src' => ["'self'", 'https://www.openstreetmap.org'],
    ],
];
