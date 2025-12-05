<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_sections', function (Blueprint $table) {
            $table->boolean('display_as_individual')->default(false)->after('weight_manually_set');
        });
    }

    public function down(): void
    {
        Schema::table('form_sections', function (Blueprint $table) {
            $table->dropColumn('display_as_individual');
        });
    }
};