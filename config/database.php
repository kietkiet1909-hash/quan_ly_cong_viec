<?php
return [
    'host'    => (string) env('DB_HOST', '127.0.0.1'),
    'port'    => (int) env('DB_PORT', 3307),
    'name'    => (string) env('DB_NAME', 'qlcv'),
    'user'    => (string) env('DB_USER', 'root'),
    'pass'    => (string) env('DB_PASS', ''),
    'charset' => 'utf8mb4',
];
