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
        // is_na column is already included in the create_form_field_responses_table migration
        // This migration is no longer needed
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // is_na column is already included in the create_form_field_responses_table migration
        // This migration is no longer needed
    }
};
