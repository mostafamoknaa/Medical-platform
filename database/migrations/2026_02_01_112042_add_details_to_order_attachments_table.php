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
        Schema::table('order_attachments', function (Blueprint $table) {
            $table->string('attachment_name')->nullable()->after('file_type'); // e.g., "Lab Result"
            $table->string('attachment_type')->nullable()->after('attachment_name'); // e.g., 'prescription', 'medical_report', 'patient_upload'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_attachments', function (Blueprint $table) {
            $table->dropColumn(['attachment_name', 'attachment_type']);
        });
    }
};
