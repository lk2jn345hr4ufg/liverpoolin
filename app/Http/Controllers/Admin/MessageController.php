<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('f') === 'unread' ? 'unread' : 'all';

        $messages = ContactMessage::query()
            ->when($filter === 'unread', fn ($q) => $q->unread())
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.messages', [
            'messages' => $messages,
            'filter'   => $filter,
            'unread'   => ContactMessage::unread()->count(),
            'total'    => ContactMessage::count(),
        ]);
    }

    public function show(ContactMessage $message)
    {
        if (! $message->read_at) {
            $message->forceFill(['read_at' => now()])->save();
        }

        return view('admin.message_show', compact('message'));
    }

    public function toggleRead(ContactMessage $message)
    {
        $message->forceFill(['read_at' => $message->read_at ? null : now()])->save();

        return back()->with('ok', $message->read_at ? 'Отмечено как прочитанное.' : 'Отмечено как непрочитанное.');
    }

    public function readAll()
    {
        ContactMessage::unread()->update(['read_at' => now()]);

        return back()->with('ok', 'Все сообщения отмечены как прочитанные.');
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return redirect()->route('admin.messages')->with('ok', 'Сообщение удалено.');
    }
}
