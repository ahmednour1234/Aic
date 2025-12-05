<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add visit_at column before check_in using raw SQL
        // MySQL doesn't support BEFORE, so we use AFTER status (which comes before check_in)
        DB::statement('ALTER TABLE visits ADD COLUMN visit_at TIMESTAMP NULL AFTER status');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn('visit_at');
        });
    }
};
