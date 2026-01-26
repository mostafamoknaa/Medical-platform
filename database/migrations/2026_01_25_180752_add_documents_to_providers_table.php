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
        Schema::table('providers', function (Blueprint $table) {
            $table->string('id_document')->nullable()->after('license_number');
            $table->string('license_document')->nullable()->after('id_document');
            $table->string('insurance_document')->nullable()->after('license_document');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->dropColumn(['id_document', 'license_document', 'insurance_document']);
        });
    }
};
