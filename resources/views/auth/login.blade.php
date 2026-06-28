<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login — Sistem Monitoring</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:           #ffffff;
            --surface:      #ffffff;
            --surface-2:    #f9fafb;
            --border:       rgba(220,50,50,0.1);
            --border-focus: rgba(200,30,30,0.4);
            --text:         #1a0a0a;
            --muted:        #9b6b6b;
            --accent:       #dc2626;
            --accent-light: #fef2f2;
            --accent-dim:   #fee2e2;
            --radius:       12px;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(220,38,38,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(220,38,38,0.04) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: fixed;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(220,38,38,0.08) 0%, transparent 70%);
            top: -80px;
            right: -80px;
            pointer-events: none;
        }

        .card {
            position: relative;
            z-index: 1;
            background: var(--surface);
            border: 1px solid rgba(220,38,38,0.12);
            border-radius: 20px;
            padding: 44px 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 8px 48px rgba(0,0,0,0.10), 0 2px 8px rgba(0,0,0,0.06);
            animation: fadeUp .5s cubic-bezier(.22,1,.36,1) both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 32px;
        }
        .brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--accent-dim);
            border: 1px solid rgba(220,38,38,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .brand-name {
            font-size: 15px;
            font-weight: 600;
            color: var(--text);
            letter-spacing: -.2px;
        }
        .brand-sub {
            font-size: 11px;
            font-family: 'DM Mono', monospace;
            color: var(--muted);
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        h2 {
            font-size: 22px;
            font-weight: 600;
            color: var(--text);
            letter-spacing: -.4px;
            margin-bottom: 6px;
        }
        .subtitle {
            font-size: 13.5px;
            color: var(--muted);
            margin-bottom: 28px;
        }

        .alert-error {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #fef2f2;
            border: 1px solid rgba(220,38,38,0.25);
            border-radius: var(--radius);
            padding: 12px 14px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #b91c1c;
            animation: shake .35s ease;
        }
        .alert-error svg { flex-shrink: 0; margin-top: 1px; }

        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20%      { transform: translateX(-5px); }
            40%      { transform: translateX(5px); }
            60%      { transform: translateX(-3px); }
            80%      { transform: translateX(3px); }
        }

        .form-group { margin-bottom: 16px; }

        label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: var(--muted);
            margin-bottom: 7px;
            letter-spacing: .4px;
            text-transform: uppercase;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            background: var(--surface-2);
            border: 1px solid rgba(220,38,38,0.12);
            border-radius: var(--radius);
            padding: 11px 14px;
            font-family: 'DM Mono', monospace;
            font-size: 14px;
            color: var(--text);
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(220,38,38,0.1);
        }
        input::placeholder { color: #d4a0a0; }

        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 44px; }
        .btn-eye {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #c9a0a0;
            padding: 4px;
            display: flex;
            align-items: center;
            border-radius: 6px;
            transition: color .2s, background .2s;
        }
        .btn-eye:hover {
            color: var(--accent);
            background: var(--accent-dim);
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 20px 0 24px;
        }
        .remember input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--accent);
            cursor: pointer;
            flex-shrink: 0;
        }
        .remember label {
            font-size: 13px;
            color: var(--muted);
            text-transform: none;
            letter-spacing: 0;
            margin: 0;
            cursor: pointer;
            font-weight: 400;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: var(--accent);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 14.5px;
            font-weight: 600;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            letter-spacing: -.1px;
            transition: opacity .2s, transform .15s;
        }
        .btn-login:hover  { opacity: .88; }
        .btn-login:active { transform: scale(.98); }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 28px 0 0;
        }
        .divider-line { flex: 1; height: 1px; background: rgba(220,38,38,0.1); }
        .divider-text { font-size: 11px; font-family: 'DM Mono', monospace; color: var(--muted); }

        .status-row {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
        }
        .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #22c55e;
            animation: pulse 2s infinite;
            flex-shrink: 0;
        }
        @keyframes pulse {
            0%,100% { opacity: 1; }
            50%      { opacity: .3; }
        }
        .status-text {
            font-size: 11px;
            font-family: 'DM Mono', monospace;
            color: var(--muted);
        }

        .footer {
            text-align: center;
            font-size: 11.5px;
            font-family: 'DM Mono', monospace;
            color: #d4a0a0;
            margin-top: 32px;
        }

        /* ===== TAMBAHAN: style inline error ===== */
        .inline-error {
            font-size: 12px;
            color: #dc2626;
            margin-top: 6px;
            font-family: 'DM Sans', sans-serif;
        }
        /* ===== END TAMBAHAN ===== */
    </style>
</head>
<body>

<div class="card">

    <div class="brand">
        <div class="brand-icon">
            <svg fill="none" stroke="#dc2626" viewBox="0 0 24 24" width="20" height="20" stroke-width="1.8">
                <rect x="2" y="3" width="20" height="14" rx="2"/>
                <path d="M8 21h8M12 17v4"/>
                <circle cx="12" cy="10" r="3"/>
            </svg>
        </div>
        <div>
            <div class="brand-name">NetWatch</div>
            <div class="brand-sub">Monitoring System</div>
        </div>
    </div>

    <h2>Selamat datang</h2>
    <p class="subtitle">Masuk untuk melanjutkan ke dashboard</p>

    @if ($errors->any())
        <div class="alert-error">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="15" height="15" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
        @csrf

        <div class="form-group">
            <label for="user">Username</label>
            {{-- UBAH: hapus atribut required, tambah novalidate di form --}}
            <input type="text" name="user" id="user"
                   value="{{ old('user') }}"
                   placeholder="masukkan username"
                   autocomplete="username">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="pw-wrap">
                {{-- UBAH: hapus atribut required --}}
                <input type="password" name="password" id="password"
                       placeholder="••••••••"
                       autocomplete="current-password">
                <button type="button" class="btn-eye" onclick="togglePassword()" title="Tampilkan password">
                    <svg id="icon-eye" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="17" height="17" stroke-width="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg id="icon-eye-off" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="17" height="17" stroke-width="2" style="display:none">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                        <line x1="1" y1="1" x2="23" y2="23"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="remember">
            <input type="checkbox" name="remember" id="remember">
            <label for="remember">Ingat saya selama 30 hari</label>
        </div>

        <button type="submit" class="btn-login">Login</button>
    </form>

    <div class="footer">© {{ date('Y') }} Sistem Monitoring</div>
</div>

<script>
function togglePassword() {
    var inp    = document.getElementById('password');
    var eye    = document.getElementById('icon-eye');
    var eyeOff = document.getElementById('icon-eye-off');
    var isHidden = inp.type === 'password';

    inp.type             = isHidden ? 'text'  : 'password';
    eye.style.display    = isHidden ? 'none'  : '';
    eyeOff.style.display = isHidden ? ''      : 'none';
}

/* ===== TAMBAHAN: custom validation ===== */
document.getElementById('loginForm').addEventListener('submit', function (e) {
    var user     = document.getElementById('user');
    var password = document.getElementById('password');
    var hasError = false;

    // Hapus error lama sebelum validasi ulang
    document.querySelectorAll('.inline-error').forEach(function(el) { el.remove(); });
    user.style.borderColor     = '';
    user.style.boxShadow       = '';
    password.style.borderColor = '';
    password.style.boxShadow   = '';

    if (!user.value.trim()) {
        showInlineError(user, 'Username wajib diisi.');
        hasError = true;
    }

    if (!password.value) {
        showInlineError(password, 'Password wajib diisi.');
        hasError = true;
    }

    if (hasError) e.preventDefault();
});

function showInlineError(input, message) {
    // Merahkan border input
    input.style.borderColor = '#dc2626';
    input.style.boxShadow   = '0 0 0 3px rgba(220,38,38,0.15)';

    // Buat elemen pesan error
    var el = document.createElement('div');
    el.className   = 'inline-error';
    el.textContent = message;

    // Untuk password: sisipkan setelah .pw-wrap, bukan di dalamnya
    var target = (input.closest('.pw-wrap')) ? input.closest('.form-group') : input.closest('.form-group');
    target.appendChild(el);

    // Reset border & hapus pesan saat user mulai mengetik
    input.addEventListener('input', function () {
        input.style.borderColor = '';
        input.style.boxShadow   = '';
        var err = input.closest('.form-group').querySelector('.inline-error');
        if (err) err.remove();
    }, { once: true });
}
/* ===== END TAMBAHAN ===== */
</script>

</body>
</html>
