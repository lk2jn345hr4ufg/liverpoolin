<!DOCTYPE html>
<html lang="ru">
<head>
    @include('public.partials.head', ['title' => 'Игроки ФК «Ливерпуль» — LiverpoolIn'])
    <style>
        .page{max-width:1120px;margin:0 auto;padding:0 20px 40px}
        .pagehead{padding:30px 0 6px}
        .pagehead h1{font-family:var(--display);font-weight:400;text-transform:uppercase;font-size:clamp(28px,4.6vw,44px);letter-spacing:1px;line-height:1}
        .pagehead .intro{color:var(--muted);font-size:15px;margin-top:10px;max-width:640px}

        .jump{display:flex;gap:8px;flex-wrap:wrap;margin:20px 0 4px}

        .line{margin-top:30px;scroll-margin-top:16px}
        .line .lh{display:flex;align-items:baseline;gap:12px;margin-bottom:14px}
        .line .lh h2{font-family:var(--display);font-weight:400;text-transform:uppercase;font-size:22px;letter-spacing:1px;white-space:nowrap}
        .line .lh .cnt{font-size:12px;font-weight:800;color:var(--muted)}
        .line .lh .rule{flex:1;height:3px;background:var(--red)}

        .squad{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:16px}
        .pl{background:var(--card);border:1px solid var(--line);border-radius:8px;overflow:hidden;display:flex;flex-direction:column}
        .pl .ph{position:relative;aspect-ratio:1/1;background:linear-gradient(150deg,var(--red),var(--wine));overflow:hidden}
        .pl .ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:top}
        .pl .ph .ini{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-family:var(--display);font-size:54px;color:rgba(255,255,255,.28)}
        .pl .ph .num{position:absolute;left:10px;top:8px;font-family:var(--display);font-size:30px;line-height:1;color:#fff;text-shadow:0 2px 8px rgba(0,0,0,.45)}
        .pl .bd{padding:12px 13px 14px;display:flex;flex-direction:column;gap:5px;flex:1}
        .pl .nm{font-weight:800;font-size:15px;line-height:1.2;overflow-wrap:anywhere}
        .pl .mt{font-size:12px;color:var(--muted);font-weight:600;line-height:1.4}

        .coach{display:flex;align-items:center;gap:18px;background:var(--card);border:1px solid var(--line);border-left:4px solid var(--gold);border-radius:8px;padding:16px 18px;max-width:560px}
        .coach .av{width:64px;height:64px;border-radius:50%;background:linear-gradient(150deg,var(--red),var(--wine));display:flex;align-items:center;justify-content:center;font-family:var(--display);font-size:24px;color:#fff;flex:0 0 auto;overflow:hidden}
        .coach .av img{width:100%;height:100%;object-fit:cover}
        .coach .nm{font-family:var(--display);font-size:22px;text-transform:uppercase;letter-spacing:.5px;line-height:1.1}
        .coach .mt{font-size:13px;color:var(--muted);font-weight:600;margin-top:4px}

        @media(max-width:520px){.squad{grid-template-columns:repeat(2,1fr);gap:12px}}
    </style>
</head>
<body>

@include('public.partials.header', ['activeCat' => null])

<div class="page">
    <div class="pagehead">
        <h1>Игроки «Ливерпуля»</h1>
        <p class="intro">
            Состав ФК «Ливерпуль» на текущий сезон
            @if($total) — {{ $total }} {{ trans_choice('игрок|игрока|игроков', $total) }}@endif.
            Номера, возраст и гражданство игроков.
        </p>
    </div>

    @if($byGroup->isEmpty())
        <div class="empty" style="margin-top:20px">
            Состав пока не загружен. Запустите синхронизацию: <code>php artisan players:sync</code>
            или кнопку «Обновить состав» в админке.
        </div>
    @else
        <nav class="jump" aria-label="Линии">
            @foreach($byGroup as $key => $list)
                @if($key !== 'coach')
                    <a class="chip" href="#line-{{ $key }}">{{ $groups[$key] }}</a>
                @endif
            @endforeach
        </nav>

        @foreach($byGroup as $key => $list)
            <section class="line" id="line-{{ $key }}">
                <div class="lh">
                    <h2>{{ $groups[$key] }}</h2>
                    @if($key !== 'coach')<span class="cnt">{{ $list->count() }}</span>@endif
                    <span class="rule"></span>
                </div>

                @if($key === 'coach')
                    @foreach($list as $c)
                        <div class="coach">
                            <div class="av">
                                @if($c->photo_url)<img src="{{ $c->photo_url }}" alt="{{ $c->displayName() }}" loading="lazy">
                                @else{{ mb_substr($c->displayName(), 0, 1) }}@endif
                            </div>
                            <div>
                                <div class="nm">{{ $c->displayName() }}</div>
                                <div class="mt">
                                    {{ collect([$c->nationalityRu(), $c->currentAge() ? $c->currentAge() . ' ' . trans_choice('год|года|лет', $c->currentAge()) : null])->filter()->implode(' · ') }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="squad">
                        @foreach($list as $p)
                            <div class="pl">
                                <div class="ph">
                                    @if($p->photo_url)
                                        <img src="{{ $p->photo_url }}" alt="{{ $p->displayName() }}" loading="lazy">
                                    @else
                                        <span class="ini">{{ $p->number ?: mb_substr($p->displayName(), 0, 1) }}</span>
                                    @endif
                                    @if($p->number)<span class="num">{{ $p->number }}</span>@endif
                                </div>
                                <div class="bd">
                                    <div class="nm">{{ $p->displayName() }}</div>
                                    <div class="mt">
                                        {{ collect([
                                            $p->currentAge() ? $p->currentAge() . ' ' . trans_choice('год|года|лет', $p->currentAge()) : null,
                                            $p->nationalityRu(),
                                        ])->filter()->implode(' · ') ?: '—' }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    @endif
</div>

@include('public.partials.footer')
</body>
</html>
