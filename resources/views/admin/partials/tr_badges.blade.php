{{-- Метки переводов: @include('admin.partials.tr_badges', ['item' => $a, 'type' => 'article']) --}}
@php
    $trFields = array_keys($item::TRANSLATABLE);
    $trIcons  = ['fresh' => '✓', 'stale' => '↻', 'none' => '—'];
    $trTitles = ['fresh' => 'перевод актуален', 'stale' => 'русский текст изменился — перевод устарел', 'none' => 'перевода нет'];
@endphp
<span class="trb">
@foreach(config('locales.translate_to', ['uk', 'kk']) as $trL)
    @php $trS = $item->translationStatus($trL, $trFields); @endphp
    <a class="tr {{ $trS }}" href="{{ route('admin.translations.edit', [$type, $item->id]) }}"
       title="{{ config("locales.supported.$trL.name") }}: {{ $trTitles[$trS] }}">{{ config("locales.supported.$trL.label", strtoupper($trL)) }} {{ $trIcons[$trS] }}</a>
@endforeach
</span>
@once
<style>
    .trb{white-space:nowrap}
    .tr{display:inline-block;font-size:11px;font-weight:700;padding:2px 7px;border-radius:99px;text-decoration:none;margin-right:3px}
    .tr.fresh{background:#dcfce7;color:#166534} .tr.stale{background:#fef3c7;color:#92400e} .tr.none{background:#eee;color:#888}
    .tr:hover{outline:1px solid currentColor}
</style>
@endonce
