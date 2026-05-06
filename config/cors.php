<?php

return [

    'paths' => ['api/*'], // ✅ FIXED

    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'], // ✅ FIXED

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];