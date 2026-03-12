<?php

return [
    'api_base_url' => env('QUOTES_API_BASE_URL', 'https://dummyjson.com'),
    'rate_limit' => [
        'max_attempts' => env('QUOTES_RATE_LIMIT_MAX', 30),
        'decay_seconds' => env('QUOTES_RATE_LIMIT_DECAY', 60),
    ],
    'cache' => [
        'ttl' => env('QUOTES_CACHE_TTL', 3600),
        'key' => 'fmt_receptacle_quotes',
    ],
];
