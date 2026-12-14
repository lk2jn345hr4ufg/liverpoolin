<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('public.partials.head', ['title' => $metaTitle, 'description' => $metaDescription])
    <style>
        .page{max-width:1120px;margin:0 auto;padding:0 20px}
        .pagehead{padding:30px 0 6px}
        .pagehead h1{font-family:var(--display);font-weight:400;text-transform:uppercase;
                     font-size:clamp(28px,4.4vw,44px);letter-spacing:1px;line-height:1}
        .pagehead .intro{color:var(--muted);font-size:15px;margin-top:8px;max-width:680px}

        .cgrid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:28px;margin:24px 0 10px;align-items:start}
        @media(max-width:820px){.cgrid{grid-template-columns:1fr}}

        .cform{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:24px}
        .cform .two{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        @media(max-width:560px){.cform .two{grid-template-columns:1fr}}
        .fld{margin-bottom:14px}
        .fld label{display:block;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;color:var(--ink)}
        .fld input,.fld textarea{width:100%;padding:11px 12px;border:1px solid var(--line);border-radius:6px;background:#fff;
             font:inherit;font-size:15px;color:var(--ink);transition:border-color .15s}
        .fld input:focus,.fld textarea:focus{outline:none;border-color:var(--red);box-shadow:0 0 0 3px rgba(200,16,46,.12)}
        .fld textarea{min-height:170px;resize:vertical}
        .fld.err input,.fld.err textarea{border-color:var(--red)}
        .fld .e{color:var(--red);font-size:13px;margin-top:5px}
        .hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
        .send{background:var(--red);color:#fff;border:0;border-radius:6px;padding:12px 26px;font:inherit;font-weight:800;
              text-transform:uppercase;letter-spacing:.8px;font-size:14px;cursor:pointer}
        .send:hover{background:var(--wine)}
        .send:disabled{opacity:.6;cursor:wait}
        .note{color:var(--muted);font-size:12.5px;margin-top:10px}

        .okbox{background:var(--card);border:1px solid var(--line);border-left:4px solid #15803d;border-radius:10px;padding:26px}
        .okbox h2{font-family:var(--display);font-weight:400;text-transform:uppercase;font-size:28px;letter-spacing:.5px}
        .okbox p{color:var(--muted);margin:8px 0 16px}
        .okbox a{color:var(--red);font-weight:700}

        .side{background:var(--wine-2);color:rgba(255,255,255,.85);border-radius:10px;padding:22px}
        .side h3{font-family:var(--display);font-weight:400;text-transform:uppercase;color:var(--gold);font-size:22px;letter-spacing:.5px;margin-bottom:8px}
        .side p{font-size:14px;line-height:1.6}
        .side .ynwa{margin-top:16px;font-family:var(--display);text-transform:uppercase;letter-spacing:1px;color:#fff;opacity:.6}
    </style>
</head>
<body>

@include('public.partials.header', ['activeCat' => null])

<div class="page">
    <div class="pagehead">
        <h1>{{ __('site.contact.h1') }}</h1>
        <p class="intro">{{ __('site.contact.intro') }}</p>
    </div>

    <div class="cgrid">
        <div>
            @if(session('contact_ok'))
                <div class="okbox" role="status">
                    <h2>{{ __('site.contact.ok_title') }}</h2>
                    <p>{{ __('site.contact.ok_text') }}</p>
                    <a href="{{ \App\Support\Loc::route('contact') }}">{{ __('site.contact.another') }} →</a>
                </div>
            @else
                <form class="cform" method="post" action="{{ \App\Support\Loc::route('contact.send') }}"
                      onsubmit="this.querySelector('.send').disabled=true">
                    @csrf
                    <input type="hidden" name="t" value="{{ $startedAt }}">
                    {{-- Ловушка для ботов: люди это поле не видят --}}
                    <div class="hp" aria-hidden="true">
                        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div class="two">
                        <div class="fld @error('name') err @enderror">
                            <label for="c-name">{{ __('site.contact.name') }}</label>
                            <input id="c-name" name="name" value="{{ old('name') }}" maxlength="120" required autocomplete="name">
                            @error('name')<div class="e">{{ $message }}</div>@enderror
                        </div>
                        <div class="fld @error('email') err @enderror">
                            <label for="c-email">{{ __('site.contact.email') }}</label>
                            <input id="c-email" type="email" name="email" value="{{ old('email') }}" maxlength="190" required autocomplete="email">
                            @error('email')<div class="e">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="fld @error('subject') err @enderror">
                        <label for="c-subject">{{ __('site.contact.subject') }}</label>
                        <input id="c-subject" name="subject" value="{{ old('subject') }}" maxlength="200" placeholder="{{ __('site.contact.subject_ph') }}">
                        @error('subject')<div class="e">{{ $message }}</div>@enderror
                    </div>

                    <div class="fld @error('message') err @enderror">
                        <label for="c-message">{{ __('site.contact.message') }}</label>
                        <textarea id="c-message" name="message" maxlength="5000" minlength="10" required>{{ old('message') }}</textarea>
                        @error('message')<div class="e">{{ $message }}</div>@enderror
                    </div>

                    <button class="send" type="submit">{{ __('site.contact.send') }}</button>
                    <p class="note">{{ __('site.contact.privacy') }}</p>
                </form>
            @endif
        </div>

        <aside class="side">
            <h3>{{ __('site.contact.side_title') }}</h3>
            <p>{{ __('site.contact.side_text') }}</p>
            <div class="ynwa">You'll never walk alone</div>
        </aside>
    </div>
</div>

@include('public.partials.footer')
</body>
</html>
