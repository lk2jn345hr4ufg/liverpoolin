<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $guarded = [];
    public $timestamps = true;

    public static function get(string $key, $default = null)
    {
        return Cache::rememberForever("setting.$key", function () use ($key, $default) {
            return static::where('key', $key)->value('value') ?? $default;
        });
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting.$key");
    }

    /**
     * ID контейнера Google Tag Manager для публичных страниц (Админка → Настройки).
     * Пустая строка в настройках = отключено. Локально (APP_ENV=local) не подключается,
     * чтобы ваши тестовые заходы не попадали в статистику.
     */
    public static function gtmId(): ?string
    {
        if (app()->environment('local')) {
            return null;
        }

        try {
            $id = static::get('gtm_id', 'GTM-K25RR92G');
        } catch (\Throwable $e) {
            $id = 'GTM-K25RR92G';
        }

        $id = strtoupper(trim((string) $id));

        return preg_match('/^GTM-[A-Z0-9]{4,12}$/', $id) ? $id : null;
    }
}
