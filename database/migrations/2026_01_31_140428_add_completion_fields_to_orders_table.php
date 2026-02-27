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
        Schema::table('orders', function (Blueprint $table) {
            $table->text('medical_notes')->nullable()->after('requested_supplies');
            $table->json('prescriptions')->nullable()->after('medical_notes');
            $table->string('digital_signature')->nullable()->after('prescriptions');
            $table->timestamp('completed_at')->nullable()->after('digital_signature');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['medical_notes', 'prescriptions', 'digital_signature', 'completed_at']);
        });
    }
};
