<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_profiles', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('gender');
            $table->string('postal_code', 5)->nullable()->after('village_code');
        });

        Schema::table('regions', function (Blueprint $table) {
            // Postal code of a desa/kelurahan (only filled for villages the dataset could be matched to).
            $table->string('postal_code', 5)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('regions', function (Blueprint $table) {
            $table->dropColumn('postal_code');
        });

        Schema::table('buyer_profiles', function (Blueprint $table) {
            $table->dropColumn(['birth_date', 'postal_code']);
        });
    }
};
