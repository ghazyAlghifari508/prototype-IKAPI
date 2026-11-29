<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publisher_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('publisher_name', 255);
            $table->string('slug', 255)->unique();
            $table->string('pic_name', 255)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('ikapi_member_number', 50)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('status', 20)->default('pending');
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->index('status');
            $table->index('ikapi_member_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publisher_profiles');
    }
};
