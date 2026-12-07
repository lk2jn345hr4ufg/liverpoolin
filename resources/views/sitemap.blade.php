<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"; ?>
@php $locDefault = config('locales.default', 'ru'); @endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($urls as $u)
@foreach($u['alts'] as $cur => $loc)
    <url>
        <loc>{{ $loc }}</loc>
        @isset($u['lastmod'])<lastmod>{{ $u['lastmod'] }}</lastmod>@endisset
        <changefreq>{{ $u['freq'] }}</changefreq>
        <priority>{{ $u['pri'] }}</priority>
@foreach($u['alts'] as $code => $href)
        <xhtml:link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}"/>
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $u['alts'][$locDefault] }}"/>
    </url>
@endforeach
@endforeach
</urlset>
