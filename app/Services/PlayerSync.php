<?php

namespace App\Services;

use App\Models\Player;
use Illuminate\Support\Str;

/**
 * Синхронизация состава «Ливерпуля».
 *
 *  1) API-Football /players/squads — основа: фото, номера, возраст (1 запрос).
 *  2) football-data.org /teams/64 — гражданство, дата рождения, тренер (1 запрос).
 *     Если состав из API-Football есть, игроки football-data лишь дополняют его
 *     (сопоставление по совпадающей части имени: «M. Salah» ↔ «Mohamed Salah»).
 *     Если API-Football не подключён — состав строится по football-data.
 *
 * Ушедшие из состава игроки помечаются active = false, а не удаляются,
 * чтобы не потерять заданные вручную русские имена.
 */
class PlayerSync
{
    /** Частицы, по которым имена сопоставлять нельзя. */
    private const STOP_TOKENS = ['van', 'von', 'der', 'den', 'dos', 'das', 'del', 'de', 'da', 'el', 'al', 'junior', 'jr'];

    public function sync(): array
    {
        $seen   = [];
        $report = ['api_football' => 'не подключён', 'football_data' => 'не подключён', 'matched' => 0];

        /* ---------- 1. API-Football ---------- */
        $afKeys = [];

        if (ApiFootballClient::isConfigured()) {
            try {
                $json = (new ApiFootballClient())->get('players/squads', ['team' => ApiFootballClient::teamId()]);

                foreach (data_get($json, 'response.0.players', []) as $p) {
                    $group = Player::groupFor($p['position'] ?? null);

                    if (! $group || blank($p['name'] ?? null)) {
                        continue;
                    }

                    $key = 'af:' . $p['id'];

                    Player::updateOrCreate(['external_key' => $key], [
                        'name'           => $p['name'],
                        'number'         => $p['number'] ?? null,
                        'position'       => $p['position'] ?? null,
                        'position_group' => $group,
                        'age'            => $p['age'] ?? null,
                        'photo_url'      => $p['photo'] ?? null,
                        'active'         => true,
                    ]);

                    $afKeys[] = $key;
                }

                $report['api_football'] = count($afKeys) . ' игроков';
            } catch (\Throwable $e) {
                $report['api_football'] = 'ошибка: ' . $e->getMessage();
            }
        }

        $seen = $afKeys;

        /* ---------- 2. football-data.org ---------- */
        try {
            $fd = (new FootballDataClient())->get('teams/' . FootballDataClient::LIVERPOOL_TEAM_ID);

            $afPlayers = $afKeys ? Player::whereIn('external_key', $afKeys)->get() : collect();
            $fdCount = 0;

            foreach (data_get($fd, 'squad', []) as $s) {
                $group = Player::groupFor($s['position'] ?? null);

                if (! $group || blank($s['name'] ?? null)) {
                    continue;
                }

                $fdCount++;

                $extra = array_filter([
                    'nationality'   => $s['nationality'] ?? null,
                    'date_of_birth' => $s['dateOfBirth'] ?? null,
                ]);

                // Состав из API-Football есть — только дополняем совпавшего игрока.
                if ($afPlayers->isNotEmpty()) {
                    $match = $this->findMatch($afPlayers, $s['name'], $group);

                    if ($match && $extra) {
                        $match->update($extra);
                        $report['matched']++;
                    }

                    continue;
                }

                // API-Football нет — строим состав по football-data.
                $key = 'fd:' . $s['id'];

                Player::updateOrCreate(['external_key' => $key], array_merge([
                    'name'           => $s['name'],
                    'position'       => $s['position'] ?? null,
                    'position_group' => $group,
                    'active'         => true,
                ], $extra));

                $seen[] = $key;
            }

            // Главный тренер.
            $coach = data_get($fd, 'coach');

            if ($coach && filled($coach['name'] ?? null)) {
                $key = 'fd-coach:' . ($coach['id'] ?? Str::slug($coach['name']));

                Player::updateOrCreate(['external_key' => $key], array_merge([
                    'name'           => $coach['name'],
                    'position'       => 'Coach',
                    'position_group' => 'coach',
                    'active'         => true,
                ], array_filter([
                    'nationality'   => $coach['nationality'] ?? null,
                    'date_of_birth' => $coach['dateOfBirth'] ?? null,
                ])));

                $seen[] = $key;
            }

            $report['football_data'] = $fdCount . ' игроков' . ($coach ? ' + тренер' : '');
        } catch (\Throwable $e) {
            $report['football_data'] = 'ошибка: ' . $e->getMessage();
        }

        // Деактивируем ушедших — только если что-то реально загрузилось,
        // иначе сбой API «обнулил» бы весь состав.
        if ($seen) {
            Player::whereNotIn('external_key', $seen)->update(['active' => false]);
        }

        $report['total'] = count($seen);

        return $report;
    }

    /** Ищет игрока API-Football с общей значимой частью имени. */
    private function findMatch($afPlayers, string $fdName, string $group): ?Player
    {
        $tokens = $this->tokens($fdName);

        $candidates = $afPlayers->filter(
            fn (Player $p) => array_intersect($tokens, $this->tokens($p->name)) !== []
        );

        if ($candidates->count() > 1) {
            $candidates = $candidates->where('position_group', $group);
        }

        return $candidates->count() === 1 ? $candidates->first() : null;
    }

    private function tokens(string $name): array
    {
        $parts = preg_split('/[\s.\-]+/', Str::lower(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter(
            $parts,
            fn ($t) => strlen($t) >= 4 && ! in_array($t, self::STOP_TOKENS, true)
        ));
    }
}
