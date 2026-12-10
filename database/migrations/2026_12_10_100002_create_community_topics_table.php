<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Discussion topics inside one community. `status` is the moderation state
 * (published|hidden|removed) used by ADM-6; `reference` keeps a stable public id
 * for imported/seeded rows and future deep links.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 50)->nullable()->unique();
            $table->string('title', 255);
            $table->text('body');
            $table->string('author_name', 150)->nullable();
            $table->string('status', 20)->default('published');
            $table->timestamps();

            $table->index(['community_id', 'created_at'], 'community_topics_community_created_index');
            $table->index(['status', 'created_at'], 'community_topics_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_topics');
    }
};
