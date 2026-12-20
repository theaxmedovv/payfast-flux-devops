<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Bitta a'zo uchun navbat (D-44). A'zo qatori boshqa servisda, shuning uchun qulf berilmalar bazasida:
 * PostgreSQL advisory qulfi tranzaksiya tugaguncha ushlanadi. Berish (limit, takror, nusxa band qilish, yozish)
 * va a'zoni o'chirishdan oldingi hisob bir xil qulfni oladi, shuning uchun biri ikkinchisini kutadi.
 * Boshqa a'zolar kutmaydi. Faqat ochiq tranzaksiya ichida chaqiriladi.
 */
final class MemberLock
{
    public static function key(int $memberId): string
    {
        return 'member-loans:'.$memberId;
    }

    public static function acquire(int $memberId): void
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [self::key($memberId)]);
    }
}
