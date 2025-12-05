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
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->json('form_data')->nullable()->after('form_id');
            $table->json('answers')->nullable()->after('form_data');
            $table->json('na_fields')->nullable()->after('answers');
            $table->json('section_additional_deductions')->nullable()->after('na_fields');
            $table->json('comments')->nullable()->after('section_additional_deductions');
            $table->decimal('total_score', 5, 2)->default(0)->after('comments');
            $table->decimal('total_deductions', 5, 2)->default(0)->after('total_score');
            $table->integer('na_field_count')->default(0)->after('total_deductions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropColumn([
                'form_data',
                'answers',
                'na_fields',
                'section_additional_deductions',
                'comments',
                'total_score',
                'total_deductions',
                'na_field_count'
            ]);
        });
    }
};