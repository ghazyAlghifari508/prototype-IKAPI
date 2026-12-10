<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Registry of IKAPI member publishers. A publisher application is only accepted for a member number that
| exists (and is active) here, and the number powers the suggestion list on the publisher registration form.
| publisher_profiles.ikapi_member_number stays a plain string: the profile keeps what was submitted, the
| registry is the reference used to validate and suggest it.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ikapi_members', function (Blueprint $table) {
            $table->id();
            $table->string('member_number', 50)->unique();
            $table->string('publisher_name', 255);
            $table->string('city', 100)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index('publisher_name');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ikapi_members');
    }
};
