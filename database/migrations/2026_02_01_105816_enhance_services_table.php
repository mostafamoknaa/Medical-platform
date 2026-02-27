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
        Schema::table('services', function (Blueprint $table) {
            $table->string('name_ar')->nullable()->after('id');
            $table->string('name_en')->nullable()->after('name_ar');
            $table->text('description_ar')->nullable()->after('name_en');
            $table->text('description_en')->nullable()->after('description_ar');
            $table->string('duration')->nullable()->after('description_en'); // e.g. "30-45 min"
            $table->json('notes')->nullable()->after('duration'); // List of important notes
            $table->json('includes')->nullable()->after('notes'); // List of what's included
            $table->string('icon')->nullable()->after('includes');

            // Temporary: move data if exists, then drop
            // For now just drop to keep it simple since we'll re-seed
            $table->dropColumn(['name', 'description']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->dropColumn(['name_ar', 'name_en', 'description_ar', 'description_en', 'duration', 'notes', 'includes', 'icon']);
        });
    }
};
