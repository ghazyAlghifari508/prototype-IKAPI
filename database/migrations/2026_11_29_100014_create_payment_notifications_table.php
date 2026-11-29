<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('provider', 30);
            $table->string('merchant_reference', 64);
            $table->string('gateway_status', 30);
            $table->unsignedInteger('gross_amount');
            $table->char('payload_hash', 64)->unique();
            $table->boolean('signature_verified')->default(false);
            $table->string('processing_result', 20)->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index('merchant_reference');
            $table->index(['processing_result', 'created_at'], 'payment_notifications_result_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_notifications');
    }
};
