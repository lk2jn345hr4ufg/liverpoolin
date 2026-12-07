<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Player;
use App\Models\Post;
use App\Services\GeminiTranslator;
use Illuminate\Console\Command;
use Throwable;

/**
 * Переводит опубликованные новости и статьи на украинский и казахский.
 * Переводится только то, у чего перевода ещё нет или изменился русский текст.
 *
 *   php artisan content:translate              — до 10 материалов за запуск
 *   php artisan content:translate --limit=50
 *   php artisan content:translate --force      — перевести заново, даже если перевод свежий
 */
class TranslateContent extends Command
{
    protected $signature = 'content:translate {--limit=10} {--force}';
    protected $description = 'Translate published news and posts into Ukrainian and Kazakh with Gemini.';

    public function handle(): int
    {
        $locales = config('locales.translate_to', ['uk', 'kk']);
        $limit   = max(1, (int) $this->option('limit'));
        $force   = (bool) $this->option('force');

        try {
            $translator = new GeminiTranslator();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $done = 0;
        $failed = 0;

        // Свежие материалы — первыми.
        $queues = [
            [Article::class, Article::published()],
            [Post::class, Post::published()],
        ];

        foreach ($queues as [$class, $query]) {
            $fields = array_keys($class::TRANSLATABLE);

            foreach ($query->cursor() as $item) {
                if ($done + $failed >= $limit) {
                    break 2;
                }

                $need = $force
                    ? $locales
                    : array_values(array_filter($locales, fn ($l) => ! $item->hasFreshTranslation($l, $fields)));

                if (! $need) {
                    continue;
                }

                // Берём сырой русский текст (в обход аксессоров).
                $source = [];
                foreach ($class::TRANSLATABLE as $column => $key) {
                    $source[$key] = (string) $item->getRawOriginal($column);
                }

                $label = class_basename($class) . " #{$item->id}";
                $this->line("{$label} → " . implode(', ', $need));

                try {
                    $result = $translator->translate($source, $need);

                    foreach ($result as $locale => $values) {
                        $item->setTranslation($locale, $values, $fields);
                        // setTranslation сохраняет запись — обновляем исходник, чтобы следующий язык не затёр предыдущий.
                        $item->refresh();
                    }

                    $missing = array_diff($need, array_keys($result));
                    if ($missing) {
                        $this->warn('  неполный ответ для: ' . implode(', ', $missing));
                        $failed++;
                    } else {
                        $this->info('  ok');
                        $done++;
                    }
                } catch (Throwable $e) {
                    $this->error('  ' . $e->getMessage());
                    $failed++;
                }
            }
        }

        $this->info("Переведено: {$done}, с ошибками: {$failed}.");

        $this->translatePlayerNames($translator);

        return self::SUCCESS;
    }

    /** Имена игроков без украинского/казахского варианта — одним запросом. Ручные правки в админке не трогаются. */
    private function translatePlayerNames(GeminiTranslator $translator): void
    {
        $players = Player::query()
            ->where(fn ($q) => $q->whereNull('name_uk')->orWhereNull('name_kk'))
            ->limit(60)
            ->get();

        if ($players->isEmpty()) {
            return;
        }

        $this->line("Имена игроков: {$players->count()}");

        try {
            $names = $translator->translateNames(
                $players->mapWithKeys(fn ($p) => [$p->id => ['name' => $p->name, 'name_ru' => $p->name_ru]])->all()
            );
        } catch (Throwable $e) {
            $this->error('  ' . $e->getMessage());
            return;
        }

        foreach ($players as $p) {
            $n = $names[$p->id] ?? null;
            if (! $n) {
                continue;
            }
            $p->forceFill([
                'name_uk' => $p->name_uk ?: $n['uk'],
                'name_kk' => $p->name_kk ?: $n['kk'],
            ])->saveQuietly();
        }

        $this->info('  ok');
    }
}
