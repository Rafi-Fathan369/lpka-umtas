<?php

return [
    // Campus adapters are deliberately unavailable until official specifications are supplied.
    'siakad' => [
        'enabled' => (bool) env('INTEGRATIONS_SIAKAD_ENABLED', false),
        'driver' => env('INTEGRATIONS_SIAKAD_DRIVER', 'disabled'),
        'base_url' => env('INTEGRATIONS_SIAKAD_BASE_URL'),
        'token' => env('INTEGRATIONS_SIAKAD_TOKEN'),
    ],
    'sso' => [
        'enabled' => (bool) env('INTEGRATIONS_SSO_ENABLED', false),
        'driver' => env('INTEGRATIONS_SSO_DRIVER', 'disabled'),
        'client_id' => env('INTEGRATIONS_SSO_CLIENT_ID'),
        'client_secret' => env('INTEGRATIONS_SSO_CLIENT_SECRET'),
        'redirect_uri' => env('INTEGRATIONS_SSO_REDIRECT_URI'),
    ],
    'tracer' => [
        'enabled' => (bool) env('INTEGRATIONS_TRACER_ENABLED', false),
        'driver' => env('INTEGRATIONS_TRACER_DRIVER', 'disabled'),
        'base_url' => env('INTEGRATIONS_TRACER_BASE_URL'),
        'token' => env('INTEGRATIONS_TRACER_TOKEN'),
    ],
    'whatsapp' => [
        'enabled' => (bool) env('INTEGRATIONS_WHATSAPP_ENABLED', false),
        'driver' => env('INTEGRATIONS_WHATSAPP_DRIVER', 'disabled'),
        'base_url' => env('INTEGRATIONS_WHATSAPP_BASE_URL'),
        'token' => env('INTEGRATIONS_WHATSAPP_TOKEN'),
    ],
    'email' => [
        'enabled' => (bool) env('INTEGRATIONS_EMAIL_ENABLED', false),
        'driver' => 'laravel',
        // An opt-in local transport cannot accidentally deliver development notices externally.
        'mailer' => env('INTEGRATIONS_EMAIL_MAILER', 'array'),
    ],
    'queue' => 'integrations',
    // Requirements for future institution-approved HTTP adapters; no HTTP adapter exists yet.
    'http' => ['timeout' => 10, 'connect_timeout' => 3, 'attempts' => 2, 'verify' => true, 'allow_redirects' => false, 'https_only' => true],
];
