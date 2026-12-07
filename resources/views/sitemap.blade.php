<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"; ?>
@php
    $locDefault = config('locales.default', 'ru');
    $locAll     = array_keys(config('locales.supported', []));
    $alt = fn (string $loc, string $code) => $code === $locDefault ? $loc : $loc . (str_contains($loc, '?') ? '&' : '?') . 'lang=' . $code;
@endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($urls as $u)
@foreach($locAll as $cur)
    <url>
        <loc>{{ $alt($u['loc'], $cur) }}</loc>
        @isset($u['lastmod'])<lastmod>{{ $u['lastmod'] }}</lastmod>@endisset
        <changefreq>{{ $u['freq'] }}</changefreq>
        <priority>{{ $u['pri'] }}</priority>
@foreach($locAll as $code)
        <xhtml:link rel="alternate" hreflang="{{ $code }}" href="{{ $alt($u['loc'], $code) }}"/>
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $u['loc'] }}"/>
    </url>
@endforeach
@endforeach
</urlset>
