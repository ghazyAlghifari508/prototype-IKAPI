<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_profiles', function (Blueprint $table) {
            // Key of a built-in avatar (see App\Support\AvatarPresets). Mutually exclusive with avatar_path.
            $table->string('avatar_preset', 40)->nullable()->after('avatar_path');
        });
    }

    public function down(): void
    {
        Schema::table('buyer_profiles', function (Blueprint $table) {
            $table->dropColumn('avatar_preset');
        });
    }
};
