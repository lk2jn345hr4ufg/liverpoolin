<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;

/**
 * Язык публичной части сайта.
 *
 * Порядок: ?lang=xx в адресе → cookie «locale» → язык браузера → основной (ru).
 * ?lang= запоминается в cookie на год, поэтому дальше по сайту язык сохраняется.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $supported = array_keys(config('locales.supported', []));
        $default   = config('locales.default', 'ru');

        $fromQuery = $request->query('lang');
        $locale = in_array($fromQuery, $supported, true) ? $fromQuery : null;

        if ($locale) {
            Cookie::queue('locale', $locale, 60 * 24 * 365);
        } else {
            $cookie = $request->cookie('locale');
            $locale = in_array($cookie, $supported, true) ? $cookie : $this->fromBrowser($request, $supported, $default);
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    private function fromBrowser(Request $request, array $supported, string $default): string
    {
        foreach ($request->getLanguages() as $lang) {
            $code = strtolower(substr($lang, 0, 2));
            if (in_array($code, $supported, true)) {
                return $code;
            }
        }

        return $default;
    }
}
