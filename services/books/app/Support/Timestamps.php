<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * API javoblarida vaqt UTC'da, "2026-11-29T05:10:00Z" shaklida chiqadi.
 */
final class Timestamps
{
    public static function utc(?DateTimeInterface $value): ?string
    {
        return $value === null
            ? null
            : Carbon::instance($value)->utc()->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * Kalendar sana (due_date), vaqt mintaqasiga bog'liq emas.
     */
    public static function date(?DateTimeInterface $value): ?string
    {
        return $value === null ? null : Carbon::instance($value)->format('Y-m-d');
    }
}
