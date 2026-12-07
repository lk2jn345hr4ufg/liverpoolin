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

    public function setTranslation(string $locale, array $values, array $fields): void
    {
        $all = $this->getTranslationsArray();
        $all[$locale] = $values + ['src' => $this->translationSourceHash($fields)];

        // Пишем сырой JSON в обход аксессоров — без событий saving (слаг не меняется).
        $this->forceFill(['translations' => json_encode($all, JSON_UNESCAPED_UNICODE)])->saveQuietly();
    }
}
