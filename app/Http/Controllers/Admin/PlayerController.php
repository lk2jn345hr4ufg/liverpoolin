<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Services\PlayerSync;
use Illuminate\Http\Request;

class PlayerController extends Controller
{
    public function index()
    {
        $players = Player::orderByDesc('active')
            // CASE вместо FIELD(): работает и в MySQL (сервер), и в SQLite (локально).
            ->orderByRaw("CASE position_group WHEN 'coach' THEN 0 WHEN 'gk' THEN 1 WHEN 'def' THEN 2 WHEN 'mid' THEN 3 ELSE 4 END")
            ->orderByRaw('number IS NULL, number')
            ->orderBy('name')
            ->get();

        return view('admin.players', compact('players'));
    }

    public function update(Request $request, Player $player)
    {
        $data = $request->validate([
            'name_ru' => 'nullable|string|max:120',
            'name_uk' => 'nullable|string|max:120',
            'name_kk' => 'nullable|string|max:120',
            'number'  => 'nullable|integer|min:1|max:99',
        ]);

        $player->update([
            'name_ru' => trim((string) ($data['name_ru'] ?? '')) ?: null,
            'name_uk' => trim((string) ($data['name_uk'] ?? '')) ?: null,
            'name_kk' => trim((string) ($data['name_kk'] ?? '')) ?: null,
            'number'  => $data['number'] ?? $player->number,
        ]);

        return back()->with('ok', 'Сохранено: ' . $player->displayName());
    }

    public function sync(PlayerSync $sync)
    {
        $r = $sync->sync();

        $msg = "API-Football: {$r['api_football']}; football-data: {$r['football_data']}; "
            . "дополнено: {$r['matched']}; активных: {$r['total']}.";

        return back()->with($r['total'] > 0 ? 'ok' : 'error', 'Синхронизация состава — ' . $msg);
    }
}
