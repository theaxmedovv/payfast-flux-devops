<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kitoblar books servisiga o'tdi (D-41): loans.book_id endi boshqa servis jadvaliga FK emas.
 * Eski bazada (v1.0.0 dan) FK bor; yangi bazada yo'q, shuning uchun IF EXISTS.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE loans DROP CONSTRAINT IF EXISTS loans_book_id_foreign');
    }

    public function down(): void
    {
        // FK qaytarilmaydi: books jadvali boshqa servisga tegishli.
    }
};
