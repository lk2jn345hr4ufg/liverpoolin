<?php

namespace App\Models\Concerns;

/**
 * Переводы полей в JSON-колонке `translations`:
 *   {"uk": {"title": "...", "content": "...", "src": "md5"}, "kk": {...}}
 *
 * На основном языке (ru) и в админке/консоли всегда отдаётся оригинал.
 * Если перевода нет — тоже оригинал.
 */
trait HasTranslations
{
    protected function translated(string $field, $original)
    {
        $locale = app()->getLocale();

        if ($locale === config('locales.default', 'ru')) {
            return $original;
        }

        $t = $this->getTranslationsArray()[$locale][$field] ?? null;

        return filled($t) ? $t : $original;
    }

    public function getTranslationsArray(): array
    {
        $raw = $this->attributes['translations'] ?? null;

        if (is_array($raw)) {
            return $raw;
        }

        return $raw ? (json_decode($raw, true) ?: []) : [];
    }

    /** Отпечаток исходного текста: если он изменился, перевод устарел. */
    public function translationSourceHash(array $fields): string
    {
        return md5(implode("\x1f", array_map(fn ($f) => (string) ($this->attributes[$f] ?? ''), $fields)));
    }

    public function hasFreshTranslation(string $locale, array $fields): bool
    {
        $t = $this->getTranslationsArray()[$locale] ?? null;

        return $t && ($t['src'] ?? null) === $this->translationSourceHash($fields);
    }

    public function setTranslation(string $locale, array $values, array $fields, bool $manual = false): void
    {
        $all = $this->getTranslationsArray();
        $all[$locale] = $values + ['src' => $this->translationSourceHash($fields)] + ($manual ? ['manual' => true] : []);

        // Пишем сырой JSON в обход аксессоров — без событий saving (слаг не меняется).
        $this->forceFill(['translations' => json_encode($all, JSON_UNESCAPED_UNICODE)])->saveQuietly();
    }

    /** Перевод на язык (без служебного 'src'), или []. */
    public function getTranslation(string $locale): array
    {
        $t = $this->getTranslationsArray()[$locale] ?? [];
        unset($t['src'], $t['manual']);

        return $t;
    }

    /** 'fresh' — актуален, 'stale' — русский текст менялся после перевода, 'none' — перевода нет. */
    public function translationStatus(string $locale, array $fields): string
    {
        $t = $this->getTranslationsArray()[$locale] ?? null;

        if (! $t || ! array_filter(array_diff_key($t, ['src' => 1, 'manual' => 1]), 'filled')) {
            return 'none';
        }

        return ($t['src'] ?? null) === $this->translationSourceHash($fields) ? 'fresh' : 'stale';
    }

    public function isManualTranslation(string $locale): bool
    {
        return (bool) ($this->getTranslationsArray()[$locale]['manual'] ?? false);
    }

    public function forgetTranslation(string $locale): void
    {
        $all = $this->getTranslationsArray();
        unset($all[$locale]);

        $this->forceFill(['translations' => $all ? json_encode($all, JSON_UNESCAPED_UNICODE) : null])->saveQuietly();
    }
}
