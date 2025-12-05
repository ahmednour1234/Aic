<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admins: change unique(email) and unique(username) to composite with deleted_at
        Schema::table('admins', function (Blueprint $table) {
            // Guard drops in case they already exist with custom names
            try { $table->dropUnique(['email']); } catch (Throwable $e) {}
            try { $table->dropUnique(['username']); } catch (Throwable $e) {}

            $table->unique(['email', 'deleted_at'], 'admins_email_deleted_at_unique');
            $table->unique(['username', 'deleted_at'], 'admins_username_deleted_at_unique');
        });

        // Managers: change unique(email) and unique(username) to composite with deleted_at
        Schema::table('managers', function (Blueprint $table) {
            try { $table->dropUnique(['email']); } catch (Throwable $e) {}
            try { $table->dropUnique(['username']); } catch (Throwable $e) {}

            $table->unique(['email', 'deleted_at'], 'managers_email_deleted_at_unique');
            $table->unique(['username', 'deleted_at'], 'managers_username_deleted_at_unique');
        });

        // Clients: change unique(name) to composite with deleted_at (if unique present)
        Schema::table('clients', function (Blueprint $table) {
            try { $table->dropUnique(['name']); } catch (Throwable $e) {}
            $table->unique(['name', 'deleted_at'], 'clients_name_deleted_at_unique');
        });
    }

    public function down(): void
    {
        // Revert Admins
        Schema::table('admins', function (Blueprint $table) {
            try { $table->dropUnique('admins_email_deleted_at_unique'); } catch (Throwable $e) {}
            try { $table->dropUnique('admins_username_deleted_at_unique'); } catch (Throwable $e) {}

            $table->unique('email');
            $table->unique('username');
        });

        // Revert Managers
        Schema::table('managers', function (Blueprint $table) {
            try { $table->dropUnique('managers_email_deleted_at_unique'); } catch (Throwable $e) {}
            try { $table->dropUnique('managers_username_deleted_at_unique'); } catch (Throwable $e) {}

            $table->unique('email');
            $table->unique('username');
        });

        // Revert Clients
        Schema::table('clients', function (Blueprint $table) {
            try { $table->dropUnique('clients_name_deleted_at_unique'); } catch (Throwable $e) {}
            $table->unique('name');
        });
    }
};

















