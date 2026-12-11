@extends('layouts.admin')
@section('title', 'Переводы')

@section('content')
    @if($html)
        {{-- Trix — тот же редактор, что и в форме статьи --}}
        <link rel="stylesheet" href="https://unpkg.com/trix@2.1.1/dist/trix.css">
        <script src="https://unpkg.com/trix@2.1.1/dist/trix.umd.min.js"></script>
    @endif
    <style>
        trix-editor{background:#fff;min-height:260px;border:1px solid #ccc;border-radius:0 0 6px 6px;font-size:15px;line-height:1.6}
        trix-toolbar [data-trix-button-group="file-tools"]{display:none}
        .tr{display:inline-block;font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px}
        .tr.fresh{background:#dcfce7;color:#166534} .tr.stale{background:#fef3c7;color:#92400e} .tr.none{background:#eee;color:#888}
        .src{background:#fafafa;border:1px solid var(--line);border-radius:6px;padding:10px 12px;font-size:13.5px;line-height:1.55;max-height:220px;overflow:auto;white-space:pre-wrap}
        .src.html{white-space:normal}
        .lgrid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        @media(max-width:1100px){.lgrid{grid-template-columns:1fr}}
        .acts{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px;align-items:center}
    </style>

    <a class="btn ghost" href="{{ route('admin.translations') }}">← Все переводы</a>
    <a class="btn ghost" href="{{ $editUrl }}">✎ Русский оригинал</a>

    <div class="topbar" style="margin-top:12px">
        <h1>{{ \Illuminate\Support\Str::limit($source['title'] ?? '', 90) }}
            <span class="muted" style="font-weight:400;font-size:13px">· {{ $type === 'post' ? 'статья' : 'новость' }}</span>
        </h1>
        <form class="inline" method="post" action="{{ route('admin.translations.auto', [$type, $item->id]) }}"
              onsubmit="return confirm('Перевести на все языки через Gemini? Текущие переводы будут заменены.')">@csrf
            <button class="btn primary">✨ Перевести всё через Gemini</button>
        </form>
    </div>

    @if($errors->any())
        <div class="flash err">{{ $errors->first() }}</div>
    @endif

    @if($item->status !== 'published')
        <div class="flash err">Материал не опубликован — переводы сохранятся, но на сайте появятся только после публикации.</div>
    @endif

    <div class="card">
        <h3>🇷🇺 Оригинал (РУ)</h3>
        @foreach($source as $k => $v)
            <label style="margin-top:8px">{{ $labels[$k] ?? $k }}</label>
            @if(in_array($k, $html, true))
                <div class="src html">{!! $v !!}</div>
            @else
                <div class="src">{{ $v }}</div>
            @endif
        @endforeach
    </div>

    <div class="lgrid">
        @foreach($locales as $l => $loc)
            <div class="card">
                <h3 style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                    {{ $loc['label'] }} — {{ $loc['name'] }}
                    <span class="tr {{ $loc['status'] }}">
                        {{ ['fresh' => '✓ актуален', 'stale' => '↻ устарел', 'none' => 'нет перевода'][$loc['status']] }}
                    </span>
                    @if($loc['manual'] && $loc['status'] !== 'none')
                        <span class="muted" style="font-weight:400">· правлен вручную</span>
                    @endif
                    @if($loc['status'] !== 'none' && $publicUrl($l))
                        <a href="{{ $publicUrl($l) }}" target="_blank" style="font-size:12px;font-weight:400;margin-left:auto">на сайте ↗</a>
                    @endif
                </h3>

                @if($loc['status'] === 'stale')
                    <p class="muted" style="margin-top:0">Русский текст изменился после перевода. Обновите перевод через Gemini
                        или поправьте вручную и сохраните. Пока что на сайте показан этот (старый) перевод.</p>
                @endif

                <form method="post" action="{{ route('admin.translations.update', [$type, $item->id, $l]) }}">
                    @csrf @method('PUT')

                    @foreach($source as $k => $v)
                        <label style="margin-top:10px">{{ $labels[$k] ?? $k }}</label>
                        @if(in_array($k, $html, true))
                            <input id="f-{{ $l }}-{{ $k }}" type="hidden" name="{{ $k }}" value="{{ old($k, $loc['values'][$k] ?? '') }}">
                            <trix-editor input="f-{{ $l }}-{{ $k }}"></trix-editor>
                        @elseif($k === 'title')
                            <input name="{{ $k }}" value="{{ old($k, $loc['values'][$k] ?? '') }}" placeholder="{{ \Illuminate\Support\Str::limit($v, 80) }}">
                        @else
                            <textarea name="{{ $k }}" style="min-height:{{ $k === 'excerpt' ? 80 : 260 }}px">{{ old($k, $loc['values'][$k] ?? '') }}</textarea>
                        @endif
                    @endforeach

                    <div class="acts">
                        <button class="btn primary">💾 Сохранить {{ $loc['label'] }}</button>
                        <span class="muted">Все поля пустые → перевод удалится.</span>
                    </div>
                </form>

                <div class="acts">
                    <form class="inline" method="post" action="{{ route('admin.translations.auto', [$type, $item->id]) }}"
                          @if($loc['status'] !== 'none') onsubmit="return confirm('Заменить перевод {{ $loc['label'] }} новым от Gemini?')" @endif>@csrf
                        <input type="hidden" name="locale" value="{{ $l }}">
                        <button class="btn ghost">✨ {{ $loc['status'] === 'none' ? 'Перевести' : 'Перевести заново' }} ({{ $loc['label'] }})</button>
                    </form>
                    @if($loc['status'] !== 'none')
                        <form class="inline" method="post" action="{{ route('admin.translations.destroy', [$type, $item->id, $l]) }}"
                              onsubmit="return confirm('Удалить перевод {{ $loc['label'] }}? До следующего автоперевода (≈15 мин) на сайте будет русский текст.')">@csrf @method('DELETE')
                            <button class="btn danger">Удалить</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endsection
