<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Portal Informasi Terpadu</title>
    {{-- Standalone: deliberately does not import the dashboard's CSS or JavaScript. --}}
    <style>
        :root {
            color-scheme: light;
            --canvas: #f7f8f4; --surface: #fff; --ink: #24382f;
            --muted: #68756e; --border: #d9e2d9; --primary: #416f58;
            --primary-dark: #315741; --danger: #a14b54;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            background: var(--canvas);
            color: var(--ink);
            font: 14px/1.5 "Segoe UI", Inter, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .login-shell { width: 100%; max-width: 420px; min-width: 0; }
        .login-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: clamp(20px, 6vw, 28px);
            box-shadow: 0 8px 30px rgba(36, 56, 47, .05);
        }
        .login-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 12px;
            padding-bottom: 23px;
            border-bottom: 1px solid #e6ebe5;
            margin-bottom: 24px;
        }
        .login-mark {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            border-radius: 12px;
            color: #fff;
            background: var(--primary);
        }
        .login-mark svg { width: 25px; height: 25px; display: block; }
        .login-brand strong { display: block; font-size: clamp(15px, 4.5vw, 17px); font-weight: 700; letter-spacing: -.35px; }
        .login-brand span { display: block; color: var(--muted); font-size: 12px; margin-top: 2px; }
        h1 { font-size: 24px; letter-spacing: -.65px; line-height: 1.3; margin: 0 0 5px; font-weight: 700; }
        .login-intro { color: var(--muted); font-size: 13px; margin: 0 0 22px; }
        .login-field + .login-field { margin-top: 16px; }
        .login-field label { display: block; font-weight: 600; font-size: 13px; margin-bottom: 7px; }
        .login-control {
            min-height: 46px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 0 12px;
            background: #fff;
        }
        .login-control:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(65,111,88,.12);
        }
        .login-control > svg, .login-toggle > svg {
            width: 18px; height: 18px; display: block; flex: 0 0 18px;
        }
        .login-control > svg { color: var(--muted); }
        .login-control input {
            flex: 1 1 0%;
            width: 0;
            min-width: 0;
            min-height: 44px;
            padding: 0;
            border: 0;
            outline: 0;
            font: inherit;
            font-size: 16px;
            color: var(--ink);
            background: transparent;
        }
        .login-control input::placeholder { color: #7b8880; opacity: 1; }
        .login-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            flex: 0 0 32px;
            margin-right: -5px;
            padding: 0;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
        }
        .login-toggle:hover { background: #f0f4ef; }
        [hidden] { display: none !important; }
        .login-submit {
            display: block;
            width: 100%;
            min-height: 46px;
            margin-top: 22px;
            border: 0;
            border-radius: 9px;
            background: var(--primary);
            color: white;
            font: inherit;
            font-weight: 650;
            cursor: pointer;
        }
        .login-submit:hover { background: var(--primary-dark); }
        .login-submit:disabled { opacity: .65; cursor: wait; }
        .login-toggle:focus-visible, .login-submit:focus-visible {
            outline: 3px solid #92aa94; outline-offset: 3px;
        }
        .login-help { margin: 20px 0 0; text-align: center; color: var(--muted); font-size: 12px; line-height: 1.65; }
        .login-footer { text-align: center; margin: 18px 0 0; color: var(--muted); font-size: 11px; }
        .login-error {
            margin: 0 0 18px; padding: 10px 12px;
            background: #f8ecee; border: 1px solid #ead6da;
            color: #873941; font-size: 13px; border-radius: 8px;
            overflow-wrap: anywhere;
        }
        .login-error p { margin: 0; }
        .login-error p + p { margin-top: 4px; }
        .login-control.has-error { border-color: var(--danger); }
    </style>
</head>
<body class="pit-login-page">
<main class="login-shell">
    <section class="login-card" aria-labelledby="login-title">
        <header class="login-brand">
            <div class="login-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="25" height="25" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 10.5 12 3l9 7.5V21H3z"/>
                    <path d="M9 21v-7h6v7"/>
                </svg>
            </div>
            <div>
                <strong>Portal Informasi Terpadu</strong>
                <span>Ditjen Rehabilitasi Sosial</span>
            </div>
        </header>

        <h1 id="login-title">Masuk ke portal</h1>
        <p class="login-intro">Gunakan akun yang telah terdaftar.</p>

        @if ($errors->any())
            <div class="login-error" id="login-errors" role="alert">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif

        <form id="login-form" action="{{ route('pit.store') }}" method="POST">
            @csrf

            <div class="login-field">
                <label for="email">Email</label>
                <div class="login-control {{ $errors->has('email') ? 'has-error' : '' }}">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                        <path d="m3 7 9 6 9-6"/>
                    </svg>
                    <input id="email" name="email" type="email" autocomplete="username" placeholder="nama@contoh.com" value="{{ is_string(old('email')) ? old('email') : '' }}" required
                        @if ($errors->has('email')) aria-invalid="true" aria-describedby="login-errors" @endif>
                </div>
            </div>

            <div class="login-field">
                <label for="password">Kata Sandi</label>
                <div class="login-control {{ $errors->has('password') ? 'has-error' : '' }}">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="5" y="10" width="14" height="11" rx="2"/>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    </svg>
                    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-errors" @endif>
                    <button class="login-toggle" id="login-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="password" hidden>
                        <svg id="eye-open" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg id="eye-closed" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                            <path d="M2 2 22 22M10 5.2A11 11 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-2.2 3.1M6.3 6.3A17 17 0 0 0 2 12s3.6 7 10 7a10 10 0 0 0 5.1-1.4M10 10a2.8 2.8 0 0 0 4 4"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button class="login-submit" id="login-submit" type="submit">Masuk</button>
        </form>

        <p class="login-help">Belum memiliki akun? Hubungi administrator portal.</p>
    </section>

    <p class="login-footer">© {{ now()->year }} Direktorat Jenderal Rehabilitasi Sosial</p>
</main>
<script>
    (() => {
        const form = document.getElementById('login-form');
        const password = document.getElementById('password');
        const toggle = document.getElementById('login-toggle');
        const submit = document.getElementById('login-submit');
        const eyeOpen = document.getElementById('eye-open');
        const eyeClosed = document.getElementById('eye-closed');

        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(visible));
            toggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            eyeOpen.toggleAttribute('hidden', visible);
            eyeClosed.toggleAttribute('hidden', !visible);
        });

        form.addEventListener('submit', event => {
            if (submit.disabled) {
                event.preventDefault();
                return;
            }
            submit.disabled = true;
            submit.textContent = 'Memproses…';
        });
        window.addEventListener('pageshow', () => {
            submit.disabled = false;
            submit.textContent = 'Masuk';
        });
    })();
</script>
</body>
</html>
