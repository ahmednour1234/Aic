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
        Schema::dropIfExists('branch_email');
        Schema::dropIfExists('emails');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate if needed (copy from original migration)
    }
};