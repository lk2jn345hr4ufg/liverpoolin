{{-- Шапка + панель категорий. Ожидает $categories и $activeCat (slug|null). --}}
<header class="masthead">
    <div class="bar">
        <a class="logo" href="{{ route('home') }}"><b>Liverpool</b><span>In</span></a>
        <nav class="nav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'on' : '' }}">{{ __('site.nav.news') }}</a>
            <a href="{{ route('posts.index') }}" class="{{ request()->routeIs('posts.*') ? 'on' : '' }}">{{ __('site.nav.posts') }}</a>
            <a href="{{ route('fixtures') }}" class="{{ request()->routeIs('fixtures') ? 'on' : '' }}">{{ __('site.nav.fixtures') }}</a>
            <a href="{{ route('fixtures.international') }}" class="{{ request()->routeIs('fixtures.international') ? 'on' : '' }}">{{ __('site.nav.euro') }}</a>
            <a href="{{ route('table') }}" class="{{ request()->routeIs('table') ? 'on' : '' }}">{{ __('site.nav.table') }}</a>
            <a href="{{ route('transfers') }}" class="{{ request()->routeIs('transfers') ? 'on' : '' }}">{{ __('site.nav.transfers') }}</a>
            <a href="{{ route('players') }}" class="{{ request()->routeIs('players') ? 'on' : '' }}">{{ __('site.nav.players') }}</a>
        </nav>
        <div class="langs" role="navigation" aria-label="{{ __('site.nav.language') }}">
            @foreach(config('locales.supported') as $code => $loc)
                <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" hreflang="{{ $code }}" lang="{{ $code }}"
                   title="{{ $loc['name'] }}" class="{{ app()->getLocale() === $code ? 'on' : '' }}">{{ $loc['label'] }}</a>
            @endforeach
        </div>
    </div>
</header>

@if(!empty($categories) && count($categories))
    <div class="catbar">
        <div class="in">
            <a class="chip {{ empty($activeCat ?? null) && request()->routeIs('home') ? 'on' : '' }}"
               href="{{ route('home') }}">{{ __('site.nav.all') }}</a>
            @foreach($categories as $c)
                <a class="chip {{ ($activeCat ?? null) === $c->slug ? 'on' : '' }}"
                   href="{{ route('category', $c->slug) }}">{{ $c->name }}</a>
            @endforeach
        </div>
    </div>
@endif
