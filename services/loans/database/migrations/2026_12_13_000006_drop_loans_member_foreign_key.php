<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // D-44: a'zolar jadvali boshqa servisga o'tdi; eski bazalarda qolgan tashqi kalit olib tashlanadi.
    public function up(): void
    {
        DB::statement('ALTER TABLE loans DROP CONSTRAINT IF EXISTS loans_member_id_foreign');
    }

    public function down(): void
    {
        // Qaytarilmaydi: a'zolar jadvali bu servisda yo'q.
    }
};
