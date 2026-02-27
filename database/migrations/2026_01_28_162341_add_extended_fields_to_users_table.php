<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Most fields already exist in users table
            // Only add identity_number (id_number exists but we'll use identity_number for consistency)
            if (!Schema::hasColumn('users', 'identity_number')) {
                $table->string('identity_number')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('users', 'identity_expiry_date')) {
                $table->date('identity_expiry_date')->nullable()->after('identity_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'identity_number')) {
                $table->dropColumn('identity_number');
            }
            if (Schema::hasColumn('users', 'identity_expiry_date')) {
                $table->dropColumn('identity_expiry_date');
            }
        });
    }
};
