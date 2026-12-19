<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $status = array_key_exists($status, Comment::STATUSES) || $status === 'all' ? $status : 'pending';
        $q = trim((string) $request->query('q', ''));

        $comments = Comment::query()
            ->with(['commentable', 'parent'])
            ->when($status !== 'all', fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('body', 'like', "%$q%")
                ->orWhere('name', 'like', "%$q%")
                ->orWhere('email', 'like', "%$q%")
                ->orWhere('ip', $q)))
            ->latest()
            ->paginate(40)
            ->withQueryString();

        $counts = Comment::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.comments', compact('comments', 'status', 'counts', 'q'));
    }

    public function approve(Comment $comment)
    {
        $comment->approve();

        return back()->with('ok', 'Комментарий одобрен и опубликован.');
    }

    public function spam(Comment $comment)
    {
        $comment->forceFill(['status' => 'spam'])->save();

        return back()->with('ok', 'Отмечено как спам.');
    }

    public function unapprove(Comment $comment)
    {
        $comment->forceFill(['status' => 'pending'])->save();

        return back()->with('ok', 'Комментарий скрыт (возвращён на модерацию).');
    }

    public function update(Request $request, Comment $comment)
    {
        $data = $request->validate(['body' => 'required|string|max:3000', 'name' => 'required|string|max:80']);
        $comment->update($data);

        return back()->with('ok', 'Комментарий изменён.');
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return back()->with('ok', 'Комментарий удалён.');
    }

    /** Ответ от редакции: публикуется сразу, помечается «Редакция». */
    public function reply(Request $request, Comment $comment)
    {
        $data = $request->validate(['body' => 'required|string|max:3000']);

        if ($comment->status !== 'approved') {
            $comment->approve(); // отвечаем — значит, комментарий нормальный
        }

        $comment->commentable->comments()->create([
            'parent_id'   => $comment->parent_id ?: $comment->id,
            'name'        => 'LiverpoolIn',
            'email'       => null,
            'body'        => trim($data['body']),
            'status'      => 'approved',
            'is_admin'    => true,
            'locale'      => $comment->locale,
            'approved_at' => now(),
        ]);

        return back()->with('ok', 'Ответ опубликован.');
    }

    /** Массовые действия над отмеченными. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids'    => 'required|array',
            'ids.*'  => 'integer',
            'action' => 'required|in:approve,spam,delete',
        ]);

        $items = Comment::whereIn('id', $data['ids'])->get();

        foreach ($items as $c) {
            match ($data['action']) {
                'approve' => $c->approve(),
                'spam'    => $c->forceFill(['status' => 'spam'])->save(),
                'delete'  => $c->delete(),
            };
        }

        $label = ['approve' => 'одобрено', 'spam' => 'в спам', 'delete' => 'удалено'][$data['action']];

        return back()->with('ok', "Готово: {$items->count()} — {$label}.");
    }

    /** Очистить спам целиком. */
    public function purgeSpam()
    {
        $n = Comment::where('status', 'spam')->delete();

        return back()->with('ok', "Удалено спам-комментариев: {$n}.");
    }
}
