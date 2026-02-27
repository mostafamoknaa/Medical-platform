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
        // Fix Orders table
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->dropForeign(['service_id']);
            $table->dropForeign(['family_member_id']);

            $table->foreign('provider_id')->references('id')->on('providers')->onDelete('cascade');
            $table->foreign('service_id')->references('id')->on('services')->onDelete('cascade');
            $table->foreign('family_member_id')->references('id')->on('family_members')->onDelete('cascade');
        });

        // Fix Consultations table
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->foreign('provider_id')->references('id')->on('providers')->onDelete('cascade');
        });

        // Fix Payout Requests table
        Schema::table('payout_requests', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->foreign('provider_id')->references('id')->on('providers')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->dropForeign(['service_id']);
            $table->dropForeign(['family_member_id']);

            $table->foreign('provider_id')->references('id')->on('providers');
            $table->foreign('service_id')->references('id')->on('services');
            $table->foreign('family_member_id')->references('id')->on('family_members');
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->foreign('provider_id')->references('id')->on('providers');
        });

        Schema::table('payout_requests', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->foreign('provider_id')->references('id')->on('providers');
        });
    }
};
