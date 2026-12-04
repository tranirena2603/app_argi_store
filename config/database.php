<?php

declare(strict_types=1);

return [
    'connection' => (string) env_val('DB_CONNECTION', 'mysql'),
    'host' => (string) env_val('DB_HOST', '127.0.0.1'),
    'port' => (int) env_val('DB_PORT', 3306),
    'database' => (string) env_val('DB_DATABASE', 'agri_store'),
    'username' => (string) env_val('DB_USERNAME', 'root'),
    'password' => (string) env_val('DB_PASSWORD', ''),
    'charset' => (string) env_val('DB_CHARSET', 'utf8mb4'),
    'collation' => (string) env_val('DB_COLLATION', 'utf8mb4_unicode_ci'),
];
