<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('public.partials.head', ['title' => __('site.players.title')])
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

        .pl .inj{position:absolute;right:8px;top:8px;background:#fff;color:var(--red);font-size:10.5px;font-weight:800;
                 text-transform:uppercase;letter-spacing:.5px;padding:3px 7px;border-radius:3px;box-shadow:0 1px 4px rgba(0,0,0,.25)}
        .pl .st{display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid var(--line);margin-top:auto}
        .pl .st div{padding:8px 4px 7px;text-align:center;border-right:1px solid var(--line)}
        .pl .st div:last-child{border-right:0}
        .pl .st b{display:block;font-family:var(--display);font-weight:400;font-size:21px;line-height:1;color:var(--ink)}
        .pl .st span{display:block;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.4px;color:var(--muted);margin-top:3px}
        .pl .st .zero b{color:#c9c0b5}
        .pl .nost{border-top:1px solid var(--line);margin-top:auto;padding:9px 12px;font-size:11.5px;color:var(--muted);text-align:center}
        .pl .cards{font-size:11.5px;font-weight:700;color:var(--muted)}
        .pl .cards i{display:inline-block;width:8px;height:11px;border-radius:1.5px;vertical-align:-1px;margin-right:3px}
        .pl .cards .y{background:#f5c518} .pl .cards .r{background:var(--red)}
        .pl .ex{font-size:11.5px;color:var(--muted);line-height:1.45}
        .snote{font-size:12.5px;color:var(--muted);margin-top:8px}

        @media(max-width:520px){.squad{grid-template-columns:repeat(2,1fr);gap:12px}.pl .st b{font-size:18px}}
    </style>
</head>
<body>

@include('public.partials.header', ['activeCat' => null])

<div class="page">
    <div class="pagehead">
        <h1>{{ __('site.players.h1') }}</h1>
        <p class="intro">
            {{ __('site.players.intro') }}
            @if($total) — {{ trans_choice('site.players.count', $total, ['count' => $total]) }}@endif.
            {{ __('site.players.intro2') }}
        </p>
        @if($stats)
            <p class="snote">📊 {{ __('site.players.stats_note', ['season' => $seasonLabel]) }}</p>
        @endif
    </div>

    @if($byGroup->isEmpty())
        <div class="empty" style="margin-top:20px">
            {{ __('site.players.empty') }}
        </div>
    @else
        <nav class="jump" aria-label="{{ __('site.players.lines') }}">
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
                                    {{ collect([$c->nationalityLabel(), $c->currentAge() ? trans_choice('site.players.age', $c->currentAge(), ['count' => $c->currentAge()]) : null])->filter()->implode(' · ') }}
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
                                    @if($p->injured)<span class="inj">🩹 {{ __('site.players.injured') }}</span>@endif
                                </div>
                                <div class="bd">
                                    <div class="nm">{{ $p->displayName() }}</div>
                                    <div class="mt">
                                        {{ collect([
                                            $p->currentAge() ? trans_choice('site.players.age', $p->currentAge(), ['count' => $p->currentAge()]) : null,
                                            $p->nationalityLabel(),
                                        ])->filter()->implode(' · ') ?: '—' }}
                                    </div>
                                    @php
                                        $countries = trans('countries');
                                        $bCountry = $p->birth_country ? (is_array($countries) ? ($countries[$p->birth_country] ?? $p->birth_country) : $p->birth_country) : null;
                                        $bPlace = collect([$p->birth_place, $bCountry])->filter()->unique()->implode(', ');
                                        $phys = collect([
                                            $p->height_cm ? __('site.players.height', ['n' => $p->height_cm]) : null,
                                            $p->weight_kg ? __('site.players.weight', ['n' => $p->weight_kg]) : null,
                                        ])->filter()->implode(' · ');
                                    @endphp
                                    @if($p->date_of_birth || $bPlace)
                                        <div class="ex">🎂 {{ $p->date_of_birth ? $p->date_of_birth->isoFormat('D MMMM YYYY') : '' }}{{ $p->date_of_birth && $bPlace ? ', ' : '' }}{{ $bPlace }}</div>
                                    @endif
                                    @if($phys)
                                        <div class="ex">📏 {{ $phys }}</div>
                                    @endif
                                    @if($p->full_name && \Illuminate\Support\Str::lower($p->full_name) !== \Illuminate\Support\Str::lower($p->name))
                                        <div class="ex" title="{{ __('site.players.full_name', ['name' => $p->full_name]) }}">{{ \Illuminate\Support\Str::limit($p->full_name, 34) }}</div>
                                    @endif
                                    @php $s = $stats[$p->id] ?? null; @endphp
                                    @if($s && ($s['yellow'] || $s['red']))
                                        <div class="cards" title="{{ __('site.players.cards_t') }}">
                                            @if($s['yellow'])<i class="y"></i>{{ $s['yellow'] }}@endif
                                            @if($s['red']) &nbsp;<i class="r"></i>{{ $s['red'] }}@endif
                                        </div>
                                    @endif
                                </div>
                                @if($stats)
                                    @if($s && $s['apps'])
                                        <div class="st">
                                            <div title="{{ __('site.players.apps_t', ['starts' => $s['starts']]) }}"><b>{{ $s['apps'] }}</b><span>{{ __('site.players.apps') }}</span></div>
                                            @if($key === 'gk')
                                                <div class="{{ $s['clean'] ? '' : 'zero' }}" title="{{ __('site.players.clean_t') }}"><b>{{ $s['clean'] }}</b><span>{{ __('site.players.clean') }}</span></div>
                                            @else
                                                <div class="{{ $s['goals'] ? '' : 'zero' }}"><b>{{ $s['goals'] }}</b><span>{{ __('site.players.goals') }}</span></div>
                                            @endif
                                            <div class="{{ $s['assists'] ? '' : 'zero' }}" title="{{ __('site.players.assists_t') }}"><b>{{ $s['assists'] }}</b><span>{{ __('site.players.assists') }}</span></div>
                                        </div>
                                    @else
                                        <div class="nost">{{ __('site.players.no_stats') }}</div>
                                    @endif
                                @endif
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
