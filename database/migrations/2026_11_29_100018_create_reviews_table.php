<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('status', 20)->default('published');
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'book_id']);
            $table->index(['book_id', 'status', 'published_at'], 'reviews_book_status_published_index');
            $table->index(['status', 'created_at'], 'reviews_status_created_index');
        });
        DB::statement('ALTER TABLE `reviews` ADD CONSTRAINT `chk_reviews_rating_range` CHECK (`rating` BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
