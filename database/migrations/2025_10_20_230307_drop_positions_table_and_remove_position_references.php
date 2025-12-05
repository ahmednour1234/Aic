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
        // Remove position_id column from managers table
        Schema::table('managers', function (Blueprint $table) {
            $table->dropForeign('managers_job_id_foreign');
            $table->dropColumn('position_id');
        });

        // Drop position_translations table
        Schema::dropIfExists('position_translations');
        
        // Drop positions table
        Schema::dropIfExists('positions');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate positions table
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->foreignId('created_by')->nullable()->constrained('admins')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });

        // Recreate position_translations table
        Schema::create('position_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained()->onDelete('cascade');
            $table->string('locale', 5)->index();
            $table->string('name', 255);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['position_id', 'locale']);
            $table->unique(['name', 'locale']);
        });

        // Re-add position_id column to managers table
        Schema::table('managers', function (Blueprint $table) {
            $table->foreignId('position_id')->nullable()->constrained('positions')->onDelete('set null');
        });
    }
};