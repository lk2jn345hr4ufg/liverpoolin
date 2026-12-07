@extends('layouts.admin')
@section('title', 'Игроки')

@section('content')
    <div class="topbar">
        <h1>Игроки</h1>
        <a class="btn ghost" href="{{ route('players') }}" target="_blank">На сайте ↗</a>
        <form class="inline" method="post" action="{{ route('admin.players.sync') }}">@csrf
            <button class="btn primary">⟳ Обновить состав</button>
        </form>
    </div>

    <p class="muted" style="margin-top:-8px;margin-bottom:16px">
        Состав загружается из API-Football (фото, номера) и football-data.org (гражданство, дата рождения, тренер)
        и обновляется автоматически раз в день. Здесь можно задать русское имя игрока —
        на сайте оно заменит латинское. Ушедшие игроки скрываются с сайта, но остаются в списке.
    </p>

    <div class="card">
        <table>
            <thead><tr><th>№</th><th>Игрок</th><th>Линия</th><th>Имя (РУ / УКР / ҚАЗ)</th><th>Статус</th></tr></thead>
            <tbody>
            @forelse($players as $p)
                @php $fid = 'pf-' . $p->id; @endphp
                <tr style="{{ $p->active ? '' : 'opacity:.5' }}">
                    <td style="width:70px">
                        @if($p->position_group !== 'coach')
                            <input form="{{ $fid }}" name="number" type="number" min="1" max="99" value="{{ $p->number }}" style="width:60px">
                        @else — @endif
                    </td>
                    <td>
                        <strong>{{ $p->name }}</strong>
                        <div class="muted">{{ $p->position }}{{ $p->nationality ? ' · ' . $p->nationality : '' }}</div>
                    </td>
                    <td>{{ config("players.groups.{$p->position_group}") }}</td>
                    <td style="min-width:220px">
                        {{-- Форма вынесена отдельно: <form> внутри <tr> — невалидный HTML.
                             Поля привязаны к ней атрибутом form="". --}}
                        <form id="{{ $fid }}" method="post" action="{{ route('admin.players.update', $p) }}">@csrf @method('PUT')</form>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            <input form="{{ $fid }}" name="name_ru" value="{{ $p->name_ru }}" placeholder="РУ: Мохамед Салах" title="Русский" style="min-width:150px">
                            <input form="{{ $fid }}" name="name_uk" value="{{ $p->name_uk }}" placeholder="УКР: Мохамед Салах" title="Українська" style="min-width:150px">
                            <input form="{{ $fid }}" name="name_kk" value="{{ $p->name_kk }}" placeholder="ҚАЗ: Мұхаммед Салах" title="Қазақша (пусто — как в русском)" style="min-width:150px">
                            <button form="{{ $fid }}" class="btn ghost">Сохранить</button>
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $p->active ? 'published' : 'scraped' }}">{{ $p->active ? 'в составе' : 'ушёл' }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Состав пока пуст. Нажмите «Обновить состав».</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
