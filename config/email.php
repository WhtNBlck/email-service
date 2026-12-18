<?php

use App\Services\Email\Providers\NullProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | Email Service — provider integration
    |--------------------------------------------------------------------------
    |
    | The external provider has NOT been chosen yet. The owner will supply the
    | API URL / webhook and its documentation. Until then the default driver
    | is "null": it implements the adapter contract but refuses to send.
    |
    | Do NOT add guessed endpoints, headers or payload schemas here. Any real
    | provider adapter must be added only after its documentation arrives and
    | then listed in "providers" below.
    |
    */

    'provider' => env('EMAIL_PROVIDER') ?: 'null',

    'providers' => [
        'null' => [
            'driver' => NullProvider::class,
            'config' => [],
        ],
        // 'supplied-provider' => [
        //     'driver' => ...,
        //     'config' => ['base_url' => env(...), ...],
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue / processing foundation
    |--------------------------------------------------------------------------
    */

    'queue' => [
        'connection' => env('EMAIL_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'database')),
        'name' => env('EMAIL_QUEUE', 'emails'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retry limits (design values; enforced when the pipeline is implemented)
    |--------------------------------------------------------------------------
    */

    'retry' => [
        'max_attempts' => (int) env('EMAIL_RETRY_MAX_ATTEMPTS', 3),
        'backoff_seconds' => array_map(
            'intval',
            array_filter(explode(',', (string) env('EMAIL_RETRY_BACKOFF', '60,300,900')))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Idempotency / duplicate prevention
    |--------------------------------------------------------------------------
    */

    'idempotency' => [
        'window_hours' => (int) env('EMAIL_IDEMPOTENCY_WINDOW_HOURS', 24),
    ],

    /*
    |--------------------------------------------------------------------------
    | Processing safety
    |--------------------------------------------------------------------------
    */

    'processing' => [
        'timeout_seconds' => (int) env('EMAIL_PROCESSING_TIMEOUT_SECONDS', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Provider credentials (placeholders — supplied by owner later)
    |--------------------------------------------------------------------------
    |
    | Never commit real credentials. These remain empty until the provider
    | documentation is supplied and a real adapter is implemented.
    |
    */

    'provider_credentials' => [
        'base_url' => env('EMAIL_PROVIDER_BASE_URL'),
        'api_key' => env('EMAIL_PROVIDER_API_KEY'),
        'webhook_secret' => env('EMAIL_PROVIDER_WEBHOOK_SECRET'),
    ],

];
