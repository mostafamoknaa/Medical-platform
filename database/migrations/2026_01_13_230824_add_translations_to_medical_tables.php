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
        Schema::table('departments', function (Blueprint $table) {
            $table->string('name_ar')->after('id');
            $table->string('name_en')->after('name_ar');
        });

        Schema::table('specialties', function (Blueprint $table) {
            $table->string('name_ar')->after('department_id');
            $table->string('name_en')->after('name_ar');
        });

        // Copy data if exists (optional but good for dev)
        // For fresh setup, we just migrate.
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn(['name_ar', 'name_en']);
        });

        Schema::table('specialties', function (Blueprint $table) {
            $table->dropColumn(['name_ar', 'name_en']);
        });
    }
};
