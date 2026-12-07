<?php

namespace App\Http\Middleware;

use App\Support\Loc;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;

/**
 * Мова публічної частини береться з адреси:
 *   /fixtures      → ru (основна)
 *   /uk/fixtures   → uk
 *   /kk/fixtures   → kk
 * Мова передається параметром middleware у routes/web.php: SetLocale::class . ':uk'.
 *
 * Жодних автоматичних редиректів за мовою браузера чи cookie — кожна мовна версія
 * має свій постійний URL, і пошукові системи бачать саме його (рекомендація Google).
 * Старі адреси з ?lang=xx (попередня версія сайту) перенаправляються 301 на нові.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next, ?string $locale = null)
    {
        $supported = Loc::all();
        $locale = in_array($locale, $supported, true) ? $locale : Loc::default();

        App::setLocale($locale);
        Carbon::setLocale($locale);

        $legacy = $request->query('lang');
        if ($request->isMethod('GET') && $legacy !== null) {
            $target = in_array($legacy, $supported, true) ? $legacy : $locale;

            return redirect()->to(Loc::current($target), 301);
        }

        return $next($request);
    }
}
