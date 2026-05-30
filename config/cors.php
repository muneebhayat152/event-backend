<?php

$configured = env('CORS_ALLOWED_ORIGINS', env('FRONTEND_URL'));

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => filled($configured)
        ? array_values(array_filter(array_map('trim', explode(',', $configured))))
        : ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
