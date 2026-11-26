<?php

namespace App\Console\Commands;

use App\Services\PlayerSync;
use Illuminate\Console\Command;

class SyncPlayers extends Command
{
    protected $signature = 'players:sync';
    protected $description = 'Синхронизировать состав «Ливерпуля» (API-Football + football-data.org)';

    public function handle(PlayerSync $sync): int
    {
        $r = $sync->sync();

        $this->line("API-Football:     {$r['api_football']}");
        $this->line("football-data:    {$r['football_data']}");
        $this->line("Дополнено данными: {$r['matched']}");
        $this->info("Активных записей: {$r['total']}");

        return $r['total'] > 0 ? self::SUCCESS : self::FAILURE;
    }
}
