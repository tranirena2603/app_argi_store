<?php

declare(strict_types=1);

use App\Core\Session;
use App\Helpers\Format;
use App\Helpers\Security;

if (!function_exists('e')) {
    function e($value): string
    {
        return Security::escape($value);
    }
}

if (!function_exists('base_path')) {
    function base_path(): string
    {
        static $basePath = null;
        if ($basePath !== null) {
            return $basePath;
        }

        if (PHP_SAPI === 'cli') {
            $appUrl = (string) env_val('APP_URL', '');
            $parsed = parse_url($appUrl, PHP_URL_PATH);
            $basePath = is_string($parsed) ? rtrim($parsed, '/') : '';
            return $basePath;
        }

        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = str_replace('\\', '/', dirname($scriptName));
        $dir = rtrim($dir, '/');
        $basePath = ($dir === '' || $dir === '.') ? '' : $dir;
        return $basePath;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $clean = '/' . ltrim($path, '/');
        if ($clean === '//') {
            $clean = '/';
        }
        $base = base_path();
        if ($clean === '/' && $base !== '') {
            return $base . '/';
        }
        return $base . $clean;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return base_path() . '/' . ltrim($path, '/');
    }
}

if (!function_exists('current_path')) {
    function current_path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? rawurldecode($path) : '/';
        $base = base_path();
        if ($base !== '' && strpos($path, $base) === 0) {
            $path = substr($path, strlen($base));
        }
        $rootBase = preg_replace('#/public$#', '', $base);
        if ($rootBase !== '' && strpos($path, $rootBase) === 0) {
            $path = substr($path, strlen($rootBase));
        }
        $normalized = '/' . trim($path, '/');
        return $normalized === '//' ? '/' : $normalized;
    }
}

if (!function_exists('is_active_route')) {
    function is_active_route(string $prefix): bool
    {
        $current = current_path();
        if ($prefix === '/dashboard') {
            return $current === '/' || $current === '/dashboard';
        }
        if ($prefix === '/sales') {
            return $current === '/sales';
        }
        if ($prefix === '/sales/history') {
            return strpos($current, '/sales/') === 0;
        }
        return $current === $prefix || strpos($current, $prefix . '/') === 0;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Security::csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        $name = Security::csrfTokenName();
        $token = Security::csrfToken();
        return '<input type="hidden" name="' . e($name) . '" value="' . e($token) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, $default = '')
    {
        return Session::getOldInput($key, $default);
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        $user = Session::get('auth_user');
        return is_array($user) ? $user : null;
    }
}

if (!function_exists('can')) {
    function can(string $permissionCode): bool
    {
        $user = auth_user();
        if ($user === null) {
            return false;
        }
        $roles = $user['roles'] ?? [];
        if (in_array('admin', $roles, true)) {
            return true;
        }
        $permissions = $user['permissions'] ?? [];
        return in_array($permissionCode, $permissions, true);
    }
}

if (!function_exists('has_role')) {
    function has_role(string $roleCode): bool
    {
        $user = auth_user();
        if ($user === null) {
            return false;
        }
        return in_array($roleCode, $user['roles'] ?? [], true);
    }
}

if (!function_exists('format_money')) {
    function format_money($amount, bool $withSymbol = true): string
    {
        return Format::money($amount, $withSymbol);
    }
}

if (!function_exists('format_qty')) {
    function format_qty($qty): string
    {
        return Format::quantity($qty);
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date): string
    {
        return Format::date($date);
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(?string $datetime): string
    {
        return Format::datetime($datetime);
    }
}
