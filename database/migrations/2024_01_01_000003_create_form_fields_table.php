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
        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_section_id')->constrained()->onDelete('cascade');
            $table->string('label');
            $table->string('type'); // text, textarea, select, radio, checkbox, email, tel, number, date
            $table->text('helper_text')->nullable();
            $table->boolean('is_required')->default(false);
            $table->decimal('deduction', 5, 2)->default(0); // Deduction percentage within section
            $table->json('options')->nullable(); // For select, radio, checkbox fields
            $table->integer('order')->default(0);
            $table->timestamps();
            
            $table->index(['form_section_id', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_fields');
    }
};
