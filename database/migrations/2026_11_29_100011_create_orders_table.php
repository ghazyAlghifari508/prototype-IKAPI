<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('awaiting_payment');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount_total')->default(0);
            $table->unsignedInteger('service_fee')->default(0);
            $table->unsignedInteger('total');
            $table->char('currency', 3)->default('IDR');
            $table->dateTime('payment_expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['buyer_user_id', 'status', 'created_at'], 'orders_buyer_status_created_index');
            $table->index(['status', 'payment_expires_at'], 'orders_status_expires_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
