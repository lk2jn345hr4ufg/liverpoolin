<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('public.partials.head', ['title' => $metaTitle])
    <style>
        .page{max-width:900px;margin:0 auto;padding:0 20px 44px}
        .crumbs{font-size:12px;font-weight:700;color:var(--muted);margin:22px 0 0}
        .crumbs a{color:var(--red)}

        /* Табло */
        .score{background:var(--wine);background-image:linear-gradient(160deg,var(--wine-2),var(--wine));color:#fff;border-radius:10px;padding:22px 20px 20px;margin-top:14px;text-align:center}
        .score .comp{font-size:11px;font-weight:800;letter-spacing:1.6px;text-transform:uppercase;color:var(--gold)}
        .score .row{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:16px;margin:16px 0 10px}
        .score .tm{display:flex;flex-direction:column;align-items:center;gap:8px;min-width:0}
        .score .tm img{width:64px;height:64px;object-fit:contain}
        .score .tm .nm{font-family:var(--display);font-size:clamp(18px,3.4vw,26px);text-transform:uppercase;letter-spacing:.5px;line-height:1.05;overflow-wrap:anywhere}
        .score .res{font-family:var(--display);font-size:clamp(40px,8vw,64px);letter-spacing:2px;line-height:1}
        .score .ht{font-size:13px;color:rgba(255,255,255,.75);font-weight:600}
        .score .meta{display:flex;justify-content:center;flex-wrap:wrap;gap:6px 16px;font-size:13px;color:rgba(255,255,255,.85);margin-top:12px}
        .score .out{display:inline-block;margin-top:10px;font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;padding:4px 10px;border-radius:99px}
        .score .out.win{background:#1a7f4b} .score .out.draw{background:#b8901f} .score .out.loss{background:var(--red)}

        .block{background:var(--card);border:1px solid var(--line);border-radius:8px;margin-top:20px;overflow:hidden}
        .block h2{font-family:var(--display);font-weight:400;text-transform:uppercase;font-size:17px;letter-spacing:1px;padding:13px 16px;border-bottom:2px solid var(--red)}
        .block .bd{padding:8px 0}

        /* Хронология */
        .ev{display:grid;grid-template-columns:1fr 56px 1fr;align-items:center;padding:7px 16px;font-size:14px}
        .ev + .ev{border-top:1px solid var(--line)}
        .ev .min{text-align:center;font-weight:800;font-size:13px;color:var(--muted)}
        .ev .l{text-align:right;padding-right:6px} .ev .r{padding-left:6px}
        .ev .who{font-weight:700}
        .ev .sub{font-size:12px;color:var(--muted)}
        .ev.subst{opacity:.75}
        .ev.goal .who{color:var(--ink)}

        /* Статистика */
        .st{padding:9px 16px}
        .st + .st{border-top:1px solid var(--line)}
        .st .top{display:flex;justify-content:space-between;font-size:14px;font-weight:800}
        .st .lbl{font-size:12px;font-weight:700;color:var(--muted);text-align:center}
        .st .bar{display:flex;gap:4px;height:7px;margin-top:6px}
        .st .bar span{display:block;height:100%;border-radius:4px;background:#d9d3c9}
        .st .bar span.lfc{background:var(--red)}
        .st .bar .h{margin-left:auto}

        /* Составы */
        .lineups{display:grid;grid-template-columns:1fr 1fr}
        .lu{padding:12px 16px}
        .lu + .lu{border-left:1px solid var(--line)}
        .lu h3{font-size:14px;font-weight:800}
        .lu .fm{font-size:12px;color:var(--muted);font-weight:700;margin:2px 0 10px}
        .lu ol{list-style:none;padding:0;margin:0}
        .lu li{display:flex;gap:8px;font-size:14px;padding:3px 0}
        .lu li b{display:inline-block;min-width:22px;color:var(--muted);font-variant-numeric:tabular-nums}
        .lu .subs{margin-top:12px;font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--muted)}
        .lu.lfc h3{color:var(--red)}

        .note{margin-top:20px}

        @media(max-width:600px){
            .score .tm img{width:44px;height:44px}
            .lineups{grid-template-columns:1fr}
            .lu + .lu{border-left:0;border-top:1px solid var(--line)}
        }
    </style>
</head>
<body>

@include('public.partials.header', ['activeCat' => null])

@php
    $lfcSide = $f->isHome() ? 'home' : 'away';
    $teams   = $s['teams'] ?? [];
    $outcome = $f->outcome();
    $vk      = $f->venueKickoff();

    $minute = function ($e) {
        return ($e['min'] ?? '') . (! empty($e['extra']) ? '+' . $e['extra'] : '') . "'";
    };
    $num = fn ($v) => $v === null ? 0.0 : (float) str_replace('%', '', (string) $v);
@endphp

<div class="page">
    <div class="crumbs">
        <a href="{{ \App\Support\Loc::route('fixtures') }}">{{ __('site.nav.fixtures') }}</a> ·
        {{ $f->competitionName() }}
    </div>

    {{-- ============ Табло ============ --}}
    <section class="score">
        <div class="comp">
            {{ $f->competitionName() }}@if($f->matchday) · {{ __('site.match.matchday', ['n' => $f->matchday]) }}@elseif(! empty($s['round']) && app()->getLocale() === 'ru') · {{ $s['round'] }}@endif
        </div>

        <div class="row">
            <div class="tm">
                @if(! empty($teams['home']['logo']))<img src="{{ $teams['home']['logo'] }}" alt="">@endif
                <span class="nm">{{ $f->home_team }}</span>
            </div>
            <div>
                <div class="res">{{ $f->hasResult() ? $f->home_score . ':' . $f->away_score : '—:—' }}</div>
                @if(isset($s['halftime']['home']) && $s['halftime']['home'] !== null)
                    <div class="ht">{{ __('site.match.ht', ['score' => $s['halftime']['home'] . ':' . $s['halftime']['away']]) }}</div>
                @endif
                @if(isset($s['penalty']['home']) && $s['penalty']['home'] !== null)
                    <div class="ht">{{ __('site.match.pens', ['score' => $s['penalty']['home'] . ':' . $s['penalty']['away']]) }}</div>
                @endif
            </div>
            <div class="tm">
                @if(! empty($teams['away']['logo']))<img src="{{ $teams['away']['logo'] }}" alt="">@endif
                <span class="nm">{{ $f->away_team }}</span>
            </div>
        </div>

        <div class="meta">
            @if($vk)<span>📅 {{ $vk->isoFormat('dd, D MMMM YYYY, HH:mm') }} ({{ $f->venueCityLabel() }})</span>@endif
            @if(! empty($s['venue']) || $f->venue)<span>🏟 {{ $s['venue'] ?? $f->venue }}</span>@endif
            @if(! empty($s['referee']))<span>👤 {{ __('site.match.referee', ['name' => $s['referee']]) }}</span>@endif
            @if(! empty($s['attendance']))<span>👥 {{ __('site.match.attendance', ['n' => number_format($s['attendance'], 0, ',', ' ')]) }}</span>@endif
        </div>

        @if($f->lfc_url)
            <div class="meta"><a href="{{ $f->lfc_url }}" target="_blank" rel="noopener" style="color:var(--gold);font-weight:800">{{ __('site.match.lfc_centre') }}</a></div>
        @endif

        @if($outcome)
            <span class="out {{ $outcome }}">{{ __('site.match.' . $outcome) }}</span>
        @endif
    </section>

    @if(! $f->hasResult())
        <div class="empty note">{{ __('site.match.not_played') }}</div>
    @elseif(! $f->hasStats())
        <div class="empty note">{{ __('site.match.loading') }}</div>
    @else

        {{-- ============ Хронология ============ --}}
        @if(! empty($s['events']))
            <section class="block">
                <h2>{{ __('site.match.timeline') }}</h2>
                <div class="bd">
                    @foreach($s['events'] as $e)
                        @php
                            $type   = $e['type'] ?? '';
                            $detail = $e['detail'] ?? '';
                            $isGoal = $type === 'Goal' && $detail !== 'Missed Penalty';
                            [$icon, $text, $sub] = match (true) {
                                $type === 'Goal' && $detail === 'Missed Penalty' => ['✖', $e['player'], __('site.match.missed_pen')],
                                $type === 'Goal' => ['⚽', $e['player'] . ($detail === 'Own Goal' ? __('site.match.own_goal') : ($detail === 'Penalty' ? __('site.match.pen') : '')),
                                                     ! empty($e['assist']) ? __('site.match.assist', ['name' => $e['assist']]) : null],
                                $type === 'Card' && (str_contains($detail, 'Red') || str_contains($detail, 'Second Yellow'))
                                    => ['🟥', $e['player'], str_contains($detail, 'Second Yellow') ? __('site.match.second_yellow') : null],
                                $type === 'Card' => ['🟨', $e['player'], null],
                                $type === 'subst' => ['🔁', $e['player'] . ' ⇄ ' . ($e['assist'] ?? ''), __('site.match.sub')],
                                default => ['📺', 'VAR', $detail],
                            };
                            $cell = '<span>' . $icon . '</span> <span class="who">' . e($text) . '</span>'
                                  . ($sub ? '<div class="sub">' . e($sub) . '</div>' : '');
                        @endphp
                        <div class="ev {{ $isGoal ? 'goal' : '' }} {{ $type === 'subst' ? 'subst' : '' }}">
                            <div class="l">{!! ($e['side'] ?? '') === 'home' ? $cell : '' !!}</div>
                            <div class="min">{{ $minute($e) }}</div>
                            <div class="r">{!! ($e['side'] ?? '') === 'away' ? $cell : '' !!}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ============ Статистика ============ --}}
        @php
            $rows = collect(app()->getLocale() === 'ru' ? config('matchstats.labels', []) : array_merge(config('matchstats.labels', []), trans('site.stats')))
                ->filter(fn ($label, $key) => array_key_exists($key, $s['stats']['home'] ?? []) || array_key_exists($key, $s['stats']['away'] ?? []));
        @endphp
        @if($rows->isNotEmpty())
            <section class="block">
                <h2>{{ __('site.match.stats') }}</h2>
                <div class="bd">
                    @foreach($rows as $key => $label)
                        @php
                            $hv = $s['stats']['home'][$key] ?? null;
                            $av = $s['stats']['away'][$key] ?? null;
                            $h = $num($hv); $a = $num($av);
                            $sum = $h + $a;
                            $hp = $sum > 0 ? round($h / $sum * 100) : 50;
                        @endphp
                        <div class="st">
                            <div class="top">
                                <span>{{ $hv ?? 0 }}</span>
                                <span class="lbl">{{ $label }}</span>
                                <span>{{ $av ?? 0 }}</span>
                            </div>
                            <div class="bar">
                                <span class="{{ $lfcSide === 'home' ? 'lfc' : '' }}" style="width:{{ $hp }}%"></span>
                                <span class="{{ $lfcSide === 'away' ? 'lfc' : '' }}" style="width:{{ 100 - $hp }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ============ Составы ============ --}}
        @if(! empty($s['lineups']))
            <section class="block">
                <h2>{{ __('site.match.lineups') }}</h2>
                <div class="lineups">
                    @foreach(['home' => $f->home_team, 'away' => $f->away_team] as $side => $teamName)
                        @php $lu = $s['lineups'][$side] ?? null; @endphp
                        <div class="lu {{ $side === $lfcSide ? 'lfc' : '' }}">
                            <h3>{{ $teamName }}</h3>
                            @if($lu)
                                <div class="fm">
                                    {{ collect([$lu['formation'] ? __('site.match.formation', ['f' => $lu['formation']]) : null, $lu['coach'] ? __('site.match.coach', ['name' => $lu['coach']]) : null])->filter()->implode(' · ') }}
                                </div>
                                <ol>
                                    @foreach($lu['start'] as $p)
                                        <li><b>{{ $p['number'] }}</b>{{ $p['name'] }}</li>
                                    @endforeach
                                </ol>
                                @if(! empty($lu['subs']))
                                    <div class="subs">{{ __('site.match.subs') }}</div>
                                    <ol>
                                        @foreach($lu['subs'] as $p)
                                            <li><b>{{ $p['number'] }}</b>{{ $p['name'] }}</li>
                                        @endforeach
                                    </ol>
                                @endif
                            @else
                                <div class="fm">{{ __('site.match.lineup_na') }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if(empty($s['events']) && $rows->isEmpty() && empty($s['lineups']))
            <div class="empty note">
                {{ __('site.match.no_details') }}
            </div>
        @endif
    @endif
</div>

@include('public.partials.footer')
</body>
</html>
