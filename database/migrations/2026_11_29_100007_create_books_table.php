<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_profile_id')->constrained()->restrictOnDelete();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('author_name', 255);
            $table->text('description')->nullable();
            $table->unsignedInteger('price');
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->string('isbn', 20)->nullable();
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->string('cover_path', 255)->nullable();
            $table->string('preview_path', 255)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('status', 20)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['publisher_profile_id', 'status'], 'books_publisher_status_index');
            $table->index(['status', 'published_at'], 'books_status_published_index');
            $table->fullText(['title', 'author_name'], 'books_title_author_fulltext');
        });
        DB::statement("ALTER TABLE `books` ADD CONSTRAINT `chk_books_discount_range` CHECK (`discount_percent` BETWEEN 0 AND 100)");
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
