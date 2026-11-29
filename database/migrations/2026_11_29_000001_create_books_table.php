<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn', 13)->unique('books_isbn_unique');
            $table->string('title', 255);
            $table->string('author', 255);
            $table->smallInteger('published_year')->nullable();
            $table->integer('total_copies');
            $table->integer('available_copies');
            $table->timestampsTz();
        });

        // BR-1 ning baza darajasidagi himoyasi (D-03): nusxa soni hech qachon manfiy bo'lmaydi.
        DB::statement('ALTER TABLE books ADD CONSTRAINT books_published_year_check CHECK (published_year IS NULL OR published_year >= 1450)');
        DB::statement('ALTER TABLE books ADD CONSTRAINT books_total_copies_check CHECK (total_copies >= 0)');
        DB::statement('ALTER TABLE books ADD CONSTRAINT books_available_copies_check CHECK (available_copies >= 0 AND available_copies <= total_copies)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE books DROP CONSTRAINT IF EXISTS books_available_copies_check');
        DB::statement('ALTER TABLE books DROP CONSTRAINT IF EXISTS books_total_copies_check');
        DB::statement('ALTER TABLE books DROP CONSTRAINT IF EXISTS books_published_year_check');

        Schema::dropIfExists('books');
    }
};
