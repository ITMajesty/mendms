<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'http://localhost:3000',
        'http://127.0.0.1:3000',
        'http://192.168.100.10:3000',
        'http://192.168.100.9:3000',
        'https://majestyenerbion.dev',
        'http://majestyenerbion.dev',
    ],
    'allowed_origins_patterns' => ['#^http://192\.168\.\d+\.\d+:3000$#'],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];