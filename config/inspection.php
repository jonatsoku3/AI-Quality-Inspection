<?php

return [
    'driver' => env('INSPECTION_DRIVER', 'mock'),

    'service' => [
        'url' => env('INSPECTION_SERVICE_URL', 'http://127.0.0.1:8081'),
        'token' => env('INSPECTION_SERVICE_TOKEN'),
        'timeout' => (int) env('INSPECTION_SERVICE_TIMEOUT', 120),
    ],
];
