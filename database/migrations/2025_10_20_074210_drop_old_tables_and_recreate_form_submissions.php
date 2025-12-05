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
        // Drop tables in order (respecting foreign keys)
        Schema::dropIfExists('field_comment_attachments');
        Schema::dropIfExists('field_comments');
        Schema::dropIfExists('form_field_responses');
        Schema::dropIfExists('form_submissions');
        
        // Create new form_submissions table
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->onDelete('cascade');
            $table->foreignId('form_id')->constrained()->onDelete('cascade');
            $table->json('submission_data'); // Complete form snapshot as JSON
            $table->decimal('total_score', 5, 2)->default(0);
            $table->decimal('total_deductions', 5, 2)->default(0);
            $table->integer('na_field_count')->default(0);
            $table->string('submitted_by')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            
            $table->index(['visit_id', 'form_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        
        // Note: We cannot recreate the old tables as we don't have their exact structure
        // This migration is designed to be irreversible for the old structure
    }
};