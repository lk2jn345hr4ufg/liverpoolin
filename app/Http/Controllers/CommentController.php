<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class CommentController extends Controller
{
    private const TYPES = ['article' => Article::class, 'post' => Post::class];

    public function store(Request $request, string $type, int $id)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $item = self::TYPES[$type]::findOrFail($id);
        abort_unless($item->status === 'published', 404);

        $back = url()->previous() ?: '/';
        $back = strtok($back, '#') . '#comments';

        if (! self::enabled()) {
            return redirect()->to($back);
        }

        // Ловушки для ботов: скрытое поле + форма заполнена быстрее 3 секунд.
        $tooFast = true;
        try {
            $tooFast = now()->timestamp - (int) decrypt($request->input('t')) < 3;
        } catch (\Throwable $e) {
        }
        if (filled($request->input('website')) || $tooFast) {
            return redirect()->to($back)->with('comment_ok', 'pending');
        }

        $key = 'comment:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            return redirect()->to($back)->withInput()->withErrors(['body' => __('site.comments.too_many')]);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name'      => 'required|string|max:80',
            'email'     => 'nullable|email:rfc|max:190',
            'body'      => 'required|string|min:2|max:3000',
            'parent_id' => 'nullable|integer',
        ], [
            'required' => __('site.comments.err_required'),
            'email'    => __('site.comments.err_email'),
            'min'      => __('site.comments.err_min'),
            'max'      => __('site.comments.err_max'),
        ], [
            'name'  => __('site.comments.name'),
            'email' => __('site.comments.email'),
            'body'  => __('site.comments.body'),
        ]);

        // При ошибке — обратно к форме (якорь #comment-form), а не в начало страницы.
        if ($validator->fails()) {
            return redirect()->to(strtok($back, '#') . '#comment-form')->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        RateLimiter::hit($key, 600); // до 6 комментариев за 10 минут с одного IP

        // Ответ — только на одобренный комментарий этого же материала, один уровень вложенности.
        $parentId = null;
        if (! empty($data['parent_id'])) {
            $parent = $item->comments()->approved()->find($data['parent_id']);
            $parentId = $parent ? ($parent->parent_id ?: $parent->id) : null;
        }

        $body = trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $data['body'])));
        $email = isset($data['email']) ? mb_strtolower(trim($data['email'])) : null;

        $status = $this->decideStatus($body, $email);

        $comment = $item->comments()->create([
            'parent_id'   => $parentId,
            'name'        => trim($data['name']),
            'email'       => $email,
            'body'        => $body,
            'status'      => $status,
            'locale'      => app()->getLocale(),
            'ip'          => $request->ip(),
            'user_agent'  => mb_substr((string) $request->userAgent(), 0, 300),
            'approved_at' => $status === 'approved' ? now() : null,
        ]);

        // Запоминаем имя/email, чтобы не вводить заново (1 год).
        Cookie::queue('c_name', $comment->name, 525600);
        if ($email) {
            Cookie::queue('c_email', $email, 525600);
        }

        if ($status !== 'spam') {
            $this->notify($comment);
        }

        $to = $status === 'approved' ? strtok($back, '#') . '#comment-' . $comment->id : $back;

        return redirect()->to($to)->with('comment_ok', $status === 'approved' ? 'approved' : 'pending');
    }

    /** Комментарии включены (Админка → Настройки). */
    public static function enabled(): bool
    {
        return (string) Setting::get('comments_enabled', '1') === '1';
    }

    /**
     * pending — по умолчанию;
     * spam    — много ссылок или стоп-слова;
     * approved — постоянный автор: с этим email уже есть одобренный комментарий (если включено в настройках).
     */
    private function decideStatus(string $body, ?string $email): string
    {
        $links = preg_match_all('~https?://|www\.~i', $body);
        if ($links > 2) {
            return 'spam';
        }

        $stop = array_filter(array_map('trim', explode(',', mb_strtolower((string) Setting::get('comments_stopwords', '')))));
        $lower = mb_strtolower($body);
        foreach ($stop as $w) {
            if ($w !== '' && str_contains($lower, $w)) {
                return 'spam';
            }
        }

        if ($links === 0 && $email
            && (string) Setting::get('comments_trust_returning', '1') === '1'
            && Comment::approved()->where('email', $email)->where('is_admin', false)->exists()) {
            return 'approved';
        }

        return 'pending';
    }

    private function notify(Comment $c): void
    {
        if ((string) Setting::get('comments_notify', '1') !== '1') {
            return;
        }

        $to = Setting::get('contact_email') ?: config('mail.from.address');
        if (blank($to) || str_contains((string) $to, 'example.com')) {
            return;
        }

        try {
            Mail::raw(
                ($c->status === 'approved' ? "Новый комментарий (опубликован автоматически)" : "Новый комментарий ждёт модерации")
                . "\n\nК материалу: " . $c->targetTitle()
                . "\nОт: {$c->name}" . ($c->email ? " <{$c->email}>" : '') . " · язык: {$c->locale}\n\n"
                . $c->body
                . "\n\n— \nМодерация: " . route('admin.comments', ['status' => 'pending']),
                fn ($m) => $m->to($to)->subject('LiverpoolIn: комментарий от ' . $c->name)
            );
        } catch (\Throwable $e) {
            Log::warning('Comment mail not sent: ' . $e->getMessage());
        }
    }
}
