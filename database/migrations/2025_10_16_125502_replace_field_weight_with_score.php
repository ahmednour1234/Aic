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
        Schema::table('form_fields', function (Blueprint $table) {
            // Remove old weight-based columns
            $table->dropColumn(['weight', 'is_weight_manual']);
            
            // Add score column
            $table->decimal('score', 8, 2)->default(1)->after('deduction');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_fields', function (Blueprint $table) {
            // Remove score column
            $table->dropColumn('score');
            
            // Restore old weight-based columns
            $table->decimal('weight', 5, 2)->default(0)->after('deduction');
            $table->boolean('is_weight_manual')->default(false)->after('weight');
        });
    }
};
