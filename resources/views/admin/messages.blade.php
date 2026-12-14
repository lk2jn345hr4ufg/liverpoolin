@extends('layouts.admin')
@section('title', 'Сообщения')

@section('content')
    <div class="topbar">
        <h1>Сообщения <span class="muted" style="font-weight:400;font-size:14px">· {{ $unread }} новых из {{ $total }}</span></h1>
        @if($unread)
            <form class="inline" method="post" action="{{ route('admin.messages.readAll') }}">@csrf
                <button class="btn ghost">Отметить все прочитанными</button>
            </form>
        @endif
    </div>

    <p class="muted" style="margin-top:-8px">
        Сообщения из формы <a href="{{ route('contact') }}" target="_blank">/contact</a>.
        Уведомления на почту — адрес в <a href="{{ route('admin.settings') }}">Настройках</a>.
    </p>

    <div style="display:flex;gap:6px;margin-bottom:12px">
        <a class="btn {{ $filter === 'all' ? 'primary' : 'ghost' }}" href="{{ route('admin.messages') }}">Все</a>
        <a class="btn {{ $filter === 'unread' ? 'primary' : 'ghost' }}" href="{{ route('admin.messages', ['f' => 'unread']) }}">Непрочитанные</a>
    </div>

    <div class="card">
        <table>
            <thead><tr><th></th><th>От</th><th>Тема / текст</th><th>Язык</th><th>Дата</th></tr></thead>
            <tbody>
            @forelse($messages as $m)
                <tr style="{{ $m->read_at ? '' : 'font-weight:700;background:#fffbeb' }}">
                    <td style="width:14px">{{ $m->read_at ? '' : '●' }}</td>
                    <td>
                        <a href="{{ route('admin.messages.show', $m) }}">{{ $m->name }}</a><br>
                        <span class="muted" style="font-weight:400">{{ $m->email }}</span>
                    </td>
                    <td>
                        <a href="{{ route('admin.messages.show', $m) }}" style="color:inherit;text-decoration:none">
                            @if($m->subject){{ $m->subject }}<br>@endif
                            <span class="muted" style="font-weight:400">{{ \Illuminate\Support\Str::limit($m->message, 110) }}</span>
                        </a>
                    </td>
                    <td class="muted">{{ strtoupper($m->locale) }}</td>
                    <td class="muted" style="white-space:nowrap">{{ $m->created_at->isoFormat('D MMM YYYY, HH:mm') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Сообщений пока нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $messages->links() }}
@endsection
