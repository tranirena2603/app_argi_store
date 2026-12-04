<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Quan ly Session an toan va Flash Message
 */
class Session
{
    private const FLASH_KEY = '_flash';
    private const OLD_INPUT_KEY = '_old_input';

    public static function start(array $config = []): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionName = (string) ($config['name'] ?? 'AGRI_STORE_SESSION');
        $lifetime = (int) ($config['lifetime'] ?? 7200);

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        session_name($sessionName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true)
            );
        }

        session_destroy();
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][$type] = $message;
    }

    public static function getFlash(string $type, ?string $default = null): ?string
    {
        $message = $_SESSION[self::FLASH_KEY][$type] ?? $default;
        unset($_SESSION[self::FLASH_KEY][$type]);
        return $message;
    }

    public static function pullAllFlashes(): array
    {
        $flashes = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);
        return is_array($flashes) ? $flashes : [];
    }

    public static function setOldInput(array $data): void
    {
        // Khong bao gio luu password vao old input
        unset($data['password'], $data['password_confirmation'], $data['current_password'], $data['new_password']);
        $_SESSION[self::OLD_INPUT_KEY] = $data;
    }

    public static function getOldInput(string $key, $default = '')
    {
        $old = $_SESSION[self::OLD_INPUT_KEY] ?? [];
        return $old[$key] ?? $default;
    }

    public static function clearOldInput(): void
    {
        unset($_SESSION[self::OLD_INPUT_KEY]);
    }
}
