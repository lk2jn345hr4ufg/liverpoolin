<?php

namespace App\Console\Commands;

use App\Services\PlayerSync;
use Illuminate\Console\Command;

class SyncPlayers extends Command
{
    protected $signature = 'players:sync {--profiles : принудительно обновить анкеты (рост, вес, место рождения)}';
    protected $description = 'Синхронизировать состав «Ливерпуля» (API-Football + football-data.org)';

    public function handle(PlayerSync $sync): int
    {
        $r = $sync->sync((bool) $this->option('profiles'));

        $this->line("API-Football:     {$r['api_football']}");
        $this->line("football-data:    {$r['football_data']}");
        $this->line("Дополнено данными: {$r['matched']}");
        $this->line("Анкеты:           " . ($r['profiles'] ?? '—'));
        $this->info("Активных записей: {$r['total']}");

        return $r['total'] > 0 ? self::SUCCESS : self::FAILURE;
    }
}
