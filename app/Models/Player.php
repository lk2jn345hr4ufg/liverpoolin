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

    public function displayName(): string
    {
        return $this->name_ru ?: $this->name;
    }

    /** Возраст: по дате рождения, если она есть, иначе значение из API. */
    public function currentAge(): ?int
    {
        return $this->date_of_birth ? $this->date_of_birth->age : $this->age;
    }

    public function nationalityRu(): ?string
    {
        if (blank($this->nationality)) {
            return null;
        }

        return config("players.countries.{$this->nationality}") ?? $this->nationality;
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
