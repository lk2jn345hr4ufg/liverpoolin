<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('public.partials.head', ['title' => __('site.posts.title') . ' — LiverpoolIn', 'description' => __('site.posts.intro')])
    <style>
        .page{max-width:1120px;margin:0 auto;padding:0 20px}
        .pagehead{padding:30px 0 6px}
        .pagehead h1{font-family:var(--display);font-weight:400;text-transform:uppercase;
                     font-size:clamp(28px,4.4vw,44px);letter-spacing:1px;line-height:1}
        .pagehead .intro{color:var(--muted);font-size:15px;margin-top:8px}

        .grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:22px;margin-top:22px}
        @media(max-width:820px){.grid{grid-template-columns:1fr 1fr}}
        @media(max-width:560px){.grid{grid-template-columns:1fr}}

    </style>
</head>
<body>

@include('public.partials.header', ['activeCat' => null])

<div class="page">
    <div class="pagehead">
        <h1>{{ __('site.posts.title') }}</h1>
        <p class="intro">{{ __('site.posts.intro') }}</p>
    </div>

    @if($posts->isNotEmpty())
        <div class="grid">
            @foreach($posts as $p)
                <a class="story" href="{{ \App\Support\Loc::route('posts.show', $p) }}">
                    <div class="thumb">
                        @if($p->image_url)<img src="{{ $p->image_url }}" alt="{{ $p->title }}">@else<span class="mark">LFC</span>@endif
                        @if($p->category)
                            <span class="tag" style="background:{{ $p->category->color }}">{{ $p->category->name }}</span>
                        @endif
                    </div>
                    <div class="body">
                        <span class="kicker">{{ __('site.posts.kicker') }}</span>
                        <h3>{{ $p->title }}</h3>
                        <p class="ex">{{ \Illuminate\Support\Str::limit($p->excerpt ?: strip_tags($p->body), 120) }}</p>
                        <span class="time">{{ $p->published_at?->isoFormat('D MMM YYYY') }}</span>
                    </div>
                </a>
            @endforeach
        </div>

        {{ $posts->onEachSide(1)->links('public.partials.pager') }}
    @else
        <div class="empty" style="margin-top:26px">
            {{ __('site.posts.empty') }}
        </div>
    @endif
</div>

@include('public.partials.footer')
</body>
</html>
