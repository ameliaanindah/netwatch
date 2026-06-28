{{--
    NetWatch — Lokasi: Tambah & Daftar
    File: resources/views/admin/location/index.blade.php
    Extends: layouts/admin
--}}
@extends('layouts.admin')

@section('title', 'Manajemen Lokasi')
@section('topbar-title', 'Manajemen Lokasi')
@section('search-placeholder', 'Cari lokasi, gedung, ruangan...')

{{-- ============================================================
     CONTENT
============================================================ --}}
@section('content')

<div class="page-header">
  <div class="breadcrumb">
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6" stroke-width="2"/></svg>
    <span>Lokasi</span>
  </div>
  <div class="page-title">Tambah Lokasi</div>
  <div class="page-sub">Daftarkan lokasi pemasangan switch jaringan</div>
</div>

{{-- Form Card --}}
<div class="card">
  <div class="card-header">
    <div class="card-header-icon">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" stroke-width="2"/>
        <circle cx="12" cy="10" r="3" stroke-width="2"/>
      </svg>
    </div>
    <div>
      <div class="card-title">Informasi Lokasi</div>
      <div class="card-sub">Lengkapi data lokasi yang akan didaftarkan</div>
    </div>
  </div>

  {{-- UBAH: tambah id="form-location" dan novalidate --}}
  <form method="POST" action="{{ route('admin.location.store') }}" id="form-location" novalidate>
    @csrf
    <div class="card-body">
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Nama Gedung <span class="required">*</span></label>
          {{-- UBAH: hapus required --}}
          <input type="text" class="form-input" name="building" id="input-building"
                 placeholder="cth. Gedung A" value="{{ old('building') }}">
        </div>
        <div class="form-group">
          <label class="form-label">Lantai <span style="color:var(--gray-400);font-weight:400">(opsional)</span></label>
          <input type="text" class="form-input" name="floor"
                 placeholder="cth. Lantai 2" value="{{ old('floor') }}">
        </div>
        <div class="form-group">
          <label class="form-label">Ruangan <span class="required">*</span></label>
          {{-- UBAH: hapus required --}}
          <input type="text" class="form-input" name="room" id="input-room"
                 placeholder="cth. Ruang Server" value="{{ old('room') }}">
        </div>
        <div class="form-group">
          <label class="form-label">Deskripsi <span style="color:var(--gray-400);font-weight:400">(opsional)</span></label>
          <textarea class="form-input" name="description" rows="3"
                    placeholder="cth. Ruang server utama lantai 2 gedung A"
                    style="resize:vertical;min-height:80px;">{{ old('description') }}</textarea>
        </div>
      </div>
    </div>
    <div class="form-footer">
      <button class="btn btn-ghost" type="reset" id="btn-reset-loc">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10" stroke-width="2"/><path d="M3.51 15a9 9 0 1 0 .49-3.96" stroke-width="2"/></svg>
        Reset
      </button>
      <button class="btn btn-primary" type="submit">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
        Simpan Lokasi
      </button>
    </div>
  </form>
</div>

{{-- Divider --}}
<div class="section-divider">
  <div class="divider-line"></div>
  <div class="divider-label">Daftar Lokasi Terdaftar</div>
  <div class="divider-line"></div>
</div>

{{-- Table Card --}}
<div class="card">
<div class="table-toolbar">
  <div class="table-info">
    Menampilkan <strong id="count-label">{{ $locations->count() }}</strong> lokasi terdaftar
  </div>
  <div style="display:flex; align-items:center; gap:8px; margin-left:auto;">
    <a href="{{ route('admin.location.export.csv') }}"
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
    <a href="{{ route('admin.location.export.sql') }}"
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
             onkeyup="filterTable(this.value, 'location-tbody')">
    </div>
  </div>
</div>
  <div class="table-wrap">
    <table id="location-table" style="table-layout:fixed;width:100%">
      <thead>
        <tr>
          <th style="width:70px">No</th>
          <th style="width:22%">Gedung</th>
          <th style="width:12%">Lantai</th>
          <th style="width:14%">Ruangan</th>
          <th>Deskripsi</th>
          <th style="width:100px">Jml. Switch</th>
          <th style="width:100px">Dibuat</th>
          <th style="width:60px">Aksi</th>
        </tr>
      </thead>
      <tbody id="location-tbody">
        @forelse($locations as $index => $loc)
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
          <td><strong>{{ $loc->building }}</strong></td>
          <td>{{ $loc->floor ?? '—' }}</td>
          <td>{{ $loc->room }}</td>
          <td style="color:var(--gray-500);font-size:12.5px;white-space:normal;word-break:break-word;">
            {{ $loc->description ? \Illuminate\Support\Str::limit($loc->description, 60) : '—' }}
          </td>
          <td>
            <span class="badge badge-unknown" style="gap:4px;">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="11" height="11">
                <rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2.5"/>
                <rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2.5"/>
              </svg>
              {{ $loc->switches_count ?? $loc->switches->count() }}
            </span>
          </td>
          <td style="font-size:12.5px;color:var(--gray-500)">
            {{ optional($loc->created_at)->format('Y-m-d') ?? '-' }}
          </td>
          <td>
            <div class="action-group">
              <button class="action-btn edit btn-edit-loc" title="Edit Lokasi"
                data-id="{{ $loc->id }}"
                data-building="{{ $loc->building }}"
                data-floor="{{ $loc->floor }}"
                data-room="{{ $loc->room }}"
                data-description="{{ $loc->description }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke-width="2"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke-width="2"/></svg>
              </button>
            </div>
          </td>
        </tr>
        @empty
        <tr><td colspan="8">
          <div class="empty-state">
            <div class="empty-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" stroke-width="2"/><circle cx="12" cy="10" r="3" stroke-width="2"/></svg></div>
            <div class="empty-title">Belum ada lokasi terdaftar</div>
            <div class="empty-desc">Lokasi yang ditambahkan akan muncul di sini secara otomatis.</div>
          </div>
        </td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@endsection


{{-- ============================================================
     MODALS
============================================================ --}}
@section('modals')

<div class="modal-overlay" id="modal-edit-loc">
  <div class="modal modal-md">
    <div class="modal-header">
      <div class="modal-header-info">
        <div class="modal-title">Edit Lokasi</div>
        <div class="modal-subtitle" id="edit-loc-subtitle">Ubah informasi lokasi</div>
      </div>
      <button class="modal-close" onclick="closeModal('modal-edit-loc')">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="edit-loc-id">
      <div class="form-grid" style="gap:16px;">
        <div class="form-group">
          <label class="form-label">Nama Gedung <span class="required">*</span></label>
          <input type="text" class="form-input" id="edit-loc-building" placeholder="cth. Gedung A">
        </div>
        <div class="form-group">
          <label class="form-label">Lantai <span style="color:var(--gray-400);font-weight:400">(opsional)</span></label>
          <input type="text" class="form-input" id="edit-loc-floor" placeholder="cth. Lantai 2">
        </div>
        <div class="form-group">
          <label class="form-label">Ruangan <span class="required">*</span></label>
          <input type="text" class="form-input" id="edit-loc-room" placeholder="cth. Ruang Server">
        </div>
        <div class="form-group">
          <label class="form-label">Deskripsi <span style="color:var(--gray-400);font-weight:400">(opsional)</span></label>
          <textarea class="form-input" id="edit-loc-description" rows="3"
                    placeholder="cth. Ruang server utama lantai 2"
                    style="resize:vertical;min-height:80px;"></textarea>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-edit-loc')">Batal</button>
      <button class="btn btn-primary btn-sm" onclick="simpanEditLokasi()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
        Simpan Perubahan
      </button>
    </div>
  </div>
</div>

@endsection


{{-- ============================================================
     SCRIPTS
============================================================ --}}
@section('scripts')
<script>
window.NetWatch = {
    routes: {
        locationUpdate: "{{ url('/admin/location') }}/:id",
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
    var tbody = document.getElementById('location-tbody');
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

    // ── Reset: bersihkan inline-error saat tombol Reset diklik ─
    var btnReset = document.getElementById('btn-reset-loc');
    if (btnReset) {
        btnReset.addEventListener('click', function () {
            clearLocErrors();
        });
    }

    // ── Custom Validation form tambah lokasi ───────────────────
    var form = document.getElementById('form-location');
    if (form) {
        form.addEventListener('submit', function (e) {
            clearLocErrors();

            var building = document.getElementById('input-building');
            var room     = document.getElementById('input-room');
            var hasError = false;

            if (!building.value.trim()) {
                // Pesan dua baris: baris 1 = field error, baris 2 = info tambahan
                showLocError(building, 'Nama Gedung wajib diisi.', 'Lokasi tidak tersimpan.');
                hasError = true;
            }

            if (!room.value.trim()) {
                showLocError(room, 'Ruangan wajib diisi.');
                hasError = true;
            }

            if (hasError) e.preventDefault();
        });
    }
});

// Tampilkan pesan error di bawah input
function showLocError(input, message, subMessage) {
    input.style.borderColor = 'var(--red-500, #ef4444)';
    input.style.boxShadow   = '0 0 0 3px rgba(239,68,68,0.15)';

    var wrap = document.createElement('div');
    wrap.className = 'loc-inline-error';
    wrap.style.cssText = 'margin-top:5px;';

    var line1 = document.createElement('div');
    line1.textContent = message;
    line1.style.cssText = 'font-size:12px;color:#ef4444;font-weight:500;';
    wrap.appendChild(line1);

    // Baris kedua opsional (cth. "Lokasi tidak tersimpan.")
    if (subMessage) {
        var line2 = document.createElement('div');
        line2.textContent = subMessage;
        line2.style.cssText = 'font-size:11.5px;color:#f87171;margin-top:1px;';
        wrap.appendChild(line2);
    }

    input.closest('.form-group').appendChild(wrap);

    // Reset saat user mulai mengetik
    input.addEventListener('input', function () {
        input.style.borderColor = '';
        input.style.boxShadow   = '';
        var err = input.closest('.form-group').querySelector('.loc-inline-error');
        if (err) err.remove();
    }, { once: true });
}

// Hapus semua inline-error sekaligus
function clearLocErrors() {
    document.querySelectorAll('.loc-inline-error').forEach(function (el) { el.remove(); });
    ['input-building', 'input-room'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) { el.style.borderColor = ''; el.style.boxShadow = ''; }
    });
}
</script>
@endsection
