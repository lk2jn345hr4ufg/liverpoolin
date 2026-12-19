{{--
    Комментарии под материалом.
    @include('public.partials.comments', ['item' => $article, 'type' => 'article'])
--}}
@php
    $cEnabled = \App\Http\Controllers\CommentController::enabled();
    try {
        $cThreads = $item->approvedThreads();
    } catch (\Throwable $e) {
        $cThreads = collect(); // таблицы ещё нет (до migrate)
    }
    $cTotal = $cThreads->sum(fn ($c) => 1 + $c->replies->count());
    $cName  = old('name', request()->cookie('c_name'));
    $cEmail = old('email', request()->cookie('c_email'));
@endphp

@if($cEnabled || $cTotal)
<section class="cmts" id="comments">
    <style>
        .cmts{background:var(--card);border:1px solid var(--line);border-radius:6px;margin:0 auto 26px;padding:26px 30px}
        @media(max-width:600px){.cmts{padding:20px 16px}}
        .cmts h2{font-family:var(--display);font-weight:400;text-transform:uppercase;font-size:26px;letter-spacing:.5px;
                 padding-bottom:10px;border-bottom:3px solid var(--red);margin-bottom:18px;display:flex;align-items:baseline;gap:10px}
        .cmts h2 small{font-family:inherit;font-size:14px;color:var(--muted);letter-spacing:0;text-transform:none;font-family:system-ui,sans-serif}
        .cm{display:flex;gap:12px;padding:14px 0;border-bottom:1px solid var(--line)}
        .cm:last-child{border-bottom:0}
        .cm .av{flex:0 0 38px;height:38px;border-radius:50%;background:var(--wine);color:#fff;display:flex;align-items:center;justify-content:center;
                font-weight:800;font-size:15px;text-transform:uppercase}
        .cm.ed .av{background:var(--red)}
        .cm .bd{flex:1;min-width:0}
        .cm .hd{font-size:13px;color:var(--muted);margin-bottom:4px}
        .cm .hd b{color:var(--ink);font-size:14px;margin-right:6px}
        .cm .hd .edb{background:var(--red);color:#fff;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;padding:2px 6px;border-radius:3px;margin-right:6px}
        .cm .tx{font-size:15px;line-height:1.6;white-space:pre-line;overflow-wrap:anywhere}
        .cm .rp{background:none;border:0;padding:0;margin-top:6px;color:var(--red);font:inherit;font-size:12.5px;font-weight:700;cursor:pointer}
        .cm .rp:hover{text-decoration:underline}
        .cm .kids{margin-top:6px;padding-left:14px;border-left:3px solid var(--line)}
        .cm .kids .cm{padding:10px 0}
        .cm .kids .av{flex-basis:30px;height:30px;font-size:12px}
        .cm:target > .bd .tx{background:#fff8e1;transition:background 2s}
        .cempty{color:var(--muted);font-size:14px;padding:4px 0 10px}
        .cok{background:#ecfdf3;border:1px solid #b7ebc6;color:#166534;border-radius:6px;padding:12px 14px;font-size:14px;margin-bottom:16px}
        .cform{margin-top:20px;padding-top:18px;border-top:1px solid var(--line)}
        .cform h3{font-size:15px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;margin-bottom:12px}
        .cform .two{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        @media(max-width:560px){.cform .two{grid-template-columns:1fr}}
        .cform label{display:block;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;margin-bottom:5px}
        .cform label small{font-weight:500;text-transform:none;letter-spacing:0;color:var(--muted)}
        .cform input,.cform textarea{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:6px;background:#fff;font:inherit;font-size:15px;color:var(--ink)}
        .cform input:focus,.cform textarea:focus{outline:none;border-color:var(--red);box-shadow:0 0 0 3px rgba(200,16,46,.12)}
        .cform textarea{min-height:110px;resize:vertical}
        .cform .f{margin-bottom:12px}
        .cform .e{color:var(--red);font-size:13px;margin-top:4px}
        .cform .hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
        .cform .replying{display:none;background:#fbf7ee;border-left:3px solid var(--gold);padding:8px 12px;font-size:13.5px;margin-bottom:12px}
        .cform .replying button{background:none;border:0;color:var(--red);font:inherit;font-weight:700;cursor:pointer;margin-left:8px}
        .cform .send{background:var(--red);color:#fff;border:0;border-radius:6px;padding:11px 24px;font:inherit;font-weight:800;text-transform:uppercase;letter-spacing:.7px;font-size:13.5px;cursor:pointer}
        .cform .send:hover{background:var(--wine)}
        .cform .send:disabled{opacity:.6}
        .cform .rules{color:var(--muted);font-size:12.5px;margin-top:10px}
    </style>

    <h2>{{ __('site.comments.title') }}
        @if($cTotal)<small>{{ trans_choice('site.comments.count', $cTotal, ['count' => $cTotal]) }}</small>@endif
    </h2>

    @if(session('comment_ok'))
        <div class="cok" role="status">{{ session('comment_ok') === 'approved' ? __('site.comments.approved') : __('site.comments.pending') }}</div>
    @endif

    @forelse($cThreads as $c)
        <div class="cm {{ $c->is_admin ? 'ed' : '' }}" id="comment-{{ $c->id }}">
            <div class="av">{{ mb_substr($c->name, 0, 1) }}</div>
            <div class="bd">
                <div class="hd">
                    @if($c->is_admin)<span class="edb">{{ __('site.comments.editor') }}</span>@endif
                    <b>{{ $c->name }}</b>
                    <time datetime="{{ $c->created_at->toIso8601String() }}">{{ $c->created_at->isoFormat('D MMMM YYYY, HH:mm') }}</time>
                </div>
                <div class="tx">{{ $c->body }}</div>
                @if($cEnabled)
                    <button type="button" class="rp" data-id="{{ $c->id }}" data-name="{{ $c->name }}">↩ {{ __('site.comments.reply') }}</button>
                @endif

                @if($c->replies->isNotEmpty())
                    <div class="kids">
                        @foreach($c->replies as $r)
                            <div class="cm {{ $r->is_admin ? 'ed' : '' }}" id="comment-{{ $r->id }}">
                                <div class="av">{{ mb_substr($r->name, 0, 1) }}</div>
                                <div class="bd">
                                    <div class="hd">
                                        @if($r->is_admin)<span class="edb">{{ __('site.comments.editor') }}</span>@endif
                                        <b>{{ $r->name }}</b>
                                        <time datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->isoFormat('D MMMM YYYY, HH:mm') }}</time>
                                    </div>
                                    <div class="tx">{{ $r->body }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @empty
        @if($cEnabled)<p class="cempty">{{ __('site.comments.empty') }}</p>@endif
    @endforelse

    @if($cEnabled)
        <form class="cform" id="comment-form" method="post"
              action="{{ \App\Support\Loc::route('comments.store', ['type' => $type, 'id' => $item->id]) }}"
              onsubmit="this.querySelector('.send').disabled=true">
            @csrf
            <input type="hidden" name="t" value="{{ encrypt(now()->timestamp) }}">
            <input type="hidden" name="parent_id" value="{{ old('parent_id') }}">
            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <h3>{{ __('site.comments.leave') }}</h3>
            <div class="replying"><span></span><button type="button">✕ {{ __('site.comments.cancel') }}</button></div>

            <div class="two">
                <div class="f">
                    <label for="c-name">{{ __('site.comments.name') }}</label>
                    <input id="c-name" name="name" value="{{ $cName }}" maxlength="80" required autocomplete="name">
                    @error('name')<div class="e">{{ $message }}</div>@enderror
                </div>
                <div class="f">
                    <label for="c-email">{{ __('site.comments.email') }} <small>({{ __('site.comments.email_note') }})</small></label>
                    <input id="c-email" type="email" name="email" value="{{ $cEmail }}" maxlength="190" autocomplete="email">
                    @error('email')<div class="e">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="f">
                <label for="c-body">{{ __('site.comments.body') }}</label>
                <textarea id="c-body" name="body" maxlength="3000" required>{{ old('body') }}</textarea>
                @error('body')<div class="e">{{ $message }}</div>@enderror
            </div>
            <button class="send" type="submit">{{ __('site.comments.send') }}</button>
            <p class="rules">{{ __('site.comments.rules') }}</p>
        </form>

        <script>
        (function () {
            var form = document.getElementById('comment-form');
            if (!form) return;
            var pid = form.querySelector('[name=parent_id]'),
                box = form.querySelector('.replying'),
                label = box.querySelector('span'),
                tpl = @json(__('site.comments.reply_to', ['name' => '__N__']));
            function setReply(id, name) {
                pid.value = id || '';
                box.style.display = id ? 'block' : 'none';
                label.textContent = id ? tpl.replace('__N__', name) : '';
            }
            document.querySelectorAll('.cmts .rp').forEach(function (b) {
                b.addEventListener('click', function () {
                    setReply(b.dataset.id, b.dataset.name);
                    form.scrollIntoView({behavior: 'smooth', block: 'start'});
                    form.querySelector('textarea').focus({preventScroll: true});
                });
            });
            box.querySelector('button').addEventListener('click', function () { setReply(null); });
            if (pid.value) {
                var src = document.querySelector('.cmts .rp[data-id="' + pid.value + '"]');
                setReply(pid.value, src ? src.dataset.name : '');
            }
        })();
        </script>
    @endif
</section>
@endif
