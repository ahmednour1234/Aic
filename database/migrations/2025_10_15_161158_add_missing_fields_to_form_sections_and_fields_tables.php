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
        // Add deduction and parent_section_id to form_sections table
        Schema::table('form_sections', function (Blueprint $table) {
            $table->decimal('deduction', 5, 2)->default(0)->after('weight');
            $table->unsignedBigInteger('parent_section_id')->nullable()->after('form_id');
            $table->boolean('is_subsection')->default(false)->after('parent_section_id');
            
            $table->foreign('parent_section_id')
                  ->references('id')
                  ->on('form_sections')
                  ->onDelete('cascade');
        });

        // Add min, max, step, value to form_fields table for range inputs
        Schema::table('form_fields', function (Blueprint $table) {
            $table->decimal('min', 10, 2)->nullable()->after('options');
            $table->decimal('max', 10, 2)->nullable()->after('min');
            $table->decimal('step', 10, 2)->nullable()->after('max');
            $table->decimal('value', 10, 2)->nullable()->after('step');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_sections', function (Blueprint $table) {
            $table->dropForeign(['parent_section_id']);
            $table->dropColumn(['deduction', 'parent_section_id', 'is_subsection']);
        });

        Schema::table('form_fields', function (Blueprint $table) {
            $table->dropColumn(['min', 'max', 'step', 'value']);
        });
    }
};
