@extends('layouts.admin')
@section('title', 'Переводы')

@section('content')
    <style>
        .tr{display:inline-block;font-size:11px;font-weight:700;padding:2px 7px;border-radius:99px;text-decoration:none;margin-right:3px}
        .tr.fresh{background:#dcfce7;color:#166534} .tr.stale{background:#fef3c7;color:#92400e} .tr.none{background:#eee;color:#888}
    </style>
    <div class="topbar">
        <h1>Переводы</h1>
        <form class="inline" method="post" action="{{ route('admin.translations.run') }}">@csrf
            <button class="btn primary" title="Переводит до 5 материалов без актуального перевода">✨ Перевести следующие 5</button>
        </form>
    </div>

    <p class="muted" style="margin-top:-8px">
        Опубликованные новости и статьи на украинском и казахском. Автоматически переводятся каждые 15 минут
        (по 10 штук) — здесь можно перевести сразу, исправить перевод вручную или удалить его.
    </p>

    <div class="card" style="display:flex;gap:18px;flex-wrap:wrap;align-items:center">
        <span><span class="tr fresh">✓</span> актуальны: <b>{{ $summary['fresh'] }}</b></span>
        <span><span class="tr stale">↻</span> устарели: <b>{{ $summary['stale'] }}</b></span>
        <span><span class="tr none">—</span> нет перевода: <b>{{ $summary['none'] }}</b></span>
        <span class="muted">(считаются языковые версии: материал × язык)</span>
    </div>

    <div class="card">
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px">
            @foreach(['all' => 'Всё', 'article' => 'Новости', 'post' => 'Статьи'] as $k => $label)
                <a class="btn {{ $type === $k ? 'primary' : 'ghost' }}"
                   href="{{ route('admin.translations', array_filter(['type' => $k === 'all' ? null : $k, 'status' => $status === 'all' ? null : $status])) }}">{{ $label }}</a>
            @endforeach
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap">
            @foreach(['all' => 'Любой статус', 'todo' => 'Нужно перевести', 'none' => 'Нет перевода', 'stale' => 'Устарел', 'fresh' => 'Актуален'] as $k => $label)
                <a class="btn {{ $status === $k ? 'primary' : 'ghost' }}"
                   href="{{ route('admin.translations', array_filter(['type' => $type === 'all' ? null : $type, 'status' => $k === 'all' ? null : $k])) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="card">
        <table>
            <thead><tr><th>Материал</th><th>Тип</th><th>Дата</th><th>Переводы</th><th></th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ \Illuminate\Support\Str::limit($r['title'], 70) }}</td>
                    <td class="muted">{{ $r['type'] === 'post' ? 'Статья' : 'Новость' }}</td>
                    <td class="muted">{{ $r['date']?->isoFormat('D MMM YYYY') }}</td>
                    <td>@include('admin.partials.tr_badges', ['item' => $r['item'], 'type' => $r['type']])</td>
                    <td style="white-space:nowrap">
                        <a class="btn ghost" href="{{ route('admin.translations.edit', [$r['type'], $r['item']->id]) }}">Открыть</a>
                        @if(in_array('none', $r['status'], true) || in_array('stale', $r['status'], true))
                            <form class="inline" method="post" action="{{ route('admin.translations.auto', [$r['type'], $r['item']->id]) }}">@csrf
                                <button class="btn primary">✨ Перевести</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Ничего не найдено. Переводятся только опубликованные материалы.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
