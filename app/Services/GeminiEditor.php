<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Wraps the Google Gemini "generateContent" REST API.
 *
 * The model rewrites the article AND picks the most relevant category in a
 * single call — classification costs nothing extra this way. The returned
 * slug is validated against the categories table; an unknown or missing
 * slug simply yields a null category rather than an error.
 */
class GeminiEditor
{
    public function __construct(
        private ?string $apiKey = null,
        private ?string $model = null,
    ) {
        $this->apiKey = $apiKey
            ?: $this->readKey(Setting::get('gemini_api_key'))
            ?: config('services.gemini.key');

        $this->model = $model
            ?: Setting::get('gemini_model')
            ?: config('services.gemini.model', 'gemini-3.5-flash-lite');

        if (empty($this->apiKey)) {
            throw new RuntimeException('Gemini API key is not set. Add it in Admin → Settings.');
        }
    }

    private function readKey(?string $stored): ?string
    {
        if (blank($stored)) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException $e) {
            return $stored; // legacy plaintext
        }
    }

    /** Названия языков для промпта перевода. */
    private const LANG_NAMES = [
        'uk' => 'украинский (українська мова)',
        'kk' => 'казахский (қазақ тілі, кириллица)',
    ];

    /**
     * Языки, на которые переводить сразу при рерайте (Админка → Настройки).
     * По умолчанию — все из config/locales.php → translate_to.
     */
    public static function translateOnEditLocales(): array
    {
        if ((string) Setting::get('translate_on_edit', '1') !== '1') {
            return [];
        }

        return array_values(array_intersect(
            config('locales.translate_to', ['uk', 'kk']),
            array_keys(self::LANG_NAMES)
        ));
    }

    /**
     * @param  string[]  $translateTo  языки, на которые сразу перевести переписанный текст (uk, kk)
     * @return array{title:string, content:string, category_id:?int, translations: array<string, array{title:string, content:string}>}
     */
    public function edit(string $sourceTitle, string $sourceBody, ?array $translateTo = null): array
    {
        $translateTo ??= self::translateOnEditLocales();

        $prompt = Setting::get('edit_prompt', 'Rewrite the following news in your own words.');

        // Append the category instruction. Kept out of the editable prompt so
        // the admin can't accidentally break classification while tweaking tone.
        $categories = Category::promptList();

        $categoryInstruction = $categories === '' ? '' : <<<TXT


--- КАТЕГОРИИ ---
Выбери ОДНУ наиболее подходящую категорию из списка ниже и верни её slug в поле "category".
{$categories}
TXT;

        // Переводы — в том же запросе: переводится уже готовый (переписанный) русский текст.
        $translateTo = array_values(array_intersect($translateTo, array_keys(self::LANG_NAMES)));
        $translationInstruction = '';
        $format = ['title' => '...', 'content' => '...'];
        if ($categories !== '') {
            $format['category'] = 'slug-из-списка';
        }

        if ($translateTo) {
            $langs = implode("\n", array_map(fn ($l) => "- \"$l\": " . self::LANG_NAMES[$l], $translateTo));
            $translationInstruction = <<<TXT


--- ПЕРЕВОДЫ ---
После того как напишешь русскую версию (title, content), переведи ИМЕННО ЕЁ на языки:
{$langs}
Переводи естественно, как для спортивного сайта на этом языке: ничего не добавляй и не сокращай,
имена игроков и клубов — как принято в СМИ на этом языке, абзацы и разметку сохраняй, числа и счёт не меняй.
Положи переводы в поле "translations".
TXT;
            $format['translations'] = array_fill_keys($translateTo, ['title' => '...', 'content' => '...']);
        }

        $formatInstruction = "\n\nФормат ответа — СТРОГО JSON без markdown:\n"
            . json_encode($format, JSON_UNESCAPED_UNICODE);

        $userContent = $prompt
            . "\n\n--- SOURCE TITLE ---\n" . $sourceTitle
            . "\n\n--- SOURCE BODY ---\n" . $sourceBody
            . $categoryInstruction
            . $translationInstruction
            . $formatInstruction;

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            $this->model
        );

        $response = Http::timeout($translateTo ? 150 : 60)
            ->retry(2, 3000)
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post($endpoint, [
                'contents' => [[
                    'role'  => 'user',
                    'parts' => [['text' => $userContent]],
                ]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if ($response->failed()) {
            Log::error('Gemini API error', ['body' => $response->body()]);
            throw new RuntimeException('Gemini API request failed: ' . $response->status());
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (empty($text)) {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return $this->parse($text, $sourceTitle, $translateTo);
    }

    private function parse(string $text, string $fallbackTitle, array $translateTo = []): array
    {
        $clean = trim($text);
        $clean = preg_replace('/^```(?:json)?/i', '', $clean);
        $clean = preg_replace('/```$/', '', trim($clean));

        $data = json_decode(trim($clean), true);

        if (is_array($data) && ! empty($data['content'])) {
            return [
                'title'       => trim($data['title'] ?? $fallbackTitle),
                'content'     => trim($data['content']),
                'category_id' => $this->resolveCategory($data['category'] ?? null),
                'translations' => $this->parseTranslations($data['translations'] ?? null, $translateTo),
            ];
        }

        return [
            'title'       => $fallbackTitle,
            'content'     => trim($text),
            'category_id' => null,
            'translations' => [],
        ];
    }

    /** Берём только полные переводы (и заголовок, и текст). Недостающие языки потом доделает content:translate. */
    private function parseTranslations(mixed $raw, array $translateTo): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($translateTo as $l) {
            $title   = $raw[$l]['title'] ?? null;
            $content = $raw[$l]['content'] ?? null;

            if (is_string($title) && is_string($content) && trim($title) !== '' && trim($content) !== '') {
                $out[$l] = ['title' => trim($title), 'content' => trim($content)];
            }
        }

        return $out;
    }

    /**
     * Map the AI's slug to a real category id. Tolerates the model returning
     * the display name instead of the slug. Unknown values -> null.
     */
    private function resolveCategory(?string $value): ?int
    {
        if (blank($value)) {
            return null;
        }

        $value = trim($value);

        $category = Category::where('slug', $value)->first()
            ?? Category::where('name', $value)->first();

        if (! $category) {
            Log::info('Gemini returned an unknown category', ['value' => $value]);
        }

        return $category?->id;
    }
}
