<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            // Kitob books servisida (D-41): FK yo'q, faqat ID.
            $table->unsignedBigInteger('book_id');
            // A'zo members servisida (D-44): FK yo'q, faqat ID.
            $table->unsignedBigInteger('member_id');
            $table->timestampTz('issued_at');
            $table->date('due_date');
            $table->timestampTz('returned_at')->nullable();
            $table->timestampsTz();

            // BR-8 tekshiruvi va JOIN uchun.
            $table->index('book_id', 'loans_book_idx');
        });

        DB::statement('ALTER TABLE loans ADD CONSTRAINT loans_returned_after_issued_check CHECK (returned_at IS NULL OR returned_at >= issued_at)');

        // BR-6 ni baza darajasida kafolatlaydi: a'zo bir kitobning ikkita aktiv berilmasiga ega bo'la olmaydi.
        DB::statement('CREATE UNIQUE INDEX loans_active_member_book_unique ON loans (member_id, book_id) WHERE returned_at IS NULL');
        // BR-2 uchun aktiv berilmalarni tez sanash.
        DB::statement('CREATE INDEX loans_active_member_idx ON loans (member_id) WHERE returned_at IS NULL');
        // Kechikkanlar ro'yxati (FR-7).
        DB::statement('CREATE INDEX loans_overdue_idx ON loans (due_date) WHERE returned_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS loans_overdue_idx');
        DB::statement('DROP INDEX IF EXISTS loans_active_member_idx');
        DB::statement('DROP INDEX IF EXISTS loans_active_member_book_unique');
        DB::statement('ALTER TABLE loans DROP CONSTRAINT IF EXISTS loans_returned_after_issued_check');

        Schema::dropIfExists('loans');
    }
};
