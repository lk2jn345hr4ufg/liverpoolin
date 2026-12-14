<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Player;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Статистика игроков за текущий сезон — считается из уже загруженной
 * статистики матчей (составы и события на странице матча). Никаких лишних запросов к API.
 *
 * Игрок в составе матча сопоставляется с игроком из /players по номеру,
 * а если номера нет — по совпадающей части имени.
 */
class PlayerSeasonStats
{
    /** Начало сезона: 1 июля. */
    public static function seasonStart(): Carbon
    {
        $now = now();
        $year = $now->month >= 7 ? $now->year : $now->year - 1;

        return Carbon::create($year, 7, 1)->startOfDay();
    }

    /** «2026/27» */
    public static function seasonLabel(): string
    {
        $y = self::seasonStart()->year;

        return $y . '/' . substr((string) ($y + 1), 2);
    }

    /**
     * @param  Collection<int, Player>  $players
     * @return array<int, array{apps:int, starts:int, goals:int, assists:int, yellow:int, red:int, clean:int}>  [player_id => ...]
     */
    public function forPlayers(Collection $players): array
    {
        $fixtures = Fixture::query()
            ->where('kickoff_at', '>=', self::seasonStart())
            ->whereNotNull('home_score')
            ->whereNotNull('stats')
            ->get();

        if ($fixtures->isEmpty() || $players->isEmpty()) {
            return [];
        }

        // Кэш сбрасывается сам, когда подгружается статистика нового матча.
        $version = md5($fixtures->max('stats_synced_at') . '|' . $fixtures->count() . '|' . $players->max('updated_at'));

        return Cache::remember("player-season-stats:$version", now()->addHours(6), function () use ($fixtures, $players) {
            return $this->compute($fixtures, $players);
        });
    }

    private function compute(Collection $fixtures, Collection $players): array
    {
        $out = [];
        $empty = ['apps' => 0, 'starts' => 0, 'goals' => 0, 'assists' => 0, 'yellow' => 0, 'red' => 0, 'clean' => 0];

        $byNumber = $players->filter(fn ($p) => $p->number)->keyBy('number');

        foreach ($fixtures as $f) {
            $s = $f->stats;
            $side = $f->isHome() ? 'home' : 'away';
            $lineup = $s['lineups'][$side] ?? null;

            if (! $lineup || (empty($lineup['start']) && empty($lineup['subs']))) {
                continue;
            }

            $conceded = $side === 'home' ? (int) $f->away_score : (int) $f->home_score;
            $events = collect($s['events'] ?? [])->where('side', $side);

            // Имена игроков, вышедших на замену (в событии замены участвуют оба).
            $subNames = $events->where('type', 'subst')
                ->flatMap(fn ($e) => [$e['player'] ?? null, $e['assist'] ?? null])
                ->filter()
                ->map(fn ($n) => $this->norm($n))
                ->all();

            // Имя в событии → игрок сайта (через состав этого же матча).
            $resolve = [];

            foreach (['start' => true, 'subs' => false] as $part => $isStarter) {
                foreach ($lineup[$part] ?? [] as $row) {
                    $player = $this->match($row, $byNumber, $players);

                    if (! $player) {
                        continue;
                    }

                    if (filled($row['name'] ?? null)) {
                        $resolve[$this->norm($row['name'])] = $player->id;
                    }

                    $played = $isStarter || in_array($this->norm((string) ($row['name'] ?? '')), $subNames, true);

                    if (! $played) {
                        continue;
                    }

                    $out[$player->id] ??= $empty;
                    $out[$player->id]['apps']++;

                    if ($isStarter) {
                        $out[$player->id]['starts']++;

                        if ($player->position_group === 'gk' && $conceded === 0) {
                            $out[$player->id]['clean']++;
                        }
                    }
                }
            }

            foreach ($events as $e) {
                $type = $e['type'] ?? '';
                $detail = (string) ($e['detail'] ?? '');

                $pid = $this->resolveName($e['player'] ?? null, $resolve, $players);
                $aid = $this->resolveName($e['assist'] ?? null, $resolve, $players);

                if ($type === 'Goal' && ! in_array($detail, ['Own Goal', 'Missed Penalty'], true)) {
                    if ($pid) {
                        $out[$pid] ??= $empty;
                        $out[$pid]['goals']++;
                    }
                    if ($aid && $aid !== $pid) {
                        $out[$aid] ??= $empty;
                        $out[$aid]['assists']++;
                    }
                } elseif ($type === 'Card' && $pid) {
                    $out[$pid] ??= $empty;
                    if (str_contains($detail, 'Red') || str_contains($detail, 'Second Yellow')) {
                        $out[$pid]['red']++;
                    } else {
                        $out[$pid]['yellow']++;
                    }
                }
            }
        }

        return $out;
    }

    /** Строка состава → игрок сайта: по номеру (если имя не противоречит), иначе по имени. */
    private function match(array $row, Collection $byNumber, Collection $players): ?Player
    {
        $num = (int) ($row['number'] ?? 0);
        $name = (string) ($row['name'] ?? '');

        if ($num && ($p = $byNumber->get($num))) {
            if ($name === '' || $this->sameName($name, $p)) {
                return $p;
            }
        }

        return $name !== '' ? $this->byName($name, $players) : null;
    }

    private function resolveName(?string $name, array $resolve, Collection $players): ?int
    {
        if (blank($name)) {
            return null;
        }

        return $resolve[$this->norm($name)] ?? $this->byName($name, $players)?->id;
    }

    private function byName(string $name, Collection $players): ?Player
    {
        $found = $players->filter(fn ($p) => $this->sameName($name, $p));

        return $found->count() === 1 ? $found->first() : null;
    }

    private function sameName(string $name, Player $p): bool
    {
        $t = $this->tokens($name);

        return $t && array_intersect($t, $this->tokens($p->name)) !== [];
    }

    private function tokens(string $name): array
    {
        $parts = preg_split('/[\s.\-]+/', Str::lower(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter($parts, fn ($t) => strlen($t) >= 4
            && ! in_array($t, ['van', 'von', 'der', 'den', 'dos', 'junior'], true)));
    }

    private function norm(string $name): string
    {
        return Str::lower(trim(Str::ascii($name)));
    }
}
