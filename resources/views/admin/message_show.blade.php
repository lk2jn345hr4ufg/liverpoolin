@extends('layouts.admin')
@section('title', 'Сообщение')

@section('content')
    <a class="btn ghost" href="{{ route('admin.messages') }}">← Все сообщения</a>

    <div class="topbar" style="margin-top:12px">
        <h1>{{ $message->subject ?: 'Без темы' }}</h1>
    </div>

    <div class="card">
        <p style="margin:0 0 6px"><b>{{ $message->name }}</b> &lt;<a href="mailto:{{ $message->email }}">{{ $message->email }}</a>&gt;</p>
        <p class="muted" style="margin:0 0 14px">
            {{ $message->created_at->isoFormat('D MMMM YYYY, HH:mm') }}
            · язык сайта: {{ strtoupper($message->locale) }}
            @if($message->ip) · IP {{ $message->ip }} @endif
        </p>
        <div style="white-space:pre-wrap;line-height:1.6;font-size:15px;border-top:1px solid var(--line);padding-top:14px">{{ $message->message }}</div>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn primary"
           href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: ' . ($message->subject ?: 'LiverpoolIn')) }}&body={{ rawurlencode("\n\n---\n" . $message->name . ' писал(а):' . "\n> " . str_replace("\n", "\n> ", $message->message)) }}">
            ✉ Ответить по почте
        </a>
        <form class="inline" method="post" action="{{ route('admin.messages.toggle', $message) }}">@csrf
            <button class="btn ghost">{{ $message->read_at ? 'Отметить непрочитанным' : 'Отметить прочитанным' }}</button>
        </form>
        <form class="inline" method="post" action="{{ route('admin.messages.destroy', $message) }}"
              onsubmit="return confirm('Удалить сообщение?')">@csrf @method('DELETE')
            <button class="btn danger">Удалить</button>
        </form>
    </div>
@endsection
