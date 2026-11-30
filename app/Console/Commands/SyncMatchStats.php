<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Services\MatchStats;
use Illuminate\Console\Command;

class SyncMatchStats extends Command
{
    protected $signature = 'matches:stats
                            {--limit=5 : Сколько матчей обработать за запуск}
                            {--force= : ID матча (fixtures.id) — перезагрузить статистику принудительно}';

    protected $description = 'Загрузить статистику сыгранных матчей «Ливерпуля»';

    public function handle(MatchStats $stats): int
    {
        if ($id = $this->option('force')) {
            $f = Fixture::find($id);

            if (! $f) {
                $this->error("Матч #{$id} не найден.");

                return self::FAILURE;
            }

            $source = $stats->syncOne($f);
            $this->info("#{$f->id} {$f->home_team} — {$f->away_team}: " . ($source ?: 'данных нет'));

            return self::SUCCESS;
        }

        $r = $stats->syncPending((int) $this->option('limit'));

        $this->line("Обработано матчей: {$r['total']}");
        $this->line("  из API-Football:  {$r['api-football']}");
        $this->line("  из football-data: {$r['football-data']}");
        $this->line("  без данных:       {$r['none']}");

        foreach ($r['errors'] as $e) {
            $this->warn($e);
        }

        return self::SUCCESS;
    }
}
