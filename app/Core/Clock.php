<?php

declare(strict_types=1);

namespace App\Core;

/** Une seule horloge (celle de PHP), au format ISO que SQL Server lit quelle que soit la langue du compte. */
final class Clock
{
    public static function now(): string
    {
        return date('Y-m-d\TH:i:s');
    }

    public static function today(): string
    {
        return date('Y-m-d');
    }

    public static function inDays(int $days): string
    {
        return date('Y-m-d', strtotime(sprintf('%+d days', $days)));
    }

    public static function minutesAgo(int $minutes): string
    {
        return date('Y-m-d\TH:i:s', time() - $minutes * 60);
    }
}
