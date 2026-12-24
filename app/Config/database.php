<?php
declare(strict_types=1);

return [
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => (int) env('DB_PORT', 3306),
    'name' => env('DB_NAME', 'agroconnect'),
    'user' => env('DB_USER', 'agroconnect'),
    'pass' => (string) env('DB_PASS', ''),
];
