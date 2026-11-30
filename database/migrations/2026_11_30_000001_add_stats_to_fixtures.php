<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            // ID матча в API-Football (у football-data свой external_id).
            $table->unsignedBigInteger('af_fixture_id')->nullable()->after('external_id');
            // Нормализованная статистика матча (события, составы, цифры).
            $table->longText('stats')->nullable();
            $table->string('stats_source', 20)->nullable();
            $table->timestamp('stats_synced_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->dropColumn(['af_fixture_id', 'stats', 'stats_source', 'stats_synced_at']);
        });
    }
};
