<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replies inside a discussion topic. `parent_id` supports the reply-to-comment page; `status` carries the
 * same moderation states as topics (published|hidden|removed).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('community_topics')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('community_replies')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 50)->nullable()->unique();
            $table->text('body');
            $table->string('author_name', 150)->nullable();
            $table->string('status', 20)->default('published');
            $table->timestamps();

            $table->index(['topic_id', 'created_at'], 'community_replies_topic_created_index');
            $table->index(['status', 'created_at'], 'community_replies_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_replies');
    }
};
