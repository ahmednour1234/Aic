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
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');

            $table->string('email')->unique();
            $table->string('username')->unique();
            $table->string('password');

            $table->ipAddress()->nullable();
            $table->string('remember_token')->nullable();

            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');

            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_logged_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
