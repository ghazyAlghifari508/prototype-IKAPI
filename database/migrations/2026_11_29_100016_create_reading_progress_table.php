<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->string('position', 100)->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->dateTime('last_read_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'book_id']);
            $table->index(['user_id', 'last_read_at'], 'reading_progress_user_last_read_index');
        });
        DB::statement('ALTER TABLE `reading_progress` ADD CONSTRAINT `chk_reading_progress_percent_range` CHECK (`progress_percent` BETWEEN 0 AND 100)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_progress');
    }
};
