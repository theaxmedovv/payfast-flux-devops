<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // D-44: o'chirish jarayonidagi a'zo "deleting" holatida bo'ladi.
    public function up(): void
    {
        DB::statement('ALTER TABLE members DROP CONSTRAINT IF EXISTS members_status_check');
        DB::statement("ALTER TABLE members ADD CONSTRAINT members_status_check CHECK (status IN ('active', 'blocked', 'deleting'))");
    }

    public function down(): void
    {
        DB::statement("UPDATE members SET status = 'blocked' WHERE status = 'deleting'");
        DB::statement('ALTER TABLE members DROP CONSTRAINT IF EXISTS members_status_check');
        DB::statement("ALTER TABLE members ADD CONSTRAINT members_status_check CHECK (status IN ('active', 'blocked'))");
    }
};
