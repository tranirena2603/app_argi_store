<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Session;

/**
 * Cac ham bao mat: XSS, CSRF, Password Hashing, Client Info
 */
class Security
{
    public static function escape($value): string
    {
        if ($value === null) {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        $tokenName = self::csrfTokenName();
        $token = Session::get($tokenName);
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::set($tokenName, $token);
        }

        return $token;
    }

    public static function regenerateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        Session::set(self::csrfTokenName(), $token);
        return $token;
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $sessionToken = Session::get(self::csrfTokenName());
        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    public static function csrfTokenName(): string
    {
        $name = env_val('CSRF_TOKEN_NAME', '_csrf_token');
        return is_string($name) && $name !== '' ? $name : '_csrf_token';
    }

    public static function hashPassword(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_BCRYPT);
    }

    public static function verifyPassword(string $plainPassword, string $hash): bool
    {
        return password_verify($plainPassword, $hash);
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return substr((string) $ip, 0, 45);
    }

    public static function userAgent(): string
    {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        return substr((string) $ua, 0, 255);
    }
}
