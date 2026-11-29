<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->foreignId('publisher_profile_id')->constrained()->restrictOnDelete();
            $table->string('book_title', 255);
            $table->string('book_slug', 255);
            $table->unsignedInteger('unit_price');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('platform_fee_amount')->nullable();
            $table->unsignedInteger('publisher_earning_amount')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'book_id']);
            $table->index(['publisher_profile_id', 'order_id'], 'order_items_publisher_order_index');
            $table->index('book_id');
        });
        DB::statement("ALTER TABLE `order_items` ADD CONSTRAINT `chk_order_items_quantity_positive` CHECK (`quantity` >= 1)");
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
