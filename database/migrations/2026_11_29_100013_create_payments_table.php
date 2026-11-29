<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('provider', 30)->default('midtrans');
            $table->string('merchant_reference', 64)->unique();
            $table->string('gateway_transaction_id', 100)->nullable();
            $table->string('method', 30);
            $table->unsignedInteger('amount');
            $table->char('currency', 3)->default('IDR');
            $table->string('status', 20)->default('pending');
            $table->string('gateway_status', 30)->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('last_verified_at')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status'], 'payments_order_status_index');
            $table->index('gateway_transaction_id');
            $table->index(['status', 'expires_at'], 'payments_status_expires_index');
        });
        DB::statement("ALTER TABLE `payments` ADD CONSTRAINT `chk_payments_amount_positive` CHECK (`amount` > 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
