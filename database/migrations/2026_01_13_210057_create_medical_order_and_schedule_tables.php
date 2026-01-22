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
        Schema::create('provider_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained()->onDelete('cascade');
            $table->enum('day', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']);
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('provider_id')->nullable()->constrained();
            $table->foreignId('service_id')->constrained();
            $table->foreignId('family_member_id')->nullable()->constrained();
            $table->string('status')->default('pending'); // pending, accepted, on_the_way, arrived, completed, cancelled
            $table->timestamp('scheduled_at')->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->text('notes')->nullable();
            $table->string('payment_method')->default('cash'); // cash, wallet, insurance, epayment
            $table->string('payment_status')->default('pending'); // pending, paid
            $table->timestamps();
        });

        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('provider_id')->constrained();
            $table->enum('type', ['text', 'voice', 'video']);
            $table->string('status')->default('pending');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->enum('type', ['deposit', 'withdrawal', 'payment', 'refund']);
            $table->string('reference_type')->nullable(); // Order, Consultation
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('status')->default('completed');
            $table->timestamps();
        });
        
        Schema::create('order_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->string('file_path');
            $table->string('file_type')->nullable(); // image, pdf, etc
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_attachments');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('consultations');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('provider_schedules');
    }
};
