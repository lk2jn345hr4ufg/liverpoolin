<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\GeminiBusyException;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Post;
use App\Services\GeminiTranslator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Переводы новостей и статей (uk / kk) в админке:
 *  — общий список со статусами,
 *  — ручная правка перевода,
 *  — перевод одного материала через Gemini,
 *  — пакетный перевод (то же, что делает расписание).
 */
class TranslationController extends Controller
{
    /** Тип в URL → модель. */
    private const TYPES = [
        'article' => Article::class,
        'post'    => Post::class,
    ];

    /** Подписи полей для формы. */
    private const LABELS = [
        'title'   => 'Заголовок',
        'content' => 'Текст',
        'excerpt' => 'Краткое описание',
        'body'    => 'Текст статьи',
    ];

    public function index(Request $request)
    {
        $type   = in_array($request->query('type'), ['article', 'post'], true) ? $request->query('type') : 'all';
        $status = in_array($request->query('status'), ['todo', 'none', 'stale', 'fresh'], true) ? $request->query('status') : 'all';
        $locales = $this->locales();

        $rows = collect();

        foreach (self::TYPES as $key => $class) {
            if ($type !== 'all' && $type !== $key) {
                continue;
            }

            $fields = array_keys($class::TRANSLATABLE);

            $class::published()->limit(300)->get()->each(function ($item) use (&$rows, $key, $fields, $locales) {
                $st = [];
                foreach ($locales as $l) {
                    $st[$l] = $item->translationStatus($l, $fields);
                }

                $rows->push([
                    'type'   => $key,
                    'item'   => $item,
                    'title'  => $this->sourceTitle($item),
                    'date'   => $item->published_at,
                    'status' => $st,
                ]);
            });
        }

        // Сводка до фильтра по статусу.
        $summary = ['fresh' => 0, 'stale' => 0, 'none' => 0];
        foreach ($rows as $r) {
            foreach ($r['status'] as $s) {
                $summary[$s]++;
            }
        }

        $rows = $rows->filter(function ($r) use ($status) {
            return match ($status) {
                'todo'  => (bool) array_diff($r['status'], ['fresh']),
                'none', 'stale', 'fresh' => in_array($status, $r['status'], true),
                default => true,
            };
        })->sortByDesc(fn ($r) => $r['date']?->timestamp ?? 0)->values();

        return view('admin.translations', compact('rows', 'type', 'status', 'locales', 'summary'));
    }

    public function edit(string $type, int $id)
    {
        $item   = $this->find($type, $id);
        $class  = self::TYPES[$type];
        $fields = array_keys($class::TRANSLATABLE);

        // Исходник (русский) — сырые значения из БД.
        $source = [];
        foreach ($class::TRANSLATABLE as $column => $key) {
            $source[$key] = (string) $item->getRawOriginal($column);
        }

        $locales = [];
        foreach ($this->locales() as $l) {
            $locales[$l] = [
                'name'   => config("locales.supported.$l.name", $l),
                'label'  => config("locales.supported.$l.label", strtoupper($l)),
                'status' => $item->translationStatus($l, $fields),
                'manual' => $item->isManualTranslation($l),
                'values' => $item->getTranslation($l),
            ];
        }

        return view('admin.translation_edit', [
            'type'     => $type,
            'item'     => $item,
            'source'   => $source,
            'locales'  => $locales,
            'labels'   => self::LABELS,
            'html'     => $type === 'post' ? ['body'] : [],
            'editUrl'  => $type === 'post' ? route('admin.posts.edit', $item) : route('admin.articles.edit', $item),
            'publicUrl'=> fn ($l) => $item->status === 'published'
                ? \App\Support\Loc::route($type === 'post' ? 'posts.show' : 'article.show', $item, $l)
                : null,
        ]);
    }

    /** Ручное сохранение перевода. Пустые поля = удалить перевод на этот язык. */
    public function update(Request $request, string $type, int $id, string $locale)
    {
        $item   = $this->find($type, $id);
        $this->checkLocale($locale);
        $class  = self::TYPES[$type];
        $fields = array_keys($class::TRANSLATABLE);
        $keys   = array_values($class::TRANSLATABLE);

        $rules = [];
        foreach ($keys as $k) {
            $rules[$k] = 'nullable|string|max:' . ($k === 'title' ? 500 : 200000);
        }
        $data = $request->validate($rules);

        $values = array_filter(array_map(fn ($v) => trim((string) $v), array_intersect_key($data, array_flip($keys))), 'filled');

        if (! $values) {
            $item->forgetTranslation($locale);

            return back()->with('ok', 'Перевод (' . strtoupper($locale) . ') удалён. Автоперевод по расписанию создаст его заново в течение ~15 минут.');
        }

        $item->setTranslation($locale, $values, $fields, manual: true);

        $missing = array_diff($keys, array_keys($values));

        return back()->with('ok', 'Перевод (' . strtoupper($locale) . ') сохранён.'
            . ($missing ? ' Пустые поля (' . implode(', ', $missing) . ') на сайте будут показаны по-русски.' : ''));
    }

    /** Перевод одного материала через Gemini: на выбранный язык или на все. */
    public function auto(Request $request, string $type, int $id)
    {
        @set_time_limit(240);

        $item    = $this->find($type, $id);
        $class   = self::TYPES[$type];
        $fields  = array_keys($class::TRANSLATABLE);
        $locales = $this->locales();

        $only = $request->input('locale');
        if ($only) {
            $this->checkLocale($only);
            $locales = [$only];
        }

        $source = [];
        foreach ($class::TRANSLATABLE as $column => $key) {
            $source[$key] = (string) $item->getRawOriginal($column);
        }

        if (! array_filter($source, 'filled')) {
            return back()->with('error', 'Нет русского текста для перевода — сначала обработайте или заполните материал.');
        }

        try {
            $result = (new GeminiTranslator())->translate($source, $locales);
        } catch (GeminiBusyException $e) {
            return back()->with('error', $e->getMessage() . ' Попробуйте через пару минут.');
        } catch (Throwable $e) {
            return back()->with('error', 'Ошибка перевода: ' . $e->getMessage());
        }

        foreach ($result as $l => $values) {
            $item->setTranslation($l, $values, $fields);
            $item->refresh();
        }

        $done    = array_keys($result);
        $missing = array_diff($locales, $done);

        if (! $done) {
            return back()->with('error', 'Gemini вернул неполный перевод. Попробуйте ещё раз.');
        }

        // Кнопка в списке новостей: после всех переводов — сразу опубликовать.
        $published = $request->boolean('publish')
            && $item instanceof Article
            && $item->refresh()->publishIfFullyTranslated();

        return back()->with('ok', 'Переведено через Gemini: ' . strtoupper(implode(', ', $done)) . '.'
            . ($missing ? ' Не удалось: ' . strtoupper(implode(', ', $missing)) . '.' : '')
            . ($published ? ' ✅ Опубликовано.' : ''));
    }

    public function destroy(string $type, int $id, string $locale)
    {
        $item = $this->find($type, $id);
        $this->checkLocale($locale);
        $item->forgetTranslation($locale);

        return back()->with('ok', 'Перевод (' . strtoupper($locale) . ') удалён. Автоперевод по расписанию создаст его заново в течение ~15 минут.');
    }

    /** Пакетный перевод — до 5 материалов за нажатие (чтобы страница не упала по таймауту). */
    public function runBatch()
    {
        @set_time_limit(600);

        Artisan::call('content:translate', ['--limit' => 5]);

        $out = trim(Artisan::output());
        $last = collect(explode("\n", $out))->filter()->last();

        return back()->with(str_contains($out, 'Gemini зайнят') ? 'error' : 'ok', 'Пакетный перевод: ' . ($last ?: 'готово.'));
    }

    // ---------------------------------------------------------------

    private function find(string $type, int $id): Model
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type]::findOrFail($id);
    }

    private function locales(): array
    {
        return config('locales.translate_to', ['uk', 'kk']);
    }

    private function checkLocale(string $locale): void
    {
        abort_unless(in_array($locale, $this->locales(), true), 404);
    }

    private function sourceTitle(Model $item): string
    {
        return (string) ($item instanceof Article
            ? ($item->getRawOriginal('edited_title') ?: $item->getRawOriginal('original_title'))
            : $item->getRawOriginal('title'));
    }
}
