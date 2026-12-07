<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Player extends Model
{
    protected $guarded = [];

    protected $casts = [
        'date_of_birth' => 'date',
        'active'        => 'boolean',
    ];

    /**
     * Имя на текущем языке. Для казахского по умолчанию берётся русское написание
     * (в казахских СМИ иностранные имена пишут так же), для украинского — латиница.
     */
    public function displayName(): string
    {
        return match (app()->getLocale()) {
            'uk'    => $this->name_uk ?: $this->name,
            'kk'    => $this->name_kk ?: $this->name_ru ?: $this->name,
            default => $this->name_ru ?: $this->name,
        };
    }

    /** Возраст: по дате рождения, если она есть, иначе значение из API. */
    public function currentAge(): ?int
    {
        return $this->date_of_birth ? $this->date_of_birth->age : $this->age;
    }

    /** Гражданство на текущем языке сайта (lang/<язык>/countries.php). */
    public function nationalityLabel(): ?string
    {
        if (blank($this->nationality)) {
            return null;
        }

        $map = trans('countries');

        return (is_array($map) ? ($map[$this->nationality] ?? null) : null)
            ?? config("players.countries.{$this->nationality}")
            ?? $this->nationality;
    }

    /** Старое имя метода — оставлено для совместимости. */
    public function nationalityRu(): ?string
    {
        return $this->nationalityLabel();
    }

    /** Нормализует позицию из любого API в одну из линий. */
    public static function groupFor(?string $position): ?string
    {
        $p = strtolower((string) $position);

        // Полузащиту проверяем раньше защиты: «Defensive Midfield» — это полузащитник.
        return match (true) {
            str_contains($p, 'goalkeeper') || $p === 'gk'                              => 'gk',
            str_contains($p, 'midfield')                                               => 'mid',
            str_contains($p, 'back') || str_contains($p, 'defen')                      => 'def',
            str_contains($p, 'wing') || str_contains($p, 'forward')
                || str_contains($p, 'attack') || str_contains($p, 'offence')
                || str_contains($p, 'striker')                                          => 'fwd',
            default                                                                    => null,
        };
    }

    public function scopeActive($q)
    {
        return $q->where('active', true);
    }
}
