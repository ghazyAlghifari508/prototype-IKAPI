<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publisher_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_profile_id')->constrained()->restrictOnDelete();
            $table->string('bank_name', 100);
            $table->string('account_number', 255);
            $table->string('account_holder', 255);
            $table->boolean('is_primary')->default(false);
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publisher_bank_accounts');
    }
};
