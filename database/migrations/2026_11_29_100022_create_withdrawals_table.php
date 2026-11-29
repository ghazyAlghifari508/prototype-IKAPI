<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_profile_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('requested');
            $table->string('bank_name', 100);
            $table->string('bank_account_number', 255);
            $table->string('bank_account_holder', 255);
            $table->dateTime('requested_at');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('proof_path', 255)->nullable();
            $table->timestamps();
            $table->index(['publisher_profile_id', 'status'], 'withdrawals_publisher_status_index');
            $table->index(['status', 'requested_at'], 'withdrawals_status_requested_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
