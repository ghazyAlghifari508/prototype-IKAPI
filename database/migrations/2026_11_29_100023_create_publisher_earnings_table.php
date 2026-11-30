<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publisher_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('gross_amount');
            $table->unsignedInteger('platform_fee_amount')->default(0);
            $table->unsignedInteger('net_amount');
            $table->string('status', 20)->default('pending');
            $table->dateTime('available_at')->nullable();
            $table->foreignId('withdrawal_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['publisher_profile_id', 'status'], 'publisher_earnings_publisher_status_index');
            $table->index(['publisher_profile_id', 'available_at'], 'publisher_earnings_publisher_available_index');
        });
        DB::statement('ALTER TABLE `publisher_earnings` ADD CONSTRAINT `chk_publisher_earnings_net_formula` CHECK (`net_amount` = `gross_amount` - `platform_fee_amount`)');
    }

    public function down(): void
    {
        Schema::dropIfExists('publisher_earnings');
    }
};
