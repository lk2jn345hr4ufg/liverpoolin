@extends('layouts.admin')
@section('title', 'Комментарии')

@section('content')
    <style>
        .cbox{border:1px solid var(--line);border-radius:8px;padding:12px 14px;margin-bottom:10px;background:#fff}
        .cbox.pending{border-left:4px solid #f59e0b}
        .cbox.approved{border-left:4px solid #16a34a}
        .cbox.spam{border-left:4px solid #9ca3af;opacity:.8}
        .cbox .hd{display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:13px;color:#777}
        .cbox .hd b{color:#222;font-size:14px}
        .cbox .tx{white-space:pre-line;margin:8px 0;font-size:14.5px;line-height:1.55;overflow-wrap:anywhere}
        .cbox .to{font-size:12.5px;color:#777}
        .cbox .to a{color:inherit}
        .cbox .acts{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;align-items:center}
        .cbox .acts .btn{padding:4px 10px;font-size:12.5px}
        .cbox details{margin-top:8px}
        .cbox details summary{cursor:pointer;font-size:12.5px;color:#c8102e;font-weight:700}
        .cbox textarea{min-height:70px;margin-top:6px}
        .pill{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px}
        .pill.pending{background:#fef3c7;color:#92400e} .pill.approved{background:#dcfce7;color:#166534} .pill.spam{background:#eee;color:#666}
        .pill.ed{background:#c8102e;color:#fff}
        .parentq{font-size:12.5px;color:#777;border-left:3px solid #ddd;padding-left:8px;margin-top:6px}
    </style>

    <div class="topbar">
        <h1>Комментарии</h1>
        @if(($counts['spam'] ?? 0) > 0)
            <form class="inline" method="post" action="{{ route('admin.comments.purgeSpam') }}"
                  onsubmit="return confirm('Удалить все {{ $counts['spam'] }} спам-комментариев навсегда?')">@csrf
                <button class="btn danger">🗑 Очистить спам ({{ $counts['spam'] }})</button>
            </form>
        @endif
    </div>

    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;align-items:center">
        @foreach(['pending' => 'На модерации', 'approved' => 'Одобренные', 'spam' => 'Спам', 'all' => 'Все'] as $k => $label)
            <a class="btn {{ $status === $k ? 'primary' : 'ghost' }}" href="{{ route('admin.comments', array_filter(['status' => $k, 'q' => $q])) }}">
                {{ $label }} @if($k !== 'all')({{ $counts[$k] ?? 0 }})@endif
            </a>
        @endforeach
        <form method="get" action="{{ route('admin.comments') }}" style="margin-left:auto;display:flex;gap:6px">
            <input type="hidden" name="status" value="{{ $status }}">
            <input name="q" value="{{ $q }}" placeholder="Текст, имя, email или IP" style="width:220px">
            <button class="btn ghost">Найти</button>
        </form>
    </div>

    <form id="bulk" method="post" action="{{ route('admin.comments.bulk') }}">@csrf</form>

    @if($comments->count())
        <div class="card" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:10px 14px">
            <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:600">
                <input type="checkbox" style="width:auto" onclick="document.querySelectorAll('.cchk').forEach(c => c.checked = this.checked)"> выбрать все
            </label>
            <select name="action" form="bulk" style="width:auto">
                <option value="approve">Одобрить</option>
                <option value="spam">В спам</option>
                <option value="delete">Удалить</option>
            </select>
            <button class="btn ghost" form="bulk" onclick="return document.querySelectorAll('.cchk:checked').length > 0 || (alert('Отметьте комментарии'), false)">Применить к отмеченным</button>
        </div>
    @endif

    @forelse($comments as $c)
        <div class="cbox {{ $c->status }}">
            <div class="hd">
                <input type="checkbox" class="cchk" name="ids[]" value="{{ $c->id }}" form="bulk" style="width:auto">
                <b>{{ $c->name }}</b>
                @if($c->is_admin)<span class="pill ed">Редакция</span>@endif
                <span class="pill {{ $c->status }}">{{ \App\Models\Comment::STATUSES[$c->status] ?? $c->status }}</span>
                @if($c->email)<a href="mailto:{{ $c->email }}">{{ $c->email }}</a>@endif
                <span>{{ $c->created_at->isoFormat('D MMM YYYY, HH:mm') }}</span>
                <span>{{ strtoupper($c->locale) }}</span>
                @if($c->ip)<a href="{{ route('admin.comments', ['status' => 'all', 'q' => $c->ip]) }}" title="Все комментарии с этого IP">IP {{ $c->ip }}</a>@endif
            </div>

            <div class="to">
                {{ $c->commentable instanceof \App\Models\Post ? 'Статья' : 'Новость' }}:
                @if($url = $c->publicUrl())
                    <a href="{{ $url }}" target="_blank">{{ \Illuminate\Support\Str::limit($c->targetTitle(), 90) }} ↗</a>
                @else
                    {{ \Illuminate\Support\Str::limit($c->targetTitle(), 90) }}
                @endif
            </div>

            @if($c->parent)
                <div class="parentq">↩ в ответ {{ $c->parent->name }}: «{{ \Illuminate\Support\Str::limit($c->parent->body, 120) }}»</div>
            @endif

            <div class="tx">{{ $c->body }}</div>

            <div class="acts">
                @if($c->status !== 'approved')
                    <form class="inline" method="post" action="{{ route('admin.comments.approve', $c) }}">@csrf
                        <button class="btn primary">✓ Одобрить</button>
                    </form>
                @else
                    <form class="inline" method="post" action="{{ route('admin.comments.unapprove', $c) }}">@csrf
                        <button class="btn ghost">Скрыть</button>
                    </form>
                @endif
                @if($c->status !== 'spam')
                    <form class="inline" method="post" action="{{ route('admin.comments.spam', $c) }}">@csrf
                        <button class="btn ghost">🚫 Спам</button>
                    </form>
                @endif
                <form class="inline" method="post" action="{{ route('admin.comments.destroy', $c) }}"
                      onsubmit="return confirm('Удалить комментарий{{ $c->parent_id ? '' : ' вместе с ответами' }}?')">@csrf @method('DELETE')
                    <button class="btn danger">Удалить</button>
                </form>
            </div>

            @if(! $c->is_admin && $c->status !== 'spam')
                <details>
                    <summary>↩ Ответить от редакции</summary>
                    <form method="post" action="{{ route('admin.comments.reply', $c) }}">@csrf
                        <textarea name="body" required placeholder="Ответ будет опубликован сразу с пометкой «Редакция»"></textarea>
                        <button class="btn primary" style="margin-top:6px">Опубликовать ответ</button>
                    </form>
                </details>
            @endif
            <details>
                <summary>✎ Редактировать</summary>
                <form method="post" action="{{ route('admin.comments.update', $c) }}">@csrf @method('PUT')
                    <input name="name" value="{{ $c->name }}" required style="margin-top:6px">
                    <textarea name="body" required>{{ $c->body }}</textarea>
                    <button class="btn ghost" style="margin-top:6px">Сохранить</button>
                </form>
            </details>
        </div>
    @empty
        <div class="card muted">
            @if($status === 'pending') Нет комментариев на модерации 🎉 @else Ничего не найдено. @endif
        </div>
    @endforelse

    {{ $comments->links() }}
@endsection
