<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publisher_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_profile_id')->constrained()->cascadeOnDelete();
            $table->string('decision', 20);
            $table->text('reason')->nullable();
            $table->foreignId('reviewed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publisher_verifications');
    }
};
