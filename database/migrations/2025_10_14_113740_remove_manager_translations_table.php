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
        // Add notes column to managers table
        Schema::table('managers', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('status');
        });
        
        // Copy notes data from translations to main table (English locale)
        DB::statement('UPDATE managers m SET m.notes = (
            SELECT mt.notes FROM manager_translations mt 
            WHERE mt.manager_id = m.id AND mt.locale = "en" 
            LIMIT 1
        )');
        
        // Drop the entire manager_translations table
        Schema::dropIfExists('manager_translations');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate manager_translations table
        Schema::create('manager_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manager_id')->constrained('managers')->onDelete('cascade');
            $table->string('locale')->index();
            $table->text('notes')->nullable();
            $table->unique(['manager_id', 'locale']);
        });
        
        // Copy notes back to translations
        DB::statement('INSERT INTO manager_translations (manager_id, locale, notes) 
            SELECT id, "en", notes FROM managers WHERE notes IS NOT NULL');
        
        // Drop notes from main table
        Schema::table('managers', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};