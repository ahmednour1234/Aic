<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Rename jobs table to positions
        Schema::rename('jobs', 'positions');
        
        // Rename job_translations to position_translations
        Schema::rename('job_translations', 'position_translations');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse: rename positions back to jobs
        Schema::rename('positions', 'jobs');
        
        // Reverse: rename position_translations back to job_translations
        Schema::rename('position_translations', 'job_translations');
    }
};
