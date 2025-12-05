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
        // Add indexes to branches table
        Schema::table('branches', function (Blueprint $table) {
            $table->index('client_id');
            $table->index('status');
            $table->index('created_by');
        });

        // Add indexes to managers table
        Schema::table('managers', function (Blueprint $table) {
            $table->index('client_id');
            $table->index('job_id');
            $table->index('status');
            $table->index('created_by');
        });

        // Add indexes to emails table
        Schema::table('emails', function (Blueprint $table) {
            $table->index('client_id');
            $table->index('branch_id');
            $table->index('job_id');
            $table->index('status');
            $table->index('created_by');
        });

        // Add indexes to clients table
        Schema::table('clients', function (Blueprint $table) {
            $table->index('category_id');
            $table->index('status');
            $table->index('created_by');
        });

        // Add indexes to categories table
        Schema::table('categories', function (Blueprint $table) {
            $table->index('created_by');
        });

        // Add indexes to jobs table
        Schema::table('jobs', function (Blueprint $table) {
            $table->index('status');
            $table->index('created_by');
        });

        // Add indexes to admins table
        Schema::table('admins', function (Blueprint $table) {
            $table->index('created_by');
        });

        // Add indexes to translation tables
        Schema::table('category_translations', function (Blueprint $table) {
            $table->index(['category_id', 'locale']);
        });

        Schema::table('branch_translations', function (Blueprint $table) {
            $table->index(['branch_id', 'locale']);
        });

        Schema::table('job_translations', function (Blueprint $table) {
            $table->index(['job_id', 'locale']);
        });

        Schema::table('manager_translations', function (Blueprint $table) {
            $table->index(['manager_id', 'locale']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes from branches table
        Schema::table('branches', function (Blueprint $table) {
            $table->dropIndex(['client_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['created_by']);
        });

        // Drop indexes from managers table
        Schema::table('managers', function (Blueprint $table) {
            $table->dropIndex(['client_id']);
            $table->dropIndex(['job_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['created_by']);
        });

        // Drop indexes from emails table
        Schema::table('emails', function (Blueprint $table) {
            $table->dropIndex(['client_id']);
            $table->dropIndex(['branch_id']);
            $table->dropIndex(['job_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['created_by']);
        });

        // Drop indexes from clients table
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['created_by']);
        });

        // Drop indexes from categories table
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['created_by']);
        });

        // Drop indexes from jobs table
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['created_by']);
        });

        // Drop indexes from admins table
        Schema::table('admins', function (Blueprint $table) {
            $table->dropIndex(['created_by']);
        });

        // Drop indexes from translation tables
        Schema::table('category_translations', function (Blueprint $table) {
            $table->dropIndex(['category_id', 'locale']);
        });

        Schema::table('branch_translations', function (Blueprint $table) {
            $table->dropIndex(['branch_id', 'locale']);
        });

        Schema::table('job_translations', function (Blueprint $table) {
            $table->dropIndex(['job_id', 'locale']);
        });

        Schema::table('manager_translations', function (Blueprint $table) {
            $table->dropIndex(['manager_id', 'locale']);
        });
    }
};