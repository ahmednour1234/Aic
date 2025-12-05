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
        // Rename job_id to position_id in managers table
        Schema::table('managers', function (Blueprint $table) {
            $table->renameColumn('job_id', 'position_id');
        });

        // Rename job_id to position_id in emails table
        Schema::table('emails', function (Blueprint $table) {
            $table->renameColumn('job_id', 'position_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse: rename position_id back to job_id in managers table
        Schema::table('managers', function (Blueprint $table) {
            $table->renameColumn('position_id', 'job_id');
        });

        // Reverse: rename position_id back to job_id in emails table
        Schema::table('emails', function (Blueprint $table) {
            $table->renameColumn('position_id', 'job_id');
        });
    }
};
