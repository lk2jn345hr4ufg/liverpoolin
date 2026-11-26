<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            // Ключ источника: «af:123» (API-Football) или «fd:456» (football-data).
            $table->string('external_key', 40)->unique();
            $table->string('name');
            $table->string('name_ru')->nullable();        // русское имя, задаётся в админке
            $table->unsignedTinyInteger('number')->nullable();
            $table->string('position')->nullable();       // как пришло из API
            $table->enum('position_group', ['gk', 'def', 'mid', 'fwd', 'coach'])->index();
            $table->unsignedTinyInteger('age')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality')->nullable();
            $table->string('photo_url', 500)->nullable();
            // Игроки, ушедшие из состава, не удаляются (чтобы не терять name_ru),
            // а помечаются неактивными.
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};
