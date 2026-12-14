<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->string('full_name')->nullable()->after('name');
            $table->string('birth_place', 120)->nullable()->after('date_of_birth');
            $table->string('birth_country', 80)->nullable()->after('birth_place');
            $table->unsignedSmallInteger('height_cm')->nullable()->after('birth_country');
            $table->unsignedSmallInteger('weight_kg')->nullable()->after('height_cm');
            $table->boolean('injured')->nullable()->after('weight_kg');
            $table->timestamp('profile_synced_at')->nullable()->after('injured');
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropColumn(['full_name', 'birth_place', 'birth_country', 'height_cm', 'weight_kg', 'injured', 'profile_synced_at']);
        });
    }
};
