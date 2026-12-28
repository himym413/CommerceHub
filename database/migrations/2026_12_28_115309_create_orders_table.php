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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient_name');
            $table->string('email');
            $table->string('phone', length: 30);
            $table->string('address_line');
            $table->string('city', length: 100);
            $table->string('country', length: 100);
            $table->text('delivery_instructions')->nullable();
            $table->string('status', length: 32)->default('pending');
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('delivery_fee_cents');
            $table->unsignedBigInteger('total_cents');
            $table->uuid('idempotency_key')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
