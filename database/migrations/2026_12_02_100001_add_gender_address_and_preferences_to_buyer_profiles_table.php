<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Buyer onboarding + structured address.
|
| - gender / reading_preferences / onboarding_completed_at: collected by the onboarding wizard that
|   follows buyer registration.
| - regency/district/village codes + address_detail: Shopee-style cascading address (Kabupaten/Kota ->
|   Kecamatan -> Desa/Kelurahan -> detail). The pre-existing `address` text column is kept and holds the
|   composed, human readable address so every consumer that already reads it keeps working.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_profiles', function (Blueprint $table) {
            $table->string('gender', 10)->nullable()->after('user_id');
            $table->string('regency_code', 10)->nullable()->after('address');
            $table->string('district_code', 10)->nullable()->after('regency_code');
            $table->string('village_code', 15)->nullable()->after('district_code');
            $table->text('address_detail')->nullable()->after('village_code');
            $table->json('reading_preferences')->nullable()->after('address_detail');
            $table->timestamp('onboarding_completed_at')->nullable()->after('reading_preferences');
        });
    }

    public function down(): void
    {
        Schema::table('buyer_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'gender',
                'regency_code',
                'district_code',
                'village_code',
                'address_detail',
                'reading_preferences',
                'onboarding_completed_at',
            ]);
        });
    }
};
