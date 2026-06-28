{{-- resources/views/auth/password-change.blade.php --}}
@extends('layouts.admin')

@section('title', 'Ganti Password')

@push('styles')
<style>
.pw-wrap {
    max-width: 720px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 24px;
}

/* ── Profile card ── */
.profile-card {
    background: #fff;
    border: 1px solid var(--gray-200);
    border-radius: var(--radius, 10px);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}
.profile-card-header {
    background: var(--red-600, #dc2626);
    padding: 28px 28px 52px;
}
.profile-card-header h2 {
    font-size: 14px;
    font-weight: 700;
    color: rgba(255,255,255,.7);
    letter-spacing: .04em;
    text-transform: uppercase;
}
.profile-body { padding: 0 28px 24px; }
.profile-avatar-wrap { margin-top: -36px; margin-bottom: 14px; }
.profile-avatar {
    width: 72px; height: 72px;
    border-radius: 50%;
    background: var(--gray-100, #f3f4f6);
    border: 4px solid #fff;
    box-shadow: 0 2px 8px rgba(0,0,0,.12);
    display: flex; align-items: center; justify-content: center;
    font-size: 26px; font-weight: 800;
    color: var(--red-600, #dc2626);
    font-family: 'Plus Jakarta Sans', sans-serif;
}
.profile-name { font-size: 20px; font-weight: 800; color: var(--gray-900, #111827); line-height: 1.2; }
.profile-role-badge {
    display: inline-flex; align-items: center; gap: 5px;
    margin-top: 6px; padding: 3px 10px;
    background: var(--red-50, #fef2f2);
    border: 1px solid var(--red-200, #fecaca);
    border-radius: 20px;
    font-size: 11.5px; font-weight: 700;
    color: var(--red-600, #dc2626);
    letter-spacing: .04em; text-transform: uppercase;
}
.profile-meta {
    display: flex; flex-wrap: wrap; gap: 20px;
    margin-top: 18px; padding-top: 18px;
    border-top: 1px solid var(--gray-100, #f3f4f6);
}
.profile-meta-item { display: flex; flex-direction: column; gap: 2px; }
.profile-meta-label { font-size: 11px; font-weight: 600; color: var(--gray-400, #9ca3af); text-transform: uppercase; letter-spacing: .06em; }
.profile-meta-value { font-size: 13.5px; font-weight: 600; color: var(--gray-800, #1f2937); font-family: 'JetBrains Mono', monospace; }

/* ── Password form card ── */
.pw-card {
    background: #fff;
    border: 1px solid var(--gray-200);
    border-radius: var(--radius, 10px);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}
.pw-card-header {
    display: flex; align-items: center; gap: 14px;
    padding: 18px 24px;
    border-bottom: 1px solid var(--gray-100, #f3f4f6);
}
.pw-card-icon {
    width: 36px; height: 36px; border-radius: 8px;
    background: var(--red-50, #fef2f2);
    display: flex; align-items: center; justify-content: center;
    color: var(--red-600, #dc2626); flex-shrink: 0;
}
.pw-card-icon svg { width: 18px; height: 18px; }
.pw-card-title { font-size: 14px; font-weight: 700; color: var(--gray-900, #111827); }
.pw-card-sub { font-size: 12px; color: var(--gray-400, #9ca3af); margin-top: 1px; }
.pw-form { padding: 24px; display: flex; flex-direction: column; gap: 20px; }

/* Field */
.field-group { display: flex; flex-direction: column; gap: 6px; }
.field-label { font-size: 12.5px; font-weight: 600; color: var(--gray-700, #374151); }
.field-label span { color: var(--red-500, #ef4444); margin-left: 2px; }
.input-wrap { position: relative; }
.pw-input {
    width: 100%; height: 42px;
    border: 1px solid var(--gray-200, #e5e7eb);
    border-radius: 8px;
    padding: 0 42px 0 14px;
    font-size: 13.5px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--gray-800, #1f2937);
    background: var(--gray-50, #f9fafb);
    outline: none;
    transition: border-color .15s, box-shadow .15s, background .15s;
}
.pw-input:focus { border-color: var(--red-400, #f87171); background: #fff; box-shadow: 0 0 0 3px rgba(239,68,68,.1); }
.pw-input.is-invalid { border-color: var(--red-500, #ef4444); background: var(--red-50, #fef2f2); }
.toggle-vis {
    position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
    cursor: pointer; color: var(--gray-400, #9ca3af);
    background: none; border: none; padding: 0;
    display: flex; align-items: center; transition: color .15s;
}
.toggle-vis:hover { color: var(--gray-600, #4b5563); }
.toggle-vis svg { width: 17px; height: 17px; }
.field-hint { font-size: 11.5px; color: var(--gray-400, #9ca3af); margin-top: 2px; }
.field-error { font-size: 11.5px; color: var(--red-600, #dc2626); font-weight: 600; margin-top: 2px; }

/* Strength meter */
.strength-wrap { display: flex; flex-direction: column; gap: 6px; margin-top: 4px; }
.strength-bars { display: flex; gap: 4px; }
.strength-bar { flex: 1; height: 4px; border-radius: 2px; background: var(--gray-200, #e5e7eb); transition: background .25s; }
.strength-label { font-size: 11.5px; font-weight: 600; color: var(--gray-400, #9ca3af); }

.form-divider { height: 1px; background: var(--gray-100, #f3f4f6); margin: 4px 0; }

/* Buttons */
.btn-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-top: 4px; }
.btn-cancel {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 0 18px; height: 40px; border-radius: 8px;
    border: 1px solid var(--gray-200, #e5e7eb); background: #fff;
    font-size: 13px; font-weight: 600; color: var(--gray-600, #4b5563);
    text-decoration: none; transition: background .15s, color .15s;
    font-family: inherit; cursor: pointer;
}
.btn-cancel:hover { background: var(--gray-50, #f9fafb); color: var(--gray-800, #1f2937); }
.btn-submit {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 0 22px; height: 40px; border-radius: 8px;
    border: none; background: var(--red-600, #dc2626); color: #fff;
    font-size: 13px; font-weight: 700; cursor: pointer;
    font-family: inherit; transition: background .15s, box-shadow .15s;
}
.btn-submit:hover { background: var(--red-700, #b91c1c); box-shadow: 0 4px 12px rgba(220,38,38,.3); }
.btn-submit svg { width: 16px; height: 16px; }

.alert-success {
    display: flex; align-items: center; gap: 12px;
    padding: 13px 18px;
    background: var(--green-50, #f0fdf4);
    border: 1px solid #bbf7d0;
    border-radius: var(--radius, 10px);
    font-size: 13px; color: var(--green-600, #16a34a); font-weight: 600;
}
.alert-success svg { width: 18px; height: 18px; flex-shrink: 0; }
</style>
@endpush

@section('content')
<div class="pw-wrap">

    <div class="page-header">
        <div class="breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6" stroke-width="2"/></svg>
            <span>Ganti Password</span>
        </div>
        <div class="page-title">Pengaturan Akun</div>
        <div class="page-sub">Kelola informasi profil dan keamanan akun Anda</div>
    </div>

    @if(session('success'))
    <div class="alert-success">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- Profile Card --}}
    <div class="profile-card">
        <div class="profile-card-header">
            <h2>Informasi Profil</h2>
        </div>
        <div class="profile-body">
            <div class="profile-avatar-wrap">
                <div class="profile-avatar">{{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 2)) }}</div>
            </div>
            <div class="profile-name">{{ Auth::user()->name ?? '—' }}</div>
            <div class="profile-role-badge">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:12px;height:12px"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke-width="2"/><circle cx="12" cy="7" r="4" stroke-width="2"/></svg>
                {{ Auth::user()->role ?? 'Administrator' }}
            </div>
            <div class="profile-meta">
                <div class="profile-meta-item">
                    <span class="profile-meta-label">Username</span>
                    <span class="profile-meta-value">{{ Auth::user()->user ?? '—' }}</span>
                </div>
                <div class="profile-meta-item">
                    <span class="profile-meta-label">Status</span>
                    <span class="profile-meta-value" style="color:var(--green-600,#16a34a)">
                        {{ ucfirst(Auth::user()->status_user ?? 'active') }}
                    </span>
                </div>
                <div class="profile-meta-item">
                    <span class="profile-meta-label">Bergabung</span>
                    <span class="profile-meta-value">
                        {{ Auth::user()->created_at ? \Carbon\Carbon::parse(Auth::user()->created_at)->format('d M Y') : '—' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Password Form Card --}}
    <div class="pw-card">
        <div class="pw-card-header">
            <div class="pw-card-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke-width="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4" stroke-width="2"/></svg>
            </div>
            <div>
                <div class="pw-card-title">Ganti Password</div>
                <div class="pw-card-sub">Gunakan password yang kuat dan belum pernah dipakai sebelumnya</div>
            </div>
        </div>

        <form class="pw-form" method="POST" action="{{ route('admin.password.update') }}">
            @csrf

            {{-- Password Saat Ini --}}
            <div class="field-group">
                <label class="field-label" for="current_password">Password Saat Ini <span>*</span></label>
                <div class="input-wrap">
                    <input class="pw-input @error('current_password') is-invalid @enderror"
                        type="password" id="current_password" name="current_password"
                        placeholder="Masukkan password saat ini" autocomplete="current-password" required>
                    <button type="button" class="toggle-vis" onclick="toggleVis('current_password', this)" tabindex="-1">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
                            <circle cx="12" cy="12" r="3" stroke-width="2"/>
                        </svg>
                    </button>
                </div>
                @error('current_password')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-divider"></div>

            {{-- Password Baru — name="new_password" sesuai controller --}}
            <div class="field-group">
                <label class="field-label" for="new_password">Password Baru <span>*</span></label>
                <div class="input-wrap">
                    <input class="pw-input @error('new_password') is-invalid @enderror"
                        type="password" id="new_password" name="new_password"
                        placeholder="Buat password baru" autocomplete="new-password"
                        required oninput="checkStrength(this.value)">
                    <button type="button" class="toggle-vis" onclick="toggleVis('new_password', this)" tabindex="-1">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
                            <circle cx="12" cy="12" r="3" stroke-width="2"/>
                        </svg>
                    </button>
                </div>
                <div class="strength-wrap" id="strength-wrap" style="display:none">
                    <div class="strength-bars">
                        <div class="strength-bar" id="sb1"></div>
                        <div class="strength-bar" id="sb2"></div>
                        <div class="strength-bar" id="sb3"></div>
                        <div class="strength-bar" id="sb4"></div>
                    </div>
                    <div class="strength-label" id="strength-label"></div>
                </div>
                @error('new_password')
                    <div class="field-error">{{ $message }}</div>
                @else
                    <div class="field-hint">Minimal 8 karakter, kombinasi huruf dan angka</div>
                @enderror
            </div>

            {{-- Konfirmasi — name="new_password_confirmation" sesuai aturan confirmed --}}
            <div class="field-group">
                <label class="field-label" for="new_password_confirmation">Konfirmasi Password Baru <span>*</span></label>
                <div class="input-wrap">
                    <input class="pw-input"
                        type="password" id="new_password_confirmation" name="new_password_confirmation"
                        placeholder="Ulangi password baru" autocomplete="new-password" required>
                    <button type="button" class="toggle-vis" onclick="toggleVis('new_password_confirmation', this)" tabindex="-1">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
                            <circle cx="12" cy="12" r="3" stroke-width="2"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="btn-row">
                <a href="{{ route('admin.dashboard') }}" class="btn-cancel">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:15px;height:15px"><line x1="19" y1="12" x2="5" y2="12" stroke-width="2"/><polyline points="12 19 5 12 12 5" stroke-width="2"/></svg>
                    Kembali
                </a>
                <button type="submit" class="btn-submit">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke-width="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4" stroke-width="2"/></svg>
                    Ubah Password
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

@section('scripts')
<script>
// ── Toggle show/hide password ──
function toggleVis(id, btn) {
    const input   = document.getElementById(id);
    const show    = input.type === 'password';
    input.type    = show ? 'text' : 'password';
    btn.querySelector('svg').innerHTML = show
        ? `<line x1="1" y1="1" x2="23" y2="23" stroke-width="2"/>
           <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 11 7 11 7a13.16 13.16 0 0 1-1.67 2.68" stroke-width="2"/>
           <path d="M6.61 6.61A13.53 13.53 0 0 0 1 12s4 8 11 8a9.74 9.74 0 0 0 5.39-1.61" stroke-width="2"/>
           <circle cx="12" cy="12" r="3" stroke-width="2"/>`
        : `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
           <circle cx="12" cy="12" r="3" stroke-width="2"/>`;
}

// ── Password strength meter ──
function checkStrength(val) {
    const wrap  = document.getElementById('strength-wrap');
    const label = document.getElementById('strength-label');
    const bars  = ['sb1','sb2','sb3','sb4'].map(id => document.getElementById(id));

    if (!val) { wrap.style.display = 'none'; return; }
    wrap.style.display = 'flex';

    let score = 0;
    if (val.length >= 8)  score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val)) score++;

    const colors    = ['#ef4444','#f97316','#eab308','#22c55e'];
    const labels    = ['Sangat Lemah','Lemah','Sedang','Kuat'];
    const txtColors = ['#dc2626','#ea580c','#ca8a04','#16a34a'];

    bars.forEach((b, i) => b.style.background = i < score ? colors[score-1] : 'var(--gray-200,#e5e7eb)');
    label.textContent = labels[score-1] ?? '';
    label.style.color = txtColors[score-1] ?? 'var(--gray-400)';
}
</script>
@endsection
