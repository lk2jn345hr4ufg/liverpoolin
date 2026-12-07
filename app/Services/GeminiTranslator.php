<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Переводит готовые (уже отредактированные) русские тексты на украинский и казахский
 * через Gemini. Ключ и модель — те же, что у GeminiEditor (Админка → Настройки).
 */
class GeminiTranslator
{
    private const NAMES = [
        'uk' => 'украинский (українська мова)',
        'kk' => 'казахский (қазақ тілі, кириллица)',
    ];

    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->apiKey = $this->readKey(Setting::get('gemini_api_key'))
            ?: (string) config('services.gemini.key');

        $this->model = Setting::get('gemini_model')
            ?: config('services.gemini.model', 'gemini-3.5-flash-lite');

        if ($this->apiKey === '') {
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
            return $stored;
        }
    }

    /**
     * @param  array<string,string>  $fields   ['title' => '...', 'content' => '...']
     * @param  string[]              $locales  ['uk', 'kk']
     * @return array<string, array<string,string>>  ['uk' => ['title' => ..., ...], 'kk' => [...]]
     */
    public function translate(array $fields, array $locales): array
    {
        $fields  = array_filter($fields, fn ($v) => filled($v));
        $locales = array_values(array_intersect($locales, array_keys(self::NAMES)));

        if (! $fields || ! $locales) {
            return [];
        }

        $langList = implode("\n", array_map(fn ($l) => "- \"$l\": " . self::NAMES[$l], $locales));
        $keys     = implode(', ', array_map(fn ($k) => "\"$k\"", array_keys($fields)));
        $example  = json_encode(
            array_fill_keys($locales, array_fill_keys(array_keys($fields), '...')),
            JSON_UNESCAPED_UNICODE
        );

        $prompt = <<<TXT
Ты — профессиональный переводчик футбольных новостей. Переведи текст о ФК «Ливерпуль» с русского на языки:
{$langList}

Правила:
- Переводи смысл естественно, как написал бы носитель языка для спортивного сайта. Ничего не добавляй и не сокращай.
- Имена игроков, тренеров и клубов пиши так, как принято в спортивных СМИ на этом языке.
- HTML-теги, ссылки, переносы строк и абзацы сохраняй точно как в оригинале; переводи только текст.
- Числа, счёт, даты и суммы не меняй.

Верни СТРОГО JSON без markdown, с ключами {$keys} для каждого языка:
{$example}

--- ТЕКСТ (JSON) ---
TXT;

        $prompt .= "\n" . json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            $this->model
        );

        $response = Http::timeout(120)
            ->retry(2, 2000)
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post($endpoint, [
                'contents' => [[
                    'role'  => 'user',
                    'parts' => [['text' => $prompt]],
                ]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature'      => 0.2,
                ],
            ]);

        if ($response->failed()) {
            Log::error('Gemini translate error', ['body' => $response->body()]);
            throw new RuntimeException('Gemini API request failed: ' . $response->status());
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $text = trim(preg_replace(['/^```(?:json)?/i', '/```$/'], '', trim($text)));
        $data = json_decode($text, true);

        if (! is_array($data)) {
            throw new RuntimeException('Gemini returned invalid JSON for translation.');
        }

        $out = [];
        foreach ($locales as $l) {
            $row = [];
            foreach (array_keys($fields) as $k) {
                $v = $data[$l][$k] ?? null;
                if (is_string($v) && trim($v) !== '') {
                    $row[$k] = trim($v);
                }
            }
            // Сохраняем только полный перевод: половинчатый хуже оригинала.
            if (count($row) === count($fields)) {
                $out[$l] = $row;
            }
        }

        return $out;
    }

    /**
     * Имена игроков и тренеров на украинском и казахском — одним запросом.
     *
     * @param  array<int, array{name:string, name_ru:?string}>  $people  [id => [...]]
     * @return array<int, array{uk:?string, kk:?string}>
     */
    public function translateNames(array $people): array
    {
        if (! $people) {
            return [];
        }

        $list = json_encode($people, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $prompt = <<<TXT
Это футболисты и тренеры ФК «Ливерпуль»: id → имя в оригинале (name) и по-русски (name_ru, если есть).
Для каждого верни имя так, как его пишут спортивные СМИ:
- "uk" — по-украински (кириллица, украинская транслитерация),
- "kk" — по-казахски (кириллица).
Верни СТРОГО JSON без markdown: {"<id>": {"uk": "...", "kk": "..."}, ...}

{$list}
TXT;

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            $this->model
        );

        $response = Http::timeout(90)
            ->retry(2, 2000)
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post($endpoint, [
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.1],
            ]);

        if ($response->failed()) {
            Log::error('Gemini names error', ['body' => $response->body()]);
            throw new RuntimeException('Gemini API request failed: ' . $response->status());
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $data = json_decode(trim(preg_replace(['/^```(?:json)?/i', '/```$/'], '', trim($text))), true);

        if (! is_array($data)) {
            throw new RuntimeException('Gemini returned invalid JSON for names.');
        }

        $out = [];
        foreach ($people as $id => $_) {
            $row = $data[$id] ?? $data[(string) $id] ?? null;
            if (is_array($row)) {
                $out[$id] = [
                    'uk' => is_string($row['uk'] ?? null) && trim($row['uk']) !== '' ? trim($row['uk']) : null,
                    'kk' => is_string($row['kk'] ?? null) && trim($row['kk']) !== '' ? trim($row['kk']) : null,
                ];
            }
        }

        return $out;
    }
}
