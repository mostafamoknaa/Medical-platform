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
            $table->index('name');
            $table->index('phone');
            $table->index('role');
        });

        Schema::table('providers', function (Blueprint $table) {
            $table->index('provider_type');
            $table->index('verification_status');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index('status');
            $table->index('scheduled_at');
        });

        Schema::table('payout_requests', function (Blueprint $table) {
            $table->index('status');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->index('name_ar');
            $table->index('name_en');
        });

        Schema::table('specialties', function (Blueprint $table) {
            $table->index('name_ar');
            $table->index('name_en');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['phone']);
            $table->dropIndex(['role']);
        });

        Schema::table('providers', function (Blueprint $table) {
            $table->dropIndex(['provider_type']);
            $table->dropIndex(['verification_status']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['scheduled_at']);
        });

        Schema::table('payout_requests', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->dropIndex(['name_ar']);
            $table->dropIndex(['name_en']);
        });

        Schema::table('specialties', function (Blueprint $table) {
            $table->dropIndex(['name_ar']);
            $table->dropIndex(['name_en']);
        });
    }
};
