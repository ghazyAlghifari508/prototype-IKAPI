<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->string('position', 100);
            $table->string('label', 100)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['user_id', 'book_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
