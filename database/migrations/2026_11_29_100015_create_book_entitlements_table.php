<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->dateTime('granted_at');
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'book_id']);
            $table->index(['book_id', 'status'], 'book_entitlements_book_status_index');
            $table->index('order_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_entitlements');
    }
};
