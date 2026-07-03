<?php
return [
    'max_attempts' => env('THROTTLE_MAX_ATTEMPTS', 60),
    'excluded_paths' => [
        'api/*/auth/check',
        'api/*/pos/*',
    ],
];
