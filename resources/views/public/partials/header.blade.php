{{-- Шапка + панель категорий. Ожидает $categories и $activeCat (slug|null). --}}
@php $gtmId = \App\Models\Setting::gtmId(); @endphp
@if($gtmId)
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
@endif
<header class="masthead">
    <div class="bar">
        <a class="logo" href="{{ \App\Support\Loc::route('home') }}"><b>Liverpool</b><span>In</span></a>
        <nav class="nav">
            <a href="{{ \App\Support\Loc::route('home') }}" class="{{ \App\Support\Loc::is('home') ? 'on' : '' }}">{{ __('site.nav.news') }}</a>
            <a href="{{ \App\Support\Loc::route('posts.index') }}" class="{{ \App\Support\Loc::is('posts.*') ? 'on' : '' }}">{{ __('site.nav.posts') }}</a>
            <a href="{{ \App\Support\Loc::route('fixtures') }}" class="{{ \App\Support\Loc::is('fixtures') ? 'on' : '' }}">{{ __('site.nav.fixtures') }}</a>
            <a href="{{ \App\Support\Loc::route('fixtures.international') }}" class="{{ \App\Support\Loc::is('fixtures.international') ? 'on' : '' }}">{{ __('site.nav.euro') }}</a>
            <a href="{{ \App\Support\Loc::route('table') }}" class="{{ \App\Support\Loc::is('table') ? 'on' : '' }}">{{ __('site.nav.table') }}</a>
            <a href="{{ \App\Support\Loc::route('transfers') }}" class="{{ \App\Support\Loc::is('transfers') ? 'on' : '' }}">{{ __('site.nav.transfers') }}</a>
            <a href="{{ \App\Support\Loc::route('players') }}" class="{{ \App\Support\Loc::is('players') ? 'on' : '' }}">{{ __('site.nav.players') }}</a>
        </nav>
        <div class="langs" role="navigation" aria-label="{{ __('site.nav.language') }}">
            @foreach(config('locales.supported') as $code => $loc)
                <a href="{{ \App\Support\Loc::current($code) }}" hreflang="{{ $code }}" lang="{{ $code }}"
                   title="{{ $loc['name'] }}" class="{{ app()->getLocale() === $code ? 'on' : '' }}">{{ $loc['label'] }}</a>
            @endforeach
        </div>
    </div>
</header>

@if(!empty($categories) && count($categories))
    <div class="catbar">
        <div class="in">
            <a class="chip {{ empty($activeCat ?? null) && \App\Support\Loc::is('home') ? 'on' : '' }}"
               href="{{ \App\Support\Loc::route('home') }}">{{ __('site.nav.all') }}</a>
            @foreach($categories as $c)
                <a class="chip {{ ($activeCat ?? null) === $c->slug ? 'on' : '' }}"
                   href="{{ \App\Support\Loc::route('category', $c->slug) }}">{{ $c->name }}</a>
            @endforeach
        </div>
    </div>
@endif
