@extends('layouts.admin')
@section('title', 'Articles')

@section('content')
    <div class="topbar">
        <h1>Статьи</h1>
        <form class="inline" method="post" action="{{ route('admin.run.scrapeNews') }}">@csrf
            <button class="btn ghost">⬇ Собрать новости</button>
        </form>
        <form class="inline" method="post" action="{{ route('admin.run.editPending') }}">@csrf
            <button class="btn primary">✨ Обработать ИИ</button>
        </form>
    </div>

    <div class="card">
        <div style="margin-bottom:10px">
            @foreach(['all'=>'Все','scraped'=>'Черновики','edited'=>'Обработаны','published'=>'Опубликованы','failed'=>'Ошибки'] as $k=>$label)
                <a class="btn {{ $status===$k?'primary':'ghost' }}"
                   href="{{ route('admin.articles', ['status'=>$k, 'category'=>$categoryId]) }}">{{ $label }}</a>
            @endforeach
        </div>
        <div>
            <a class="btn {{ empty($categoryId)?'primary':'ghost' }}"
               href="{{ route('admin.articles', ['status'=>$status]) }}">Все категории</a>
            @foreach($categories as $c)
                <a class="btn {{ (string)$categoryId === (string)$c->id ?'primary':'ghost' }}"
                   href="{{ route('admin.articles', ['status'=>$status,'category'=>$c->id]) }}">{{ $c->name }}</a>
            @endforeach
        </div>
    </div>

    <div class="card">
        <table>
            <thead><tr><th>Заголовок</th><th>Категория</th><th>Статус</th><th>Переводы</th><th>Действия</th></tr></thead>
            <tbody>
            @forelse($articles as $a)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;justify-content:space-between">
                            @php $isEdited = filled($a->getRawOriginal('edited_title')) && filled($a->getRawOriginal('edited_content')); @endphp
                            <span>
                                {{ \Illuminate\Support\Str::limit($isEdited ? $a->getRawOriginal('edited_title') : $a->original_title, 60) }}
                                @unless($isEdited)
                                    <span class="muted" style="font-size:11px;white-space:nowrap" title="Новость ещё не обработана — показан заголовок источника">· оригинал</span>
                                @endunless
                            </span>
                            @if($isEdited)
                                @php
                                    $trAllFresh = collect(config('locales.translate_to', ['uk', 'kk']))
                                        ->every(fn ($l) => $a->translationStatus($l, array_keys($a::TRANSLATABLE)) === 'fresh');
                                @endphp
                                <form class="inline" method="post" action="{{ route('admin.translations.auto', ['article', $a->id]) }}"
                                      onsubmit="@if($trAllFresh)if(!confirm('Переводы уже актуальны. Перевести заново через Gemini?'))return false;@endif this.querySelector('button').disabled=true;this.querySelector('button').textContent='⏳ Перевожу…';">
                                    @csrf
                                    <input type="hidden" name="publish" value="1">
                                    <button class="btn ghost" style="white-space:nowrap;padding:4px 9px;font-size:12px"
                                            title="Перевести через Gemini на все языки (УКР, ҚАЗ), сохранить и опубликовать">🌐 Перевести</button>
                                </form>
                            @else
                                {{-- Необработанная новость: Gemini переписывает её по-русски и сразу переводит на УКР/ҚАЗ --}}
                                <form class="inline" method="post" action="{{ route('admin.articles.aiEdit', $a) }}"
                                      onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='⏳ Обрабатываю…';">
                                    @csrf
                                    <input type="hidden" name="translate" value="1">
                                    <input type="hidden" name="publish" value="1">
                                    <button class="btn ghost" style="white-space:nowrap;padding:4px 9px;font-size:12px"
                                            title="Переписать через Gemini (РУ), перевести на УКР и ҚАЗ и опубликовать">🌐 Перевести</button>
                                </form>
                            @endif
                        </div>
                    </td>
                    <td>
                        @if($a->category)
                            <span class="badge" style="background:{{ $a->category->color }};color:#fff">{{ $a->category->name }}</span>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $a->status }}">{{ $a->status }}</span></td>
                    <td>@include('admin.partials.tr_badges', ['item' => $a, 'type' => 'article'])</td>
                    <td>
                        <a class="btn ghost" href="{{ route('admin.articles.edit', $a) }}">Открыть</a>
                        @if($a->status !== 'published' && $a->canBePublished())
                            <form class="inline" method="post" action="{{ route('admin.articles.publish', $a) }}">
                                @csrf<button class="btn primary">Опубликовать</button>
                            </form>
                        @elseif($a->status === 'published')
                            <form class="inline" method="post" action="{{ route('admin.articles.unpublish', $a) }}">
                                @csrf<button class="btn ghost">Снять</button>
                            </form>
                        @endif
                        <form class="inline" method="post" action="{{ route('admin.articles.destroy', $a) }}"
                              onsubmit="return confirm('Удалить статью?')">
                            @csrf @method('DELETE')<button class="btn danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Пусто. Нажмите «Собрать новости».</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $articles->links() }}
@endsection
