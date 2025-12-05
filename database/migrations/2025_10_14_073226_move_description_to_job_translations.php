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
        // Add description column to job_translations table
        Schema::table('job_translations', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
        });
        
        // Drop description column from jobs table
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Add description column back to jobs table
        Schema::table('jobs', function (Blueprint $table) {
            $table->text('description')->nullable();
        });
        
        // Drop description column from job_translations table
        Schema::table('job_translations', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
