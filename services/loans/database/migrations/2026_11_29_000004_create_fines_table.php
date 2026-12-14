<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fines', function (Blueprint $table) {
            $table->id();
            // Bitta berilmaga ko'pi bilan bitta jarima.
            $table->foreignId('loan_id')->unique('fines_loan_id_unique')->constrained('loans')->restrictOnDelete();
            $table->integer('days_overdue');
            $table->integer('rate_per_day');
            $table->integer('amount');
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
        });

        // Jarima faqat kechikkanda yaratiladi; stavka nusxasi saqlanadi (D-06); pul butun son (D-05).
        DB::statement('ALTER TABLE fines ADD CONSTRAINT fines_days_overdue_check CHECK (days_overdue > 0)');
        DB::statement('ALTER TABLE fines ADD CONSTRAINT fines_rate_per_day_check CHECK (rate_per_day > 0)');
        DB::statement('ALTER TABLE fines ADD CONSTRAINT fines_amount_check CHECK (amount = days_overdue * rate_per_day)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE fines DROP CONSTRAINT IF EXISTS fines_amount_check');
        DB::statement('ALTER TABLE fines DROP CONSTRAINT IF EXISTS fines_rate_per_day_check');
        DB::statement('ALTER TABLE fines DROP CONSTRAINT IF EXISTS fines_days_overdue_check');

        Schema::dropIfExists('fines');
    }
};
