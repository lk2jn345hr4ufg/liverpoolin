<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Мовні адреси сайту:
 *   ru (основна) — без префікса:  /fixtures, /news/slug
 *   uk           — /uk/fixtures,  /uk/news/slug
 *   kk           — /kk/fixtures,  /kk/news/slug
 *
 * Маршрути для uk/kk мають ті самі імена з префіксом мови: 'uk.fixtures', 'kk.home'.
 * У шаблонах замість route() використовуємо Loc::route() — він сам підставляє поточну мову.
 */
class Loc
{
    public static function default(): string
    {
        return config('locales.default', 'ru');
    }

    /** @return string[] */
    public static function all(): array
    {
        return array_keys(config('locales.supported', []));
    }

    /** @return string[] мови з префіксом в URL (усі, крім основної) */
    public static function prefixed(): array
    {
        return array_values(array_diff(self::all(), [self::default()]));
    }

    /** Посилання на маршрут поточною (або вказаною) мовою. */
    public static function route(string $name, mixed $params = [], ?string $locale = null, bool $absolute = true): string
    {
        $locale ??= app()->getLocale();
        $name = self::baseName($name);

        if ($locale !== self::default() && in_array($locale, self::all(), true) && Route::has("$locale.$name")) {
            return route("$locale.$name", $params, $absolute);
        }

        return route($name, $params, $absolute);
    }

    /** Ім'я маршруту без мовного префікса: 'uk.fixtures' → 'fixtures'. */
    public static function baseName(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        foreach (self::prefixed() as $l) {
            if (str_starts_with($name, "$l.")) {
                return substr($name, strlen($l) + 1);
            }
        }

        return $name;
    }

    /** Аналог request()->routeIs(), що ігнорує мовний префікс. */
    public static function is(string ...$patterns): bool
    {
        $current = self::baseName(Route::currentRouteName());

        if ($current === null) {
            return false;
        }

        foreach ($patterns as $p) {
            if (\Illuminate\Support\Str::is($p, $current)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Адреса поточної сторінки іншою мовою (з тими ж параметрами й query).
     * Використовується для перемикача мов і hreflang.
     */
    public static function current(string $locale, bool $withQuery = true): string
    {
        $route = request()->route();
        $name  = self::baseName($route?->getName());

        if (! $route || ! $name || ! Route::has($name)) {
            return url('/') . ($locale === self::default() ? '' : '/' . $locale);
        }

        $url = self::route($name, $route->parameters(), $locale);

        if ($withQuery) {
            $query = collect(request()->query())->except('lang')->all();
            if ($query) {
                $url .= '?' . http_build_query($query);
            }
        } elseif (($page = (int) request()->query('page')) > 1) {
            // Страницы пагинации — каждая со своим canonical/hreflang (?page=N), как рекомендует Google.
            $url .= '?page=' . $page;
        }

        return $url;
    }

    /** Чистий канонічний адрес поточної сторінки поточною мовою (лише значущі параметри). */
    public static function canonical(?string $locale = null, array $keepQuery = []): string
    {
        $locale ??= app()->getLocale();
        $url = self::current($locale, false);

        $query = collect(request()->query())->only($keepQuery)->filter(fn ($v) => $v !== null && $v !== '')->all();

        return $query ? $url . '?' . http_build_query($query) : $url;
    }
}
