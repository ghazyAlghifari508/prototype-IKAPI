<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Administrative regions of Jawa Barat (Kemendagri codes) for the cascading address selector.
| One adjacency table: level `regency` (Kabupaten/Kota) -> `district` (Kecamatan) -> `village`
| (Desa/Kelurahan), linked by parent_code. Filled by Database\Seeders\RegionSeeder.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 15)->unique();
            $table->string('parent_code', 15)->nullable();
            $table->string('level', 10);
            $table->string('name', 150);
            $table->timestamps();
            $table->index(['level', 'parent_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};
