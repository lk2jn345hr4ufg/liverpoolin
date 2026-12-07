<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->longText('translations')->nullable();
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->longText('translations')->nullable();
        });

        Schema::table('players', function (Blueprint $table) {
            $table->string('name_uk')->nullable()->after('name_ru');
            $table->string('name_kk')->nullable()->after('name_uk');
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $t) => $t->dropColumn('translations'));
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('translations'));
        Schema::table('players', fn (Blueprint $t) => $t->dropColumn(['name_uk', 'name_kk']));
    }
};
