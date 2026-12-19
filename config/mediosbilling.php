<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| MediosBilling integration
|--------------------------------------------------------------------------
|
| ZanivaPost holds no payment credentials: billing lives in MediosBilling.
| MediosBilling reads per-workspace usage from the read-only usage API
| (routes/mediosbilling.php, docs/zaniva/USAGE-API.md).
|
*/

return [

    'usage_api' => [

        /*
         * The single service key MediosBilling authenticates and signs with.
         * Empty or unset never authenticates: every request gets a 401.
         * It grants the usage API only, never the workspace API or MCP.
         */
        'key' => env('MEDIOSBILLING_USAGE_KEY'),

        /* Allowed clock difference for X-Timestamp, in seconds. */
        'signature_tolerance_seconds' => 300,

        /* How long a used X-Nonce is remembered, in seconds. */
        'nonce_ttl_seconds' => 600,

        /* Cache store for nonces; null uses the default store (Redis in production). */
        'nonce_cache_store' => env('MEDIOSBILLING_NONCE_CACHE_STORE'),

        /* Longest period one request may cover, in days. */
        'max_range_days' => 366,

        'per_page_default' => 50,

        'per_page_max' => 100,

    ],

];
