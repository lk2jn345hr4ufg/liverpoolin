<?php

namespace App\Services;

use App\Models\Fixture;
use Illuminate\Support\Facades\Log;

/**
 * Статистика сыгранных матчей «Ливерпуля».
 *
 * Источники:
 *  1) API-Football /fixtures?id=X — один запрос даёт события (голы, карточки,
 *     замены), стартовые составы и командную статистику (владение, удары…).
 *     ID матча в API-Football находим по дате через /fixtures?team=40&season=Y
 *     (один запрос на сезон за запуск) и сохраняем в fixtures.af_fixture_id.
 *  2) football-data.org /matches/{id} — запасной вариант: на бесплатном тарифе
 *     только счёт первого тайма, судья, стадион.
 *
 * Матч обрабатывается один раз (stats_synced_at), даже если данных нет,
 * чтобы не тратить суточный лимит API-Football (100 запросов) на повторы.
 */
class MatchStats
{
    /** Кэш списков матчей API-Football по сезонам в пределах запуска. */
    private array $afSeasonCache = [];

    private array $errors = [];

    /** Обработать сыгранные матчи без статистики. */
    public function syncPending(int $limit = 5): array
    {
        $pending = Fixture::query()
            ->whereNotNull('home_score')
            ->whereNull('stats_synced_at')
            ->where('kickoff_at', '<', now()->subHours(3)) // даём API время обновить данные после матча
            ->orderByDesc('kickoff_at')
            ->limit($limit)
            ->get();

        $done = ['total' => $pending->count(), 'api-football' => 0, 'football-data' => 0, 'none' => 0];

        foreach ($pending as $f) {
            $source = $this->syncOne($f);
            $done[$source ?? 'none']++;
        }

        $done['errors'] = array_values(array_unique($this->errors));

        return $done;
    }

    /** Загрузить статистику одного матча. Возвращает источник или null. */
    public function syncOne(Fixture $f): ?string
    {
        $data = null;
        $source = null;

        if (ApiFootballClient::isConfigured()) {
            try {
                $af = new ApiFootballClient();
                $afId = $f->af_fixture_id ?: $this->findAfId($af, $f);

                if ($afId) {
                    $r = data_get($af->get('fixtures', ['id' => $afId]), 'response.0');

                    if ($r) {
                        $data = $this->fromApiFootball($r);
                        $source = 'api-football';
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = 'API-Football: ' . $e->getMessage();
            }
        }

        if (! $data && $f->external_id) {
            try {
                $m = (new FootballDataClient())->get('matches/' . $f->external_id);
                $data = $this->fromFootballData($m);
                $source = 'football-data';
            } catch (\Throwable $e) {
                $this->errors[] = 'football-data: ' . $e->getMessage();
            }
        }

        $f->forceFill([
            'stats'           => $data,
            'stats_source'    => $source,
            'stats_synced_at' => now(),
        ])->save();

        return $source;
    }

    /** Ищет ID матча в API-Football по дате (у «Ливерпуля» не больше одного матча в день). */
    private function findAfId(ApiFootballClient $af, Fixture $f): ?int
    {
        if (! $f->kickoff_at) {
            return null;
        }

        $kick = $f->kickoff_at->copy()->utc();
        $season = $kick->month >= 7 ? $kick->year : $kick->year - 1;

        $list = $this->afSeasonCache[$season]
            ??= data_get($af->get('fixtures', ['team' => ApiFootballClient::teamId(), 'season' => $season]), 'response', []);

        foreach ($list as $item) {
            if (substr((string) data_get($item, 'fixture.date'), 0, 10) === $kick->toDateString()) {
                $id = (int) data_get($item, 'fixture.id');
                $f->forceFill(['af_fixture_id' => $id])->save();

                return $id;
            }
        }

        return null;
    }

    /* ---------- Нормализация ---------- */

    private function fromApiFootball(array $r): array
    {
        $homeId = data_get($r, 'teams.home.id');
        $side = fn ($teamId) => $teamId === $homeId ? 'home' : 'away';

        $stats = ['home' => [], 'away' => []];
        foreach (data_get($r, 'statistics', []) as $block) {
            $s = $side(data_get($block, 'team.id'));
            foreach (data_get($block, 'statistics', []) as $row) {
                $stats[$s][$row['type']] = $row['value'];
            }
        }

        $lineups = [];
        foreach (data_get($r, 'lineups', []) as $l) {
            $mapPlayers = fn ($list) => collect($list)->map(fn ($p) => [
                'number' => data_get($p, 'player.number'),
                'name'   => data_get($p, 'player.name'),
                'pos'    => data_get($p, 'player.pos'),
            ])->all();

            $lineups[$side(data_get($l, 'team.id'))] = [
                'formation' => data_get($l, 'formation'),
                'coach'     => data_get($l, 'coach.name'),
                'start'     => $mapPlayers(data_get($l, 'startXI', [])),
                'subs'      => $mapPlayers(data_get($l, 'substitutes', [])),
            ];
        }

        $events = collect(data_get($r, 'events', []))->map(fn ($e) => [
            'min'    => data_get($e, 'time.elapsed'),
            'extra'  => data_get($e, 'time.extra'),
            'side'   => $side(data_get($e, 'team.id')),
            'player' => data_get($e, 'player.name'),
            'assist' => data_get($e, 'assist.name'),
            'type'   => data_get($e, 'type'),
            'detail' => data_get($e, 'detail'),
        ])->all();

        return [
            'referee'   => data_get($r, 'fixture.referee'),
            'venue'     => trim(data_get($r, 'fixture.venue.name') . ', ' . data_get($r, 'fixture.venue.city'), ', '),
            'round'     => data_get($r, 'league.round'),
            'teams'     => [
                'home' => ['name' => data_get($r, 'teams.home.name'), 'logo' => data_get($r, 'teams.home.logo')],
                'away' => ['name' => data_get($r, 'teams.away.name'), 'logo' => data_get($r, 'teams.away.logo')],
            ],
            'halftime'  => data_get($r, 'score.halftime'),
            'extratime' => data_get($r, 'score.extratime'),
            'penalty'   => data_get($r, 'score.penalty'),
            'events'    => $events,
            'stats'     => $stats,
            'lineups'   => $lineups,
        ];
    }

    private function fromFootballData(array $m): array
    {
        $referee = collect(data_get($m, 'referees', []))->firstWhere('type', 'REFEREE')
            ?? collect(data_get($m, 'referees', []))->first();

        return [
            'referee'    => data_get($referee, 'name'),
            'venue'      => data_get($m, 'venue'),
            'round'      => data_get($m, 'matchday') ? data_get($m, 'matchday') . '-й тур' : null,
            'attendance' => data_get($m, 'attendance'),
            'teams'      => [
                'home' => ['name' => data_get($m, 'homeTeam.shortName'), 'logo' => data_get($m, 'homeTeam.crest')],
                'away' => ['name' => data_get($m, 'awayTeam.shortName'), 'logo' => data_get($m, 'awayTeam.crest')],
            ],
            'halftime'   => [
                'home' => data_get($m, 'score.halfTime.home'),
                'away' => data_get($m, 'score.halfTime.away'),
            ],
            'events'     => [],
            'stats'      => ['home' => [], 'away' => []],
            'lineups'    => [],
        ];
    }
}
