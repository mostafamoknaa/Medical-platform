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
        Schema::table('family_members', function (Blueprint $table) {
            $table->string('id_number')->nullable()->after('gender');
            $table->date('id_expiry_date')->nullable()->after('id_number');
            $table->string('insurance_company')->nullable()->after('id_expiry_date');
            $table->string('insurance_policy_number')->nullable()->after('insurance_company');
            $table->date('insurance_expiry_date')->nullable()->after('insurance_policy_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('family_members', function (Blueprint $table) {
            $table->dropColumn([
                'id_number',
                'id_expiry_date',
                'insurance_company',
                'insurance_policy_number',
                'insurance_expiry_date'
            ]);
        });
    }
};
