<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Community Literasi directory (ADM-5 / P07 persistence).
 *
 * The public community pages were fixture/localStorage driven until this table landed; the database is
 * now the single source of truth for the administrator directory and for discussion moderation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->string('focus', 50)->nullable();
            $table->string('focus_label', 100)->nullable();
            $table->string('location', 150)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->text('summary')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['status', 'name'], 'communities_status_name_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communities');
    }
};
