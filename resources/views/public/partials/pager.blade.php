{{-- Пагинация в стиле сайта. Использование: {{ $items->links('public.partials.pager') }} --}}
@if ($paginator->hasPages())
    @php
        // Первая страница — без ?page=1 (иначе дубль адреса для поисковиков).
        $pageUrl = function (?string $url) {
            if ($url === null) {
                return null;
            }
            $u = preg_replace('/([?&])page=1(?=&|$)/', '$1', $url);
            $u = str_replace(['?&', '&&'], ['?', '&'], $u);
            return rtrim($u, '?&');
        };
    @endphp
    @once
    <style>
        .lp-pager{display:flex;align-items:center;justify-content:center;gap:6px;flex-wrap:wrap;margin:34px 0 50px}
        .lp-pager a,.lp-pager span{display:inline-flex;align-items:center;justify-content:center;min-width:40px;height:40px;
            padding:0 12px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--ink);
            font-size:14px;font-weight:700;text-decoration:none;transition:border-color .15s,color .15s,background .15s}
        .lp-pager a:hover{border-color:var(--red);color:var(--red)}
        .lp-pager .cur{background:var(--red);border-color:var(--red);color:#fff}
        .lp-pager .gap{border:0;background:none;min-width:20px;padding:0;color:var(--muted)}
        .lp-pager .dis{opacity:.35;pointer-events:none}
        .lp-pager .nav{text-transform:uppercase;letter-spacing:.5px;font-size:12.5px}
        .lp-pager-info{text-align:center;color:var(--muted);font-size:13px;margin:-38px 0 46px}
        @media(max-width:560px){
            .lp-pager .num:not(.cur):not(.edge){display:none}
            .lp-pager .gap{display:none}
            .lp-pager .nav .t{display:none}
        }
    </style>
    @endonce

    <nav class="lp-pager" role="navigation" aria-label="{{ __('site.pager.label') }}">
        @if ($paginator->onFirstPage())
            <span class="nav dis" aria-disabled="true">← <span class="t">{{ __('site.pager.prev') }}</span></span>
        @else
            <a class="nav" href="{{ $pageUrl($paginator->previousPageUrl()) }}" rel="prev">← <span class="t">{{ __('site.pager.prev') }}</span></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="gap">…</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @php $edge = $page === 1 || $page === $paginator->lastPage(); @endphp
                    @if ($page == $paginator->currentPage())
                        <span class="num cur" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="num {{ $edge ? 'edge' : '' }}" href="{{ $pageUrl($url) }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="nav" href="{{ $paginator->nextPageUrl() }}" rel="next"><span class="t">{{ __('site.pager.next') }}</span> →</a>
        @else
            <span class="nav dis" aria-disabled="true"><span class="t">{{ __('site.pager.next') }}</span> →</span>
        @endif
    </nav>
    <p class="lp-pager-info">{{ __('site.pager.page_of', ['page' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}</p>
@endif
