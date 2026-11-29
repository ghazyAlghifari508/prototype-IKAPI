<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->string('cover_path', 255)->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('author_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at'], 'news_status_published_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_articles');
    }
};
