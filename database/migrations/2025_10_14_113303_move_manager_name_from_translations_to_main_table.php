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
        // Add name column to managers table
        Schema::table('managers', function (Blueprint $table) {
            $table->string('name')->after('job_id')->nullable();
        });
        
        // Copy data from translations to main table (English locale)
        DB::statement('UPDATE managers m SET m.name = (
            SELECT mt.name FROM manager_translations mt 
            WHERE mt.manager_id = m.id AND mt.locale = "en" 
            LIMIT 1
        )');
        
        // Drop name column from translations table
        Schema::table('manager_translations', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse: add name back to translations
        Schema::table('manager_translations', function (Blueprint $table) {
            $table->string('name')->after('manager_id');
        });
        
        // Copy back
        DB::statement('INSERT INTO manager_translations (manager_id, locale, name) 
            SELECT id, "en", name FROM managers WHERE name IS NOT NULL
            ON DUPLICATE KEY UPDATE name = VALUES(name)');
        
        // Drop from main table
        Schema::table('managers', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};