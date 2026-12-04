<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Database;

/**
 * Sinh ma chung tu va ma doi tuong tu dong theo quy uoc AGRI STORE
 */
class CodeGenerator
{
    public static function nextSequential(string $table, string $column, string $prefix, int $padLength = 4): string
    {
        $db = Database::getInstance();
        $like = $prefix . '%';
        $sql = "SELECT `{$column}` FROM `{$table}` WHERE `{$column}` LIKE :prefix ORDER BY `id` DESC LIMIT 1";
        $lastCode = $db->fetchColumn($sql, ['prefix' => $like]);

        $nextNum = 1;
        if (is_string($lastCode) && strpos($lastCode, $prefix) === 0) {
            $suffix = substr($lastCode, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextNum = ((int) $suffix) + 1;
            }
        }

        return $prefix . str_pad((string) $nextNum, $padLength, '0', STR_PAD_LEFT);
    }

    public static function nextDailyCode(string $table, string $column, string $prefix, int $padLength = 3): string
    {
        $datePrefix = $prefix . '-' . date('Ymd') . '-';
        $db = Database::getInstance();
        $sql = "SELECT `{$column}` FROM `{$table}` WHERE `{$column}` LIKE :prefix ORDER BY `id` DESC LIMIT 1";
        $lastCode = $db->fetchColumn($sql, ['prefix' => $datePrefix . '%']);

        $nextNum = 1;
        if (is_string($lastCode) && strpos($lastCode, $datePrefix) === 0) {
            $suffix = substr($lastCode, strlen($datePrefix));
            if (ctype_digit($suffix)) {
                $nextNum = ((int) $suffix) + 1;
            }
        }

        return $datePrefix . str_pad((string) $nextNum, $padLength, '0', STR_PAD_LEFT);
    }
}
