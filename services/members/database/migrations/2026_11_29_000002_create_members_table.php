<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('email', 255)->unique('members_email_unique');
            $table->string('phone', 13)->nullable();
            $table->string('status', 10)->default('active');
            $table->timestampsTz();
        });

        // BR-5: status faqat active yoki blocked.
        DB::statement("ALTER TABLE members ADD CONSTRAINT members_status_check CHECK (status IN ('active', 'blocked'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE members DROP CONSTRAINT IF EXISTS members_status_check');

        Schema::dropIfExists('members');
    }
};
