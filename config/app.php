<?php

declare(strict_types=1);

/**
 * Nap bien moi truong tu file .env (chi nap mot lan)
 */
if (!function_exists('agri_load_env')) {
    function agri_load_env(string $envPath): void
    {
        static $loaded = false;
        if ($loaded || !is_file($envPath)) {
            $loaded = true;
            return;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            $loaded = true;
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }

            $eqPos = strpos($line, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $eqPos));
            $value = trim(substr($line, $eqPos + 1));

            if ($value !== '') {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            if ($key !== '' && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }

        $loaded = true;
    }
}

if (!function_exists('env_val')) {
    function env_val(string $key, $default = null)
    {
        if (array_key_exists($key, $_ENV)) {
            $val = $_ENV[$key];
        } elseif (array_key_exists($key, $_SERVER)) {
            $val = $_SERVER[$key];
        } else {
            $val = getenv($key);
            if ($val === false) {
                return $default;
            }
        }

        $lower = strtolower((string) $val);
        if ($lower === 'true') {
            return true;
        }
        if ($lower === 'false') {
            return false;
        }
        if ($lower === 'null') {
            return null;
        }

        return $val;
    }
}

$rootPath = dirname(__DIR__);
agri_load_env($rootPath . DIRECTORY_SEPARATOR . '.env');

return [
    'name' => (string) env_val('APP_NAME', 'AGRI STORE'),
    'env' => (string) env_val('APP_ENV', 'local'),
    'debug' => (bool) env_val('APP_DEBUG', false),
    'url' => rtrim((string) env_val('APP_URL', 'http://localhost/app_agri_store/public'), '/'),
    'timezone' => (string) env_val('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),
    'session' => [
        'name' => (string) env_val('SESSION_NAME', 'AGRI_STORE_SESSION'),
        'lifetime' => (int) env_val('SESSION_LIFETIME', 7200),
    ],
    'csrf' => [
        'token_name' => (string) env_val('CSRF_TOKEN_NAME', '_csrf_token'),
    ],
    'upload' => [
        'max_size_mb' => (int) env_val('UPLOAD_MAX_SIZE_MB', 5),
        'allowed_extensions' => array_filter(array_map('trim', explode(',', (string) env_val('UPLOAD_ALLOWED_EXTENSIONS', 'jpg,jpeg,png,webp')))),
    ],
    'inventory' => [
        'expiry_warning_days' => (int) env_val('EXPIRY_WARNING_DAYS', 30),
        'method' => (string) env_val('INVENTORY_METHOD', 'FEFO'),
    ],
    'currency_symbol' => (string) env_val('CURRENCY_SYMBOL', '₫'),
];
