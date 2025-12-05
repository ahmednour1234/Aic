<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('branch_translations', function (Blueprint $table) {
            // Drop existing unique constraint if exists
            $table->dropUnique(['branch_id', 'locale']);
            // Add new composite unique constraint: branch_id + locale + name
            $table->unique(['branch_id', 'locale', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('branch_translations', function (Blueprint $table) {
            // Drop the composite unique constraint
            $table->dropUnique(['branch_id', 'locale', 'name']);
            // Restore original unique constraint
            $table->unique(['branch_id', 'locale']);
        });
    }
};
