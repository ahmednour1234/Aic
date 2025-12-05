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
        // Fix position_translations table foreign key column name
        Schema::table('position_translations', function (Blueprint $table) {
            // Drop the old foreign key constraint using the actual constraint name
            $table->dropForeign('job_translations_job_id_foreign');
            
            // Rename the column from job_id to position_id
            $table->renameColumn('job_id', 'position_id');
        });
        
        // Re-add the foreign key constraint with the correct column name
        Schema::table('position_translations', function (Blueprint $table) {
            $table->foreign('position_id')->references('id')->on('positions')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse: rename position_id back to job_id
        Schema::table('position_translations', function (Blueprint $table) {
            // Drop the foreign key constraint
            $table->dropForeign(['position_id']);
            
            // Rename the column back
            $table->renameColumn('position_id', 'job_id');
        });
        
        // Re-add the old foreign key constraint
        Schema::table('position_translations', function (Blueprint $table) {
            $table->foreign('job_id')->references('id')->on('positions')->onDelete('cascade');
        });
    }
};
