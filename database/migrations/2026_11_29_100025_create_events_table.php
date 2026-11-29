<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->text('description')->nullable();
            $table->longText('body')->nullable();
            $table->string('cover_path', 255)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('location', 255)->nullable();
            $table->unsignedInteger('fee')->default(0);
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_at'], 'events_status_starts_index');
        });
        DB::statement("ALTER TABLE `events` ADD CONSTRAINT `chk_events_schedule_order` CHECK (`ends_at` IS NULL OR `ends_at` >= `starts_at`)");
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
