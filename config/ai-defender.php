<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Connector Token
    |--------------------------------------------------------------------------
    |
    | The token issued by Ulinzipro when you create a connector for your asset.
    | Starts with "aiconn_". Find it in your Ulinzipro dashboard.
    |
    */
    'token' => env('AI_DEFENDER_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Ingestion Endpoint
    |--------------------------------------------------------------------------
    */
    'endpoint' => env('AI_DEFENDER_ENDPOINT', 'https://ai.ulinzipro.com/api/ai/ingest/event'),

    /*
    |--------------------------------------------------------------------------
    | Enable / Disable
    |--------------------------------------------------------------------------
    |
    | Set to false to disable observation entirely (e.g., during local dev).
    |
    */
    'enabled' => env('AI_DEFENDER_ENABLED', true),

        /*
    |--------------------------------------------------------------------------
    | Enable Enforcement
    |--------------------------------------------------------------------------
    |
    | When true, block and rate_limit actions are enforced (requests are
    | rejected with 403/429 before reaching your app). When false, events
    | are still observed but no enforcement happens.
    |
    */
    'enforce_enabled' => env('AI_DEFENDER_ENFORCE_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Sample Rate
    |--------------------------------------------------------------------------
    |
    | Fraction of requests to observe (0.0 to 1.0). Bots repeat — 10% sampling
    | captures ~99% of the signal at 10% of the cost.
    |
    */
    'sample_rate' => (float) env('AI_DEFENDER_SAMPLE_RATE', 0.1),

    /*
    |--------------------------------------------------------------------------
    | Excluded Paths
    |--------------------------------------------------------------------------
    |
    | Never report requests to these paths. Uses Laravel's `$request->is()`
    | pattern syntax.
    |
    */
    'except' => [
        'health',
        'up',
        'favicon.ico',
        '_debugbar/*',
        'horizon/*',
        'telescope/*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto-Register Middleware
    |--------------------------------------------------------------------------
    |
    | When true, the middleware is appended to the "web" group automatically.
    | Set to false if you want to attach it manually to specific routes.
    |
    */
    'auto_register_middleware' => env('AI_DEFENDER_AUTO_REGISTER', true),

    /*
    |--------------------------------------------------------------------------
    | Timeout (seconds)
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('AI_DEFENDER_TIMEOUT', 2),

    /*
    |--------------------------------------------------------------------------
    | Batch Size
    |--------------------------------------------------------------------------
    */
    'batch_size' => (int) env('AI_DEFENDER_BATCH_SIZE', 100),
];