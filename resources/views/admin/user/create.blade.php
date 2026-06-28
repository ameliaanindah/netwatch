@extends('layouts.admin')

@section('title', 'Tambah User')
@section('topbar-title', 'Manajemen User')
@section('search-placeholder', 'Cari user, nama...')

@section('content')

<div class="page-header">
  <div class="breadcrumb">
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6" stroke-width="2"/></svg>
    <span>User</span>
  </div>
  <div class="page-title">Tambah User</div>
  <div class="page-sub">Daftarkan akun pengguna baru ke dalam sistem monitoring</div>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-header-icon">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke-width="2"/>
        <circle cx="12" cy="7" r="4" stroke-width="2"/>
      </svg>
    </div>
    <div>
      <div class="card-title">Informasi User</div>
      <div class="card-sub">Lengkapi semua data pengguna yang akan didaftarkan</div>
    </div>
  </div>

  <form method="POST" action="{{ route('admin.user.store') }}" id="form-user" novalidate>
    @csrf
    <div class="card-body">
      <div class="form-grid">

        <div class="form-group">
          <label class="form-label">Nama Lengkap <span class="required">*</span></label>
          <input type="text" class="form-input" name="name" id="inp-name"
                 placeholder="cth. Budi Santoso"
                 value="{{ old('name') }}">
        </div>

        <div class="form-group">
          <label class="form-label">Username <span class="required">*</span></label>
          <input type="text" class="form-input mono" name="user" id="inp-user"
                 placeholder="cth. budi123"
                 value="{{ old('user') }}"
                 maxlength="20"
                 @error('user') style="border-color:#ef4444;box-shadow:0 0 0 3px rgba(239,68,68,0.15)" @enderror>
          @error('user')
              <div class="u-err">{{ $message }}</div>
              <div class="u-err-sub">Gunakan username lain yang belum terdaftar.</div>
          @enderror
        </div>

        <div class="form-group">
          <label class="form-label">Password <span class="required">*</span></label>
          <input type="password" class="form-input" name="password"
                 placeholder="Min. 8 karakter"
                 id="inp-password" autocomplete="new-password">
        </div>

        <div class="form-group">
          <label class="form-label">Konfirmasi Password <span class="required">*</span></label>
          <input type="password" class="form-input" name="password_confirmation"
                 placeholder="Ulangi password"
                 id="inp-password-confirm" autocomplete="new-password">
        </div>

        <div class="form-group full">
          <label class="form-label">Role <span class="required">*</span></label>
          <select class="form-select" name="role" id="inp-role">
            <option value="">-- Pilih Role --</option>
            <option value="admin"  {{ old('role') === 'admin'  ? 'selected' : '' }}>Admin</option>
            <option value="viewer" {{ old('role') === 'viewer' ? 'selected' : '' }}>Viewer</option>
          </select>
        </div>

      </div>
    </div>
    <div class="form-footer">
      <button class="btn btn-ghost" type="button" id="btn-reset-user">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10" stroke-width="2"/><path d="M3.51 15a9 9 0 1 0 .49-3.96" stroke-width="2"/></svg>
        Reset
      </button>
      <button class="btn btn-primary" type="submit">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
        Tambahkan User
      </button>
    </div>
  </form>
</div>

<div class="section-divider">
  <div class="divider-line"></div>
  <div class="divider-label">Daftar User Terdaftar</div>
  <div class="divider-line"></div>
</div>

<div class="card">
  <div class="table-toolbar">
    <div class="table-info">
      Menampilkan <strong id="count-label">{{ $users->count() }}</strong> user terdaftar
    </div>
    <div style="display:flex; align-items:center; gap:8px; margin-left:auto;">
      <a href="{{ route('admin.user.export.csv') }}"
         style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;
                color:var(--green-600);background:var(--green-50);border:1px solid #bbf7d0;
                padding:5px 12px;border-radius:7px;text-decoration:none;">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" stroke-width="2"/>
          <polyline points="7 10 12 15 17 10" stroke-width="2"/>
          <line x1="12" y1="15" x2="12" y2="3" stroke-width="2"/>
        </svg>
        Export CSV
      </a>
      <a href="{{ route('admin.user.export.sql') }}"
         style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;
                color:var(--gray-600);background:var(--gray-100);border:1px solid var(--gray-200);
                padding:5px 12px;border-radius:7px;text-decoration:none;">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" stroke-width="2"/>
          <polyline points="7 10 12 15 17 10" stroke-width="2"/>
          <line x1="12" y1="15" x2="12" y2="3" stroke-width="2"/>
        </svg>
        Export SQL
      </a>
      <div class="table-search">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8" stroke-width="2"/><line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"/></svg>
        <input type="text" placeholder="Filter tabel..."
               onkeyup="filterTable(this.value, 'user-tbody')">
      </div>
    </div>
  </div>

  <div class="table-wrap">
    <table id="user-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Nama Lengkap</th>
          <th>Username</th>
          <th>Role</th>
          <th>Status</th>
          <th>Dibuat</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="user-tbody">
        @forelse($users as $index => $user)
        <tr>
          <td>
            <div class="drag-handle" title="Seret untuk memindahkan baris">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="9"  cy="5"  r="1.2" fill="currentColor" stroke="none"/>
                <circle cx="15" cy="5"  r="1.2" fill="currentColor" stroke="none"/>
                <circle cx="9"  cy="12" r="1.2" fill="currentColor" stroke="none"/>
                <circle cx="15" cy="12" r="1.2" fill="currentColor" stroke="none"/>
                <circle cx="9"  cy="19" r="1.2" fill="currentColor" stroke="none"/>
                <circle cx="15" cy="19" r="1.2" fill="currentColor" stroke="none"/>
              </svg>
              <span class="row-number">{{ $index + 1 }}</span>
            </div>
          </td>
          <td><strong>{{ $user->name }}</strong></td>
          <td><span class="td-ip">{{ $user->user }}</span></td>
          <td>
            @if($user->role === 'admin')
              <span class="badge badge-up"><span class="badge-dot"></span>Admin</span>
            @else
              <span class="badge badge-unknown"><span class="badge-dot"></span>Viewer</span>
            @endif
          </td>
          <td>
            <button
                class="btn-toggle-status toggle-switch"
                data-id="{{ $user->id }}"
                data-status="{{ $user->status_user }}"
                title="Klik untuk ubah status">
                <div class="toggle-track {{ $user->status_user === 'enabled' ? 'is-on' : '' }}">
                  <div class="toggle-thumb"></div>
                </div>
                <span class="toggle-label {{ $user->status_user === 'enabled' ? 'is-on' : '' }} status-label">
                  {{ $user->status_user === 'enabled' ? 'Enabled' : 'Disabled' }}
                </span>
            </button>
          </td>
          <td style="font-size:12.5px;color:var(--gray-500)">
            {{ $user->created_at->format('Y-m-d') }}
          </td>
          <td>
            <div class="action-group">
              <button class="action-btn edit btn-edit-user" title="Edit User"
                data-id="{{ $user->id }}"
                data-name="{{ $user->name }}"
                data-user="{{ $user->user }}"
                data-role="{{ $user->role }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke-width="2"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke-width="2"/></svg>
              </button>
            </div>
          </td>
        </tr>
        @empty
        <tr><td colspan="7">
          <div class="empty-state">
            <div class="empty-icon">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke-width="2"/>
                <circle cx="12" cy="7" r="4" stroke-width="2"/>
              </svg>
            </div>
            <div class="empty-title">Belum ada user terdaftar</div>
            <div class="empty-desc">User yang ditambahkan akan muncul di sini secara otomatis.</div>
          </div>
        </td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@endsection

@section('modals')

<div class="modal-overlay" id="modal-edit-user">
  <div class="modal modal-md">
    <div class="modal-header">
      <div class="modal-header-info">
        <div class="modal-title">Edit User</div>
        <div class="modal-subtitle">Ubah informasi akun pengguna</div>
      </div>
      <button class="modal-close" onclick="closeModal('modal-edit-user')">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="edit-user-id">
      <div class="form-grid" style="gap:16px;">

        <div class="form-group">
          <label class="form-label">Nama Lengkap <span class="required">*</span></label>
          <input type="text" class="form-input" id="edit-user-name" placeholder="Nama Lengkap">
        </div>

        <div class="form-group">
          <label class="form-label">Username <span class="required">*</span></label>
          <input type="text" class="form-input mono" id="edit-user-user" placeholder="Username" maxlength="20">
        </div>

        <div class="form-group full">
          <label class="form-label">Password Baru <span style="color:var(--gray-400);font-weight:400;">(kosongkan jika tidak diubah)</span></label>
          <div class="input-password-wrap">
            <input type="password" class="form-input" id="edit-user-password"
                   placeholder="Isi jika ingin ganti password">
            <button type="button" class="btn-toggle-pw" onclick="togglePw('edit-user-password', this)" title="Tampilkan Password">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
                <circle cx="12" cy="12" r="3" stroke-width="2"/>
              </svg>
            </button>
          </div>
        </div>

        {{-- Konfirmasi Password Baru — muncul otomatis saat password diisi --}}
        <div class="form-group full" id="wrap-edit-pw-confirm" style="display:none;">
          <label class="form-label">Konfirmasi Password Baru <span class="required">*</span></label>
          <div class="input-password-wrap">
            <input type="password" class="form-input" id="edit-user-password-confirm"
                   placeholder="Ulangi password baru">
            <button type="button" class="btn-toggle-pw" onclick="togglePw('edit-user-password-confirm', this)" title="Tampilkan Password">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
                <circle cx="12" cy="12" r="3" stroke-width="2"/>
              </svg>
            </button>
          </div>
          <div class="u-err" id="err-edit-pw-confirm" style="display:none;"></div>
        </div>

        <div class="form-group full">
          <label class="form-label">Role <span class="required">*</span></label>
          <select class="form-select" id="edit-user-role">
            <option value="admin">Admin</option>
            <option value="viewer">Viewer</option>
          </select>
        </div>

      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-edit-user')">Batal</button>
      <button class="btn btn-primary btn-sm" onclick="simpanEditUser()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
        Simpan Perubahan
      </button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal-delete-user">
  <div class="modal modal-sm">
    <div class="modal-header">
      <div class="modal-header-info">
        <div class="modal-title" style="color:var(--red-600,#dc2626)">Hapus User</div>
        <div class="modal-subtitle">Tindakan ini tidak dapat dibatalkan</div>
      </div>
      <button class="modal-close" onclick="closeModal('modal-delete-user')">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div style="display:flex;flex-direction:column;align-items:center;gap:12px;padding:8px 0 4px;">
        <div style="width:52px;height:52px;border-radius:50%;background:var(--red-50,#fef2f2);display:flex;align-items:center;justify-content:center;">
          <svg fill="none" stroke="#dc2626" viewBox="0 0 24 24" width="26" height="26">
            <polyline points="3 6 5 6 21 6" stroke-width="2"/>
            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" stroke-width="2"/>
            <path d="M10 11v6M14 11v6" stroke-width="2"/>
            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" stroke-width="2"/>
          </svg>
        </div>
        <p style="margin:0;text-align:center;font-size:14px;color:var(--gray-600)">
          Yakin ingin menghapus user <strong id="delete-user-name">—</strong>?<br>
          Data akan dihapus secara permanen.
        </p>
      </div>
      <input type="hidden" id="delete-user-id">
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-delete-user')">Batal</button>
      <button class="btn btn-sm" id="btn-confirm-delete"
        style="background:var(--red-600,#dc2626);color:#fff;border:none;cursor:pointer;"
        onclick="konfirmasiHapus()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><polyline points="3 6 5 6 21 6" stroke-width="2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" stroke-width="2"/></svg>
        Ya, Hapus
      </button>
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
.toggle-switch {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  cursor: pointer;
  background: none;
  border: none;
  padding: 0;
  font-family: inherit;
}
.toggle-track {
  position: relative;
  width: 40px;
  height: 22px;
  border-radius: 999px;
  background: #d1d5db;
  transition: background 0.25s ease;
  flex-shrink: 0;
}
.toggle-track.is-on { background: #22c55e; }
.toggle-thumb {
  position: absolute;
  top: 3px;
  left: 3px;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 1px 3px rgba(0,0,0,0.2);
  transition: transform 0.25s ease;
}
.toggle-track.is-on .toggle-thumb { transform: translateX(18px); }
.toggle-label {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--gray-400);
  transition: color 0.2s;
}
.toggle-label.is-on { color: #16a34a; }

.input-password-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.input-password-wrap .form-input { padding-right: 40px; width: 100%; }
.btn-toggle-pw {
  position: absolute;
  right: 10px;
  background: none;
  border: none;
  cursor: pointer;
  padding: 4px;
  color: var(--gray-400);
  display: flex;
  align-items: center;
  transition: color .2s;
}
.btn-toggle-pw:hover { color: var(--gray-700); }
.action-btn.delete { color: var(--red-500, #ef4444); }
.action-btn.delete:hover {
  background: var(--red-50, #fef2f2);
  color: var(--red-600, #dc2626);
}
.btn-toggle-status { font-family: inherit; cursor: pointer; border: none; }

.u-err {
  font-size: 12px;
  color: #ef4444;
  font-weight: 500;
  margin-top: 5px;
}
.u-err-sub {
  font-size: 11.5px;
  color: #f87171;
  margin-top: 1px;
}
</style>
@endpush

@section('scripts')
<script>
window.NetWatchUser = {
    routes: {
        userUpdate      : "{{ url('/admin/user') }}/:id",
        userDelete      : "{{ url('/admin/user') }}/:id",
        userToggleStatus: "{{ url('/admin/user') }}/:id/toggle-status",
    },
    csrfToken: "{{ csrf_token() }}",
    flash: {
        success: "{{ addslashes(session('success') ?? '') }}",
        error:   "{{ addslashes(session('error') ?? '') }}",
        valErr:  "{{ $errors->any() ? addslashes($errors->first()) : '' }}"
    }
};
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Sortable ───────────────────────────────────────────────
    var tbody = document.getElementById('user-tbody');
    if (tbody && typeof Sortable !== 'undefined') {
        Sortable.create(tbody, {
            handle     : '.drag-handle',
            animation  : 180,
            ghostClass : 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            dragClass  : 'sortable-drag',
            onEnd: function () {
                tbody.querySelectorAll('tr').forEach(function (row, i) {
                    var num = row.querySelector('.row-number');
                    if (num) num.textContent = i + 1;
                });
            }
        });
    }

    // ── Tombol Reset ───────────────────────────────────────────
    var btnReset = document.getElementById('btn-reset-user');
    if (btnReset) {
        btnReset.addEventListener('click', function () {
            document.getElementById('inp-name').value             = '';
            document.getElementById('inp-user').value             = '';
            document.getElementById('inp-password').value         = '';
            document.getElementById('inp-password-confirm').value = '';
            document.getElementById('inp-role').value             = '';
            clearUserErrors();
        });
    }

    // ── Custom validation form tambah user ─────────────────────
    var form = document.getElementById('form-user');
    if (form) {
        form.addEventListener('submit', function (e) {
            clearUserErrors();
            var hasError = false;

            var name   = document.getElementById('inp-name');
            var user   = document.getElementById('inp-user');
            var pw     = document.getElementById('inp-password');
            var pwConf = document.getElementById('inp-password-confirm');
            var role   = document.getElementById('inp-role');

            if (!name.value.trim()) {
                showUserError(name, 'Nama Lengkap wajib diisi.');
                hasError = true;
            }
            if (!user.value.trim()) {
                showUserError(user, 'Username wajib diisi.');
                hasError = true;
            }
            if (!pw.value) {
                showUserError(pw, 'Password wajib diisi.');
                hasError = true;
            } else if (pw.value.length < 8) {
                showUserError(pw, 'Password minimal 8 karakter.');
                hasError = true;
            }
            if (pw.value && pw.value.length >= 8) {
                if (!pwConf.value) {
                    showUserError(pwConf, 'Konfirmasi password wajib diisi.');
                    hasError = true;
                } else if (pw.value !== pwConf.value) {
                    showUserError(pwConf, 'Konfirmasi password tidak cocok.');
                    hasError = true;
                }
            }
            if (!role.value) {
                showUserError(role, 'Role wajib dipilih.');
                hasError = true;
            }

            if (hasError) e.preventDefault();
        });
    }

    // ── Tampilkan/sembunyikan field konfirmasi password edit ───
    var editPwInput = document.getElementById('edit-user-password');
    if (editPwInput) {
        editPwInput.addEventListener('input', function () {
            var wrap         = document.getElementById('wrap-edit-pw-confirm');
            var errEl        = document.getElementById('err-edit-pw-confirm');
            var confirmInput = document.getElementById('edit-user-password-confirm');

            if (this.value.length > 0) {
                wrap.style.display = 'block';
            } else {
                wrap.style.display        = 'none';
                confirmInput.value        = '';
                errEl.style.display       = 'none';
                errEl.textContent         = '';
                confirmInput.style.borderColor = '';
                confirmInput.style.boxShadow   = '';
            }
        });
    }

    // ── Edit user modal ────────────────────────────────────────
    document.querySelectorAll('.btn-edit-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('edit-user-id').value       = this.dataset.id;
            document.getElementById('edit-user-name').value     = this.dataset.name;
            document.getElementById('edit-user-user').value     = this.dataset.user;
            document.getElementById('edit-user-role').value     = this.dataset.role;
            document.getElementById('edit-user-password').value = '';

            // Reset konfirmasi password
            document.getElementById('edit-user-password-confirm').value = '';
            document.getElementById('wrap-edit-pw-confirm').style.display  = 'none';
            document.getElementById('err-edit-pw-confirm').style.display   = 'none';
            document.getElementById('err-edit-pw-confirm').textContent     = '';
            document.getElementById('edit-user-password-confirm').style.borderColor = '';
            document.getElementById('edit-user-password-confirm').style.boxShadow   = '';

            openModal('modal-edit-user');
        });
    });

    // ── Delete user modal ──────────────────────────────────────
    document.querySelectorAll('.btn-delete-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('delete-user-id').value         = this.dataset.id;
            document.getElementById('delete-user-name').textContent = this.dataset.name;
            openModal('modal-delete-user');
        });
    });

    // ── Toggle status ──────────────────────────────────────────
    document.querySelectorAll('.btn-toggle-status').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id  = this.dataset.id;
            var el  = this;
            var url = window.NetWatchUser.routes.userToggleStatus.replace(':id', id);

            fetch(url, {
                method : 'POST',
                headers: {
                    'Content-Type' : 'application/json',
                    'X-CSRF-TOKEN' : window.NetWatchUser.csrfToken,
                    'Accept'       : 'application/json',
                },
                body: JSON.stringify({})
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    var isEnabled = data.status === 'enabled';
                    el.dataset.status = data.status;
                    var track = el.querySelector('.toggle-track');
                    var label = el.querySelector('.status-label');
                    track.classList.toggle('is-on', isEnabled);
                    label.classList.toggle('is-on', isEnabled);
                    label.textContent = isEnabled ? 'Enabled' : 'Disabled';
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message || 'Gagal mengubah status.', 'error');
                }
            })
            .catch(function () { showToast('Terjadi kesalahan jaringan.', 'error'); });
        });
    });

    // ── Flash messages ─────────────────────────────────────────
    var cfg = window.NetWatchUser;
    if (cfg.flash.success) showToast(cfg.flash.success, 'success');
    if (cfg.flash.error)   showToast(cfg.flash.error,   'error');
    if (cfg.flash.valErr)  showToast(cfg.flash.valErr,  'error');
});

// ── Helper: tampilkan inline error ────────────────────────────
function showUserError(input, message, subMessage) {
    input.style.borderColor = '#ef4444';
    input.style.boxShadow   = '0 0 0 3px rgba(239,68,68,0.15)';

    var group = input.closest('.form-group');

    var line1 = document.createElement('div');
    line1.className   = 'u-err';
    line1.textContent = message;
    group.appendChild(line1);

    if (subMessage) {
        var line2 = document.createElement('div');
        line2.className   = 'u-err-sub';
        line2.textContent = subMessage;
        group.appendChild(line2);
    }

    ['input','change'].forEach(function(ev) {
        input.addEventListener(ev, function () {
            input.style.borderColor = '';
            input.style.boxShadow   = '';
            group.querySelectorAll('.u-err, .u-err-sub').forEach(function(el){ el.remove(); });
        }, { once: true });
    });
}

// ── Helper: bersihkan semua error sekaligus ────────────────────
function clearUserErrors() {
    document.querySelectorAll('.u-err, .u-err-sub').forEach(function(el){ el.remove(); });
    ['inp-name','inp-user','inp-password','inp-password-confirm','inp-role'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) { el.style.borderColor = ''; el.style.boxShadow = ''; }
    });
}

// ── simpanEditUser ─────────────────────────────────────────────
function simpanEditUser() {
    var id           = document.getElementById('edit-user-id').value;
    var name         = document.getElementById('edit-user-name').value.trim();
    var user         = document.getElementById('edit-user-user').value.trim();
    var role         = document.getElementById('edit-user-role').value;
    var password     = document.getElementById('edit-user-password').value;
    var confirm      = document.getElementById('edit-user-password-confirm').value;
    var errEl        = document.getElementById('err-edit-pw-confirm');
    var confirmInput = document.getElementById('edit-user-password-confirm');

    // Reset error konfirmasi
    errEl.style.display            = 'none';
    errEl.textContent              = '';
    confirmInput.style.borderColor = '';
    confirmInput.style.boxShadow   = '';

    if (!name || !user || !role) {
        showToast('Nama, Username, dan Role wajib diisi.', 'error');
        return;
    }

    // Validasi password jika diisi
    if (password) {
        if (password.length < 8) {
            showToast('Password minimal 8 karakter.', 'error');
            return;
        }
        if (!confirm) {
            errEl.textContent              = 'Konfirmasi password wajib diisi.';
            errEl.style.display            = 'block';
            confirmInput.style.borderColor = '#ef4444';
            confirmInput.style.boxShadow   = '0 0 0 3px rgba(239,68,68,0.15)';
            return;
        }
        if (password !== confirm) {
            errEl.textContent              = 'Konfirmasi password tidak cocok.';
            errEl.style.display            = 'block';
            confirmInput.style.borderColor = '#ef4444';
            confirmInput.style.boxShadow   = '0 0 0 3px rgba(239,68,68,0.15)';
            return;
        }
    }

    var payload = { _method: 'PUT', name, user, role };
    if (password) payload.password = password;

    var url = window.NetWatchUser.routes.userUpdate.replace(':id', id);

    fetch(url, {
        method : 'POST',
        headers: {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : window.NetWatchUser.csrfToken,
            'Accept'       : 'application/json',
        },
        body: JSON.stringify(payload)
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            showToast('User berhasil diperbarui.', 'success');
            closeModal('modal-edit-user');
            setTimeout(function () { location.reload(); }, 900);
        } else {
            showToast(data.message || 'Gagal memperbarui user.', 'error');
        }
    })
    .catch(function () { showToast('Terjadi kesalahan jaringan.', 'error'); });
}

// ── konfirmasiHapus ────────────────────────────────────────────
function konfirmasiHapus() {
    var id  = document.getElementById('delete-user-id').value;
    var url = window.NetWatchUser.routes.userDelete.replace(':id', id);

    fetch(url, {
        method : 'POST',
        headers: {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : window.NetWatchUser.csrfToken,
            'Accept'       : 'application/json',
        },
        body: JSON.stringify({ _method: 'DELETE' })
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.success) {
            showToast('User berhasil dihapus.', 'success');
            closeModal('modal-delete-user');
            setTimeout(function () { location.reload(); }, 900);
        } else {
            showToast(data.message || 'Gagal menghapus user.', 'error');
        }
    })
    .catch(function () { showToast('Terjadi kesalahan jaringan.', 'error'); });
}

// ── togglePw ───────────────────────────────────────────────────
function togglePw(inputId, btn) {
    var inp = document.getElementById(inputId);
    if (!inp) return;
    var isHidden = inp.type === 'password';
    inp.type = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden
        ? `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
             <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" stroke-width="2"/>
             <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" stroke-width="2"/>
             <line x1="1" y1="1" x2="23" y2="23" stroke-width="2"/>
           </svg>`
        : `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
             <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
             <circle cx="12" cy="12" r="3" stroke-width="2"/>
           </svg>`;
}
</script>
@endsection
