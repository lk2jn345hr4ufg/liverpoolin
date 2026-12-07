<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('public.partials.head', ['title' => $title . ' — LiverpoolIn'])
    <style>
        .page{max-width:900px;margin:0 auto;padding:0 20px}
        .pagehead{padding:30px 0 4px}
        .pagehead h1{font-family:var(--display);font-weight:400;text-transform:uppercase;font-size:clamp(26px,4.4vw,42px);letter-spacing:1px;line-height:1}
        .pagehead .intro{color:var(--muted);font-size:15px;max-width:620px;margin-top:10px}

        .cal{background:var(--card);border:1px solid var(--line);border-radius:8px;padding:14px 16px;margin:22px 0 0}
        .cal .presets{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
        .cal form{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap}
        .cal .fld{display:flex;flex-direction:column;gap:4px}
        .cal label{font-size:11px;font-weight:800;letter-spacing:.8px;text-transform:uppercase;color:var(--muted)}
        .cal input[type=date]{border:1px solid var(--line);border-radius:6px;padding:8px 10px;font:inherit;background:var(--paper);color:var(--ink);min-width:150px}
        .cal .go{background:var(--red);color:#fff;border:0;border-radius:6px;padding:9px 16px;font-weight:800;font-size:13px;text-transform:uppercase;letter-spacing:.6px;cursor:pointer}
        .cal .go:hover{background:var(--wine)}

        .seasonnav{display:flex;align-items:center;gap:6px;margin:22px 0 0;flex-wrap:wrap}
        .seasonnav .arrow{width:34px;height:34px;border-radius:6px;border:1px solid var(--line);background:var(--card);display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:800;flex:0 0 auto}
        .seasonnav .arrow:hover{border-color:var(--red);color:var(--red)}
        .seasonnav .arrow.off{opacity:.35;pointer-events:none}
        .seasonnav .cur{font-family:var(--display);font-size:22px;letter-spacing:1px;padding:0 12px;min-width:120px;text-align:center}
        .seasonnav .pick{display:flex;gap:6px;flex-wrap:wrap;margin-left:8px}

        .tznote{font-size:12px;color:var(--muted);margin:16px 0 0}

        .summary{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin:12px 0 0}
        .sbox{background:var(--card);border:1px solid var(--line);border-radius:6px;padding:12px 8px;text-align:center}
        .sbox .n{font-family:var(--display);font-size:24px;line-height:1}
        .sbox .l{font-size:9.5px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--muted);margin-top:5px}
        .sbox.w .n{color:#1a7f4b} .sbox.dr .n{color:#b8901f} .sbox.ls .n{color:var(--red)}

        .filters{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0 0}

        .month{display:flex;align-items:baseline;gap:12px;margin:28px 0 12px}
        .month h2{font-family:var(--display);font-weight:400;text-transform:uppercase;font-size:17px;letter-spacing:1.2px;white-space:nowrap}
        .month .rule{flex:1;height:2px;background:var(--line)}
        .month .cnt{font-size:11px;font-weight:800;color:var(--muted);letter-spacing:.5px}

        .fx{display:flex;flex-direction:column;gap:8px}
        .m{background:var(--card);border:1px solid var(--line);border-left:4px solid #d9d3c9;border-radius:5px;padding:12px 14px;display:flex;align-items:center;gap:14px}
        .m.next{border-left-color:var(--gold);background:#fffdf6}
        .m.win{border-left-color:#1a7f4b} .m.draw{border-left-color:#c9a227} .m.loss{border-left-color:var(--red)}
        .m .date{flex:0 0 70px;text-align:center;line-height:1.15}
        .m .date .dd{font-family:var(--display);font-size:20px;letter-spacing:.5px}
        .m .date .mm{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.8px;color:var(--muted)}
        .m .date .wd{font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted);margin-top:2px}
        .m .mid{flex:1 1 auto;min-width:0}
        .m .teams{display:flex;align-items:center;gap:9px;flex-wrap:wrap;font-size:15px;font-weight:700;line-height:1.3}
        .m .teams .t{min-width:0;overflow-wrap:anywhere}
        .m .teams .us{color:var(--red)}
        .m .sc{font-family:var(--display);font-size:17px;letter-spacing:1px;background:var(--wine);color:#fff;border-radius:3px;padding:1px 8px;flex:0 0 auto}
        .m .vs{color:#b9b0a6;font-weight:800;flex:0 0 auto}
        .m .sub{margin-top:5px;display:flex;gap:8px;flex-wrap:wrap;align-items:center}
        .m .comp{font-size:10px;font-weight:800;letter-spacing:1.1px;text-transform:uppercase;color:var(--muted)}
        .m .side{flex:0 0 auto;margin-left:auto;display:flex;flex-direction:column;align-items:flex-end;gap:6px;text-align:right}
        .m .side .kick .ko{align-items:flex-end}
        .statlink{font-size:11px;font-weight:800;letter-spacing:.6px;text-transform:uppercase;color:var(--red);white-space:nowrap}
        .statlink:hover{text-decoration:underline}
        .flag{font-size:9.5px;font-weight:800;letter-spacing:.8px;text-transform:uppercase;padding:3px 8px;border-radius:99px;white-space:nowrap}
        .flag.h{background:#eaf1ff;color:#2b4d8f} .flag.a{background:#f3efe8;color:#7a6a58}
        .flag.pp{background:#fee2e2;color:#991b1b} .flag.nx{background:var(--gold);color:var(--wine-2)}

        @media(max-width:640px){
            .summary{grid-template-columns:repeat(3,1fr)}
            .cal form{flex-direction:column;align-items:stretch}
            .cal input[type=date]{width:100%}
            .m{flex-wrap:wrap;gap:10px}
            .m .date{flex:0 0 auto;text-align:left;display:flex;align-items:baseline;gap:6px}
            .m .date .wd{margin-top:0}
            .m .mid{flex:1 1 100%;order:3}
            .m .side{order:2;flex-direction:row;align-items:center;gap:10px}
        }
    </style>
</head>
<body>

@include('public.partials.header', ['activeCat' => null])

<div class="page">
    <div class="pagehead">
        <h1>{{ $title }}</h1>
        <p class="intro">{{ $intro }}</p>
    </div>

    @if($showCalendar)
        @php
            $today = now();
            $p3 = ['from' => $today->toDateString(), 'to' => $today->copy()->addMonths(3)->toDateString()];
            $pMonth = ['from' => $today->toDateString(), 'to' => $today->copy()->addMonth()->toDateString()];
            $pPast = ['from' => $today->copy()->subMonths(3)->toDateString(), 'to' => $today->toDateString()];
            $curFrom = request('from');
            $curTo = request('to');
            $isDefault = ! $isAll && ! $curFrom && ! $curTo;
        @endphp
        <div class="cal">
            <div class="presets">
                <a class="chip {{ $isDefault ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures', array_merge(['comp' => $activeComp], $p3)) }}">{{ __('site.fixtures.preset_3m') }}</a>
                <a class="chip {{ $curFrom === $pMonth['from'] && $curTo === $pMonth['to'] ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures', array_merge(['comp' => $activeComp], $pMonth)) }}">{{ __('site.fixtures.preset_month') }}</a>
                <a class="chip {{ $curFrom === $pPast['from'] && $curTo === $pPast['to'] ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures', array_merge(['comp' => $activeComp], $pPast)) }}">{{ __('site.fixtures.preset_past') }}</a>
                <a class="chip {{ $isAll ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures', ['comp' => $activeComp, 'range' => 'all']) }}">{{ __('site.fixtures.preset_season') }}</a>
            </div>
            <form method="get" action="{{ \App\Support\Loc::route('fixtures') }}">
                @if($activeComp)<input type="hidden" name="comp" value="{{ $activeComp }}">@endif
                <div class="fld"><label for="from">{{ __('site.fixtures.from') }}</label><input type="date" id="from" name="from" value="{{ $curFrom ?: $fromDate->toDateString() }}"></div>
                <div class="fld"><label for="to">{{ __('site.fixtures.to') }}</label><input type="date" id="to" name="to" value="{{ $curTo ?: $toDate->toDateString() }}"></div>
                <button class="go" type="submit">{{ __('site.fixtures.show') }}</button>
            </form>
        </div>
    @endif

    @if($isIntl && $seasons->isNotEmpty())
        @php
            $idx   = $seasons->search($activeSeason);
            $newer = $idx > 0 ? $seasons[$idx - 1] : null;
            $older = $idx < $seasons->count() - 1 ? $seasons[$idx + 1] : null;
        @endphp
        <div class="seasonnav">
            <a class="arrow {{ $older === null ? 'off' : '' }}" href="{{ $older !== null ? \App\Support\Loc::route('fixtures.international', ['season' => $older, 'comp' => $activeComp]) : '#' }}">‹</a>
            <span class="cur">{{ $activeSeason }}/{{ substr((string)($activeSeason + 1), 2) }}</span>
            <a class="arrow {{ $newer === null ? 'off' : '' }}" href="{{ $newer !== null ? \App\Support\Loc::route('fixtures.international', ['season' => $newer, 'comp' => $activeComp]) : '#' }}">›</a>
            @if($seasons->count() > 1)
                <span class="pick">
                    @foreach($seasons as $s)
                        <a class="chip {{ $s === $activeSeason ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures.international', ['season' => $s, 'comp' => $activeComp]) }}">{{ $s }}/{{ substr((string)($s + 1), 2) }}</a>
                    @endforeach
                </span>
            @endif
        </div>
    @endif

    <p class="tznote">{!! __('site.fixtures.tznote', ['tz' => '<span id="tzlabel">' . e(__('site.fixtures.tz_detecting')) . '</span>']) !!}</p>

    @if($stats['total'] > 0)
        <div class="summary">
            <div class="sbox"><div class="n">{{ $stats['total'] }}</div><div class="l">{{ __('site.fixtures.matches') }}</div></div>
            <div class="sbox"><div class="n">{{ $stats['upcoming'] }}</div><div class="l">{{ __('site.fixtures.upcoming') }}</div></div>
            <div class="sbox w"><div class="n">{{ $stats['win'] }}</div><div class="l">{{ __('site.fixtures.wins') }}</div></div>
            <div class="sbox dr"><div class="n">{{ $stats['draw'] }}</div><div class="l">{{ __('site.fixtures.draws') }}</div></div>
            <div class="sbox ls"><div class="n">{{ $stats['loss'] }}</div><div class="l">{{ __('site.fixtures.losses') }}</div></div>
        </div>
    @endif

    @if($isIntl && $intlComps->count() > 1)
        <div class="filters">
            <a class="chip {{ empty($activeComp) ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures.international', ['season' => $activeSeason]) }}">{{ __('site.fixtures.all_comps') }}</a>
            @foreach($intlComps as $c)
                <a class="chip {{ $activeComp === $c ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures.international', ['season' => $activeSeason, 'comp' => $c]) }}">{{ \App\Models\Fixture::compLabel($c) }}</a>
            @endforeach
        </div>
    @endif

    @if(! $isIntl && count($competitions))
        <div class="filters">
            <a class="chip {{ empty($activeComp) ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures', array_filter(['from' => request('from'), 'to' => request('to'), 'range' => request('range')])) }}">{{ __('site.fixtures.all_comps') }}</a>
            @foreach($competitions as $c)
                <a class="chip {{ $activeComp === $c ? 'on' : '' }}" href="{{ \App\Support\Loc::route('fixtures', array_filter(['comp' => $c, 'from' => request('from'), 'to' => request('to'), 'range' => request('range')])) }}">{{ \App\Models\Fixture::compLabel($c) }}</a>
            @endforeach
        </div>
    @endif

    @forelse($grouped as $month => $items)
        <div class="month"><h2>{{ $month }}</h2><span class="rule"></span><span class="cnt">{{ $items->count() }}</span></div>

        <div class="fx">
            @foreach($items as $f)
                @php
                    $isNext  = $nextFixture && $nextFixture->id === $f->id;
                    $outcome = $f->outcome();
                    $cls     = $outcome ?: ($isNext ? 'next' : '');
                @endphp
                <div class="m {{ $cls }}">
                    @php $vk = $f->venueKickoff(); @endphp
                    <div class="date">
                        <div class="dd">{{ $vk?->format('d') ?? '—' }}</div>
                        <div class="mm">{{ $vk?->isoFormat('MMM') ?? '' }}</div>
                        <div class="wd">{{ $vk?->isoFormat('dd') ?? '' }}</div>
                    </div>

                    <div class="mid">
                        <div class="teams">
                            <span class="t {{ $f->isHome() ? 'us' : '' }}">{{ $f->home_team }}</span>
                            @if($f->hasResult())
                                <a class="sc" href="{{ \App\Support\Loc::route('match.show', $f->matchSlug()) }}" title="{{ __('site.home.match_stats') }}">{{ $f->home_score }}:{{ $f->away_score }}</a>
                            @else
                                <span class="vs">—</span>
                            @endif
                            <span class="t {{ ! $f->isHome() ? 'us' : '' }}">{{ $f->away_team }}</span>
                        </div>
                        <div class="sub">
                            <span class="comp">{{ $f->competitionName() }}</span>
                            @if($f->matchday)<span class="comp">· {{ __('site.fixtures.matchday', ['n' => $f->matchday]) }}</span>@endif
                        </div>
                    </div>

                    <div class="side">
                        @if($f->hasResult())
                            <a class="statlink" href="{{ \App\Support\Loc::route('match.show', $f->matchSlug()) }}">{{ __('site.fixtures.stats_link') }}</a>
                        @else
                            <div class="kick">@include('public.partials.kickoff', ['f' => $f])</div>
                        @endif
                        @if($f->status === 'postponed')
                            <span class="flag pp">{{ __('site.fixtures.postponed') }}</span>
                        @elseif($isNext)
                            <span class="flag nx">{{ __('site.fixtures.next') }}</span>
                        @else
                            <span class="flag {{ $f->isHome() ? 'h' : 'a' }}">{{ $f->isHome() ? __('site.fixtures.home') : __('site.fixtures.away') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="empty" style="margin-top:26px">
            @if($isIntl)
                @if($seasons->isEmpty())
                    {{ __('site.fixtures.euro_empty_db') }}
                @else
                    {{ __('site.fixtures.euro_empty_season', ['season' => $activeSeason . '/' . substr((string)($activeSeason + 1), 2)]) }}
                @endif
            @else
                {{ __('site.fixtures.range_empty') }}
            @endif
        </div>
    @endforelse
</div>


@include('public.partials.footer')
</body>
</html>
