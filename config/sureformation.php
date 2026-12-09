<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API key
    |--------------------------------------------------------------------------
    |
    | Your Partner API key. An sf_test_... key talks to the sandbox host and an
    | sf_live_... key to the live host, so the key alone decides the environment.
    |
    */

    'api_key' => env('SUREFORMATION_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | HTTP client
    |--------------------------------------------------------------------------
    |
    | Leave these null to keep the SDK defaults: the host for the key (live or sandbox),
    | a 30 second timeout and 2 retries on 429, 5xx and network errors.
    |
    */

    'base_url' => env('SUREFORMATION_BASE_URL'),

    'timeout' => env('SUREFORMATION_TIMEOUT'),

    'max_retries' => env('SUREFORMATION_MAX_RETRIES'),

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    |
    | secret     The endpoint signing secret, returned once when you create the webhook endpoint (or rotate its secret).
    | secrets    More signing secrets, for when you run several endpoints. A comma-separated
    |            SUREFORMATION_WEBHOOK_SECRETS works too. A request is accepted when it matches any of them.
    | enabled    Register the webhook route.
    | path       The route path. Point your endpoint at https://your-app.example/{path}.
    | middleware Extra middleware (for example a throttle). Signature checking is always added.
    | tolerance  Seconds a signature timestamp may differ from now. 300 is the API default.
    | log        Log every verified event (type and id) at info level.
    | dedupe_ttl Minutes an event id is remembered so a retry does not fire twice.
    | cache_store Cache store for that memory (null uses the default store).
    |
    */

    'webhook' => [
        'secret' => env('SUREFORMATION_WEBHOOK_SECRET'),
        'secrets' => array_values(array_filter(array_map('trim', explode(',', (string) env('SUREFORMATION_WEBHOOK_SECRETS', ''))))),
        'enabled' => env('SUREFORMATION_WEBHOOK_ENABLED', true),
        'path' => env('SUREFORMATION_WEBHOOK_PATH', 'sureformation/webhook'),
        'middleware' => [],
        'tolerance' => env('SUREFORMATION_WEBHOOK_TOLERANCE', 300),
        'log' => env('SUREFORMATION_WEBHOOK_LOG', false),
        'dedupe_ttl' => 1440,
        'cache_store' => env('SUREFORMATION_WEBHOOK_CACHE_STORE'),
    ],

];
