<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Dinh dang tien te VND, ngay thang tieng Viet va so luong
 */
class Format
{
    public static function money($amount, bool $withSymbol = true): string
    {
        $num = (float) ($amount ?? 0);
        $formatted = number_format($num, 0, ',', '.');
        if (!$withSymbol) {
            return $formatted;
        }
        $symbol = (string) env_val('CURRENCY_SYMBOL', '₫');
        return $formatted . ' ' . $symbol;
    }

    public static function quantity($qty, int $maxDecimals = 4): string
    {
        $num = (float) ($qty ?? 0);
        $formatted = number_format($num, $maxDecimals, ',', '.');
        if (strpos($formatted, ',') !== false) {
            $formatted = rtrim($formatted, '0');
            $formatted = rtrim($formatted, ',');
        }
        return $formatted;
    }

    public static function date(?string $date, string $format = 'd/m/Y'): string
    {
        if ($date === null || trim($date) === '') {
            return '-';
        }
        $ts = strtotime($date);
        return $ts === false ? $date : date($format, $ts);
    }

    public static function datetime(?string $datetime, string $format = 'd/m/Y H:i'): string
    {
        return self::date($datetime, $format);
    }

    public static function daysUntil(?string $date): ?int
    {
        if ($date === null || trim($date) === '') {
            return null;
        }
        $target = strtotime(date('Y-m-d', strtotime($date)));
        $today = strtotime(date('Y-m-d'));
        if ($target === false || $today === false) {
            return null;
        }
        return (int) round(($target - $today) / 86400);
    }
}
