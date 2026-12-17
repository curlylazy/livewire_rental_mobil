<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('order_id')->unique();
            $table->string('payment_channel')->default('midtrans'); // midtrans, cash, transfer_manual
            $table->string('payment_type')->nullable();
            $table->unsignedInteger('amount');
            $table->string('status')->default('pending'); // pending, paid, failed, expired, refunded
            $table->string('snap_token')->nullable();
            $table->json('raw_response')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_payments');
    }
};
