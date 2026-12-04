<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Ghi log loi va su kien he thong vao storage/logs/app-YYYY-MM-DD.log
 */
class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    private static function write(string $level, string $message, array $context = []): void
    {
        $logDir = defined('LOG_PATH') ? LOG_PATH : dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $file = $logDir . DIRECTORY_SEPARATOR . 'app-' . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        $line = sprintf("[%s] [%s] %s%s%s", $timestamp, $level, $message, $contextStr, PHP_EOL);

        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }
}
