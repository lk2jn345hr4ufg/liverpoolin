<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Setting;
use App\Support\Loc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class ContactController extends Controller
{
    public function show()
    {
        return view('public.contact', [
            'metaTitle'       => __('site.contact.meta_title'),
            'metaDescription' => __('site.contact.meta_desc'),
            'startedAt'       => encrypt(now()->timestamp),
        ]);
    }

    public function send(Request $request)
    {
        // Ловушка для ботов: скрытое поле должно остаться пустым,
        // а форма — заполняться не быстрее чем за 3 секунды.
        $tooFast = true;
        try {
            $tooFast = now()->timestamp - (int) decrypt($request->input('t')) < 3;
        } catch (\Throwable $e) {
        }

        if (filled($request->input('website')) || $tooFast) {
            // Боту делаем вид, что всё отправлено.
            return redirect()->to(Loc::route('contact'))->with('contact_ok', true);
        }

        $key = 'contact:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withInput()->withErrors(['message' => __('site.contact.too_many')]);
        }

        $data = $request->validate([
            'name'    => 'required|string|max:120',
            'email'   => 'required|email:rfc|max:190',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|min:10|max:5000',
        ], [
            'required' => __('site.contact.err_required'),
            'email'    => __('site.contact.err_email'),
            'min'      => __('site.contact.err_min'),
            'max'      => __('site.contact.err_max'),
        ], [
            'name'    => __('site.contact.name'),
            'email'   => __('site.contact.email'),
            'subject' => __('site.contact.subject'),
            'message' => __('site.contact.message'),
        ]);

        RateLimiter::hit($key, 3600); // не больше 5 сообщений в час с одного IP

        $msg = ContactMessage::create($data + [
            'locale'     => app()->getLocale(),
            'ip'         => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 300),
        ]);

        $this->notify($msg);

        return redirect()->to(Loc::route('contact'))->with('contact_ok', true);
    }

    /** Письмо администратору. Если почта на сервере не настроена — просто пишем в лог, сообщение всё равно в админке. */
    private function notify(ContactMessage $msg): void
    {
        $to = Setting::get('contact_email') ?: config('mail.from.address');

        if (blank($to) || str_contains((string) $to, 'example.com')) {
            return;
        }

        try {
            Mail::raw(
                "Новое сообщение с LiverpoolIn ({$msg->locale})\n\n"
                . "Имя: {$msg->name}\nEmail: {$msg->email}\nТема: " . ($msg->subject ?: '—') . "\n\n"
                . $msg->message . "\n\n— \nАдминка: " . route('admin.messages.show', $msg),
                function ($m) use ($msg, $to) {
                    $m->to($to)
                      ->replyTo($msg->email, $msg->name)
                      ->subject('LiverpoolIn: ' . ($msg->subject ?: 'сообщение с сайта'));
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Contact mail not sent: ' . $e->getMessage());
        }
    }
}
