{{--
    NetWatch — Switch: Tambah & Daftar
    File: resources/views/admin/switch/create.blade.php
    Extends: layouts/admin
--}}
@extends('layouts.admin')

@section('title', 'Tambah Switch')
@section('topbar-title', 'Manajemen Switch')
@section('search-placeholder', 'Cari switch, IP, lokasi...')

{{-- ============================================================
     CONTENT
============================================================ --}}
@section('content')

<div class="page-header">
  <div class="breadcrumb">
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6" stroke-width="2"/></svg>
    <span>Switch</span>
  </div>
  <div class="page-title">Tambah Switch</div>
  <div class="page-sub">Daftarkan perangkat switch baru ke dalam sistem monitoring</div>
</div>

{{-- Form Card --}}
<div class="card">
  <div class="card-header">
    <div class="card-header-icon">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/>
        <rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/>
        <circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/>
        <circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/>
      </svg>
    </div>
    <div>
      <div class="card-title">Informasi Switch</div>
      <div class="card-sub">Lengkapi semua data switch yang akan didaftarkan</div>
    </div>
  </div>

  <form method="POST" action="{{ route('admin.switch.store') }}" id="form-switch" novalidate>
    @csrf
    <div class="card-body">
      <div class="form-grid">

        <div class="form-group">
          <label class="form-label">Nama Switch <span class="required">*</span></label>
          <input type="text" class="form-input" name="name" id="input-name"
                 placeholder="cth. SW-Gedung-A-Lantai1"
                 value="{{ old('name') }}">
        </div>

        <div class="form-group">
          <label class="form-label">IP Address <span class="required">*</span></label>
          <input type="text" class="form-input mono" name="ip_address" id="input-ip"
                 placeholder="cth. 192.168.1.10"
                 value="{{ old('ip_address') }}">
        </div>

        <div class="form-group full">
          <label class="form-label">Lokasi <span class="required">*</span></label>
          <div class="location-row">
            <select class="form-select" name="location_id" id="input-location">
              <option value="">-- Pilih Lokasi --</option>
              @foreach($locations as $location)
              <option value="{{ $location->id }}"
                {{ old('location_id') == $location->id ? 'selected' : '' }}>
                {{ $location->building }} — {{ $location->floor }} — {{ $location->room }}
              </option>
              @endforeach
            </select>
            <button type="button" class="btn-add-location"
                    onclick="openModal('modal-location')"
                    title="Tambah Lokasi Baru">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18">
                <line x1="12" y1="5" x2="12" y2="19" stroke-width="2.5"/>
                <line x1="5" y1="12" x2="19" y2="12" stroke-width="2.5"/>
              </svg>
            </button>
          </div>
        </div>

      </div>
    </div>
    <div class="form-footer">
      <button class="btn btn-ghost" type="reset" id="btn-reset-switch">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10" stroke-width="2"/><path d="M3.51 15a9 9 0 1 0 .49-3.96" stroke-width="2"/></svg>
        Reset
      </button>
      <button class="btn btn-primary" type="submit">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
        Tambahkan Switch
      </button>
    </div>
  </form>
</div>

{{-- Divider --}}
<div class="section-divider">
  <div class="divider-line"></div>
  <div class="divider-label">Daftar Switch Terdaftar</div>
  <div class="divider-line"></div>
</div>

{{-- Table Card --}}
<div class="card">
<div class="table-toolbar">
  <div class="table-info">
    Menampilkan <strong id="count-label">{{ $switches->count() }}</strong> switch terdaftar
  </div>
  <div style="display:flex; align-items:center; gap:8px; margin-left:auto;">
    <a href="{{ route('admin.switch.export.csv') }}"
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
    <a href="{{ route('admin.switch.export.sql') }}"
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
             onkeyup="filterTable(this.value, 'switch-tbody')">
    </div>
  </div>
</div>
  <div class="table-wrap">
    <table id="switch-table">
      <thead>
        <tr>
          <th>No</th><th>Code</th><th>Nama Switch</th><th>IP Address</th>
          <th>Lokasi</th><th>Status</th><th>Last Check</th><th>Dibuat</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody id="switch-tbody">
        @forelse($switches as $index => $sw)
        <!-- DEBUG: id={{ $sw->id }} is_active={{ var_export($sw->getRawOriginal('is_active'), true) }} -->
        {{-- Dim baris jika switch disabled --}}
        <tr style="{{ intval($sw->is_active) === 0 ? 'opacity:0.45;' : '' }}">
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
          <td><span class="td-code">{{ $sw->code }}</span></td>
          <td><strong>{{ $sw->name }}</strong></td>
          <td><span class="td-ip">{{ $sw->ip_address }}</span></td>
          <td>
            {{ $sw->location->building ?? '-' }}
            — {{ $sw->location->floor ?? '-' }}
            — {{ $sw->location->room ?? '-' }}
          </td>
          <td>
            @if(intval($sw->is_active) === 0)
              <span class="badge badge-unknown"><span class="badge-dot"></span>DISABLED</span>
            @else
              @php $status = strtolower($sw->display_status ?? 'unknown'); @endphp
              @if($status === 'up')
                <span class="badge badge-up"><span class="badge-dot"></span>UP</span>
              @elseif($status === 'down')
                <span class="badge badge-down"><span class="badge-dot"></span>DOWN</span>
              @elseif(in_array($status, ['abnormal','anomaly']))
                <span class="badge badge-anomaly"><span class="badge-dot"></span>ANOMALY</span>
              @else
                <span class="badge badge-unknown"><span class="badge-dot"></span>UNKNOWN</span>
              @endif
            @endif
          </td>
          <td style="font-size:12.5px;color:var(--gray-500)">
            {{ $sw->last_check ? \Carbon\Carbon::parse($sw->last_check)->format('Y-m-d H:i') : '—' }}
          </td>
          <td style="font-size:12.5px;color:var(--gray-500)">
            {{ $sw->created_at->format('Y-m-d') }}
          </td>
          <td>
            <div class="action-group">
              <button class="action-btn edit btn-edit" title="Edit Switch"
                data-id="{{ $sw->id }}"
                data-name="{{ $sw->name }}"
                data-ip="{{ $sw->ip_address }}"
                data-location="{{ $sw->location_id }}"
                data-active="{{ intval($sw->is_active) }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke-width="2"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke-width="2"/></svg>
              </button>
              <button class="action-btn detail btn-detail" title="Detail Switch"
                data-id="{{ $sw->id }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/><line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/></svg>
              </button>
            </div>
          </td>
        </tr>
        @empty
        <tr><td colspan="9">
          <div class="empty-state">
            <div class="empty-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/><rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/></svg></div>
            <div class="empty-title">Belum ada switch terdaftar</div>
            <div class="empty-desc">Switch yang ditambahkan akan muncul di sini secara otomatis.</div>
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

{{-- Modal: Tambah Lokasi --}}
<div class="modal-overlay" id="modal-location">
  <div class="modal modal-sm">
    <div class="modal-header">
      <div class="modal-header-info">
        <div class="modal-title">Tambah Lokasi Baru</div>
        <div class="modal-subtitle">Lokasi akan langsung tersedia di dropdown</div>
      </div>
      <button class="modal-close" onclick="closeModal('modal-location')">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div id="loc-modal-alert" style="display:none;margin-bottom:12px;padding:10px 12px;border-radius:8px;font-size:13px;"></div>
      <div class="form-grid" style="grid-template-columns:1fr;gap:14px;">
        <div class="form-group" id="fg-loc-gedung">
          <label class="form-label">Nama Gedung <span class="required">*</span></label>
          <input type="text" class="form-input" placeholder="cth. Gedung A" id="loc-gedung">
        </div>
        <div class="form-group">
          <label class="form-label">Lantai</label>
          <input type="text" class="form-input" placeholder="cth. Lantai 2" id="loc-lantai">
        </div>
        <div class="form-group" id="fg-loc-ruangan">
          <label class="form-label">Ruangan <span class="required">*</span></label>
          <input type="text" class="form-input" placeholder="cth. Ruang Server" id="loc-ruangan">
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-location')">Batal</button>
      <button class="btn btn-primary btn-sm" id="btn-simpan-lokasi" onclick="simpanLokasi()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
        Simpan Lokasi
      </button>
    </div>
  </div>
</div>

{{-- Modal: Edit Switch --}}
<div class="modal-overlay" id="modal-edit">
  <div class="modal modal-md">
    <div class="modal-header">
      <div class="modal-header-info">
        <div class="modal-title">Edit Switch</div>
        <div class="modal-subtitle" id="edit-subtitle">Ubah informasi perangkat switch</div>
      </div>
      <button class="modal-close" onclick="closeModal('modal-edit')">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="edit-idx">
      <div class="form-grid" style="gap:16px;">
        <div class="form-group">
          <label class="form-label">Nama Switch <span class="required">*</span></label>
          <input type="text" class="form-input" id="edit-nama">
        </div>
        <div class="form-group">
          <label class="form-label">IP Address <span class="required">*</span></label>
          <input type="text" class="form-input mono" id="edit-ip">
        </div>
        <div class="form-group full">
          <label class="form-label">Lokasi <span class="required">*</span></label>
          <select class="form-select" id="edit-lokasi"></select>
        </div>

        {{-- Toggle Enable / Disable --}}
        <div class="form-group full" style="margin-top:4px;">
          <label class="form-label">Status Monitoring</label>
          <div style="display:flex;align-items:center;gap:12px;margin-top:6px;">
            <button type="button" id="btn-toggle-active" onclick="toggleActive()"
                    style="display:inline-flex;align-items:center;gap:8px;padding:8px 18px;
                           border-radius:8px;border:1.5px solid;font-size:13px;font-weight:600;
                           cursor:pointer;transition:all .2s;outline:none;">
            </button>
            <span id="toggle-desc" style="font-size:12px;color:var(--gray-400);"></span>
          </div>
        </div>

      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-edit')">Batal</button>
      <button class="btn btn-primary btn-sm" onclick="simpanEdit()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
        Simpan Perubahan
      </button>
    </div>
  </div>
</div>

{{-- Modal: Detail Switch --}}
<div class="modal-overlay" id="modal-detail">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-header-info">
        <div class="modal-title" id="detail-nama">—</div>
        <div class="modal-subtitle" id="detail-ip">—</div>
      </div>
      <button class="modal-close" onclick="closeModal('modal-detail')">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div class="detail-meta">
        <div class="detail-item"><div class="detail-label">IP Address</div><div class="detail-value mono" id="d-ip">—</div></div>
        <div class="detail-item"><div class="detail-label">Lokasi</div><div class="detail-value" id="d-lokasi">—</div></div>
        <div class="detail-item"><div class="detail-label">Status Terakhir</div><div id="d-status">—</div></div>
        <div class="detail-item"><div class="detail-label">Last Check</div><div class="detail-value" id="d-lastcheck">—</div></div>
      </div>
      <div class="modal-divider"></div>
      <div class="modal-section-title">Riwayat Monitoring</div>
      <div style="overflow-x:auto;">
        <table class="modal-table">
          <thead><tr><th>#</th><th>Waktu</th><th>Status</th><th>Latency</th></tr></thead>
          <tbody id="detail-tbody"></tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-detail')">Tutup</button>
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
        switchDetail  : "{{ route('admin.switch.detail.ajax', ':id') }}",
        switchUpdate  : "{{ url('/admin/switch') }}/:id",
        switchToggle : "{{ url('/admin/switch') }}/:id/toggle-active",
        locationStore : "{{ route('admin.location.ajax') }}",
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
// ── State toggle active ────────────────────────────────────────
var _editIsActive = true;

document.addEventListener('DOMContentLoaded', function () {

    // ── Sortable drag & drop ───────────────────────────────────
    var tbody = document.getElementById('switch-tbody');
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

    // ── Reset: bersihkan inline-error ─────────────────────────
    var btnReset = document.getElementById('btn-reset-switch');
    if (btnReset) {
        btnReset.addEventListener('click', function () {
            clearSwitchErrors();
        });
    }

    // ── Custom validation form tambah switch ──────────────────
    var form = document.getElementById('form-switch');
    if (form) {
        form.addEventListener('submit', function (e) {
            clearSwitchErrors();
            var name     = document.getElementById('input-name');
            var ip       = document.getElementById('input-ip');
            var location = document.getElementById('input-location');
            var hasError = false;

            if (!name.value.trim()) {
                showSwitchError(name, 'Nama Switch wajib diisi.');
                hasError = true;
            }
            if (!ip.value.trim()) {
                showSwitchError(ip, 'IP Address wajib diisi.');
                hasError = true;
            }
            if (!location.value) {
                showSwitchError(location, 'Lokasi wajib dipilih.');
                hasError = true;
            }

            if (hasError) e.preventDefault();
        });
    }

    // ── Buka modal edit & isi field ───────────────────────────
    document.querySelectorAll('.btn-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id       = this.dataset.id;
            var name     = this.dataset.name;
            var ip       = this.dataset.ip;
            var locId    = this.dataset.location;
            var isActive = this.dataset.active !== '0';

            document.getElementById('edit-idx').value  = id;
            document.getElementById('edit-nama').value = name;
            document.getElementById('edit-ip').value   = ip;
            document.getElementById('edit-subtitle').textContent = 'Edit: ' + name;

            // Clone opsi dari dropdown form tambah
            var srcSelect  = document.getElementById('input-location');
            var editSelect = document.getElementById('edit-lokasi');
            editSelect.innerHTML = '';
            Array.from(srcSelect.options).forEach(function (opt) {
                if (opt.value === '') return;
                var o = new Option(opt.text, opt.value, false, opt.value == locId);
                editSelect.appendChild(o);
            });

            // Set UI toggle sesuai status is_active switch
            setToggleUI(isActive);

            openModal('modal-edit');
        });
    });

});

// ── Toggle UI helper ──────────────────────────────────────────
function setToggleUI(isActive) {
    _editIsActive = isActive;
    var btn  = document.getElementById('btn-toggle-active');
    var desc = document.getElementById('toggle-desc');
    if (!btn) return;

    if (isActive) {
        btn.innerHTML      = '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><polyline points="20 6 9 17 4 12" stroke-width="2.5"/></svg> Enabled';
        btn.style.background   = '#f0fdf4';
        btn.style.borderColor  = '#86efac';
        btn.style.color        = '#16a34a';
        desc.textContent = 'Switch aktif — akan dimonitor & di-ping secara otomatis.';
    } else {
        btn.innerHTML      = '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2.5"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2.5"/></svg> Disabled';
        btn.style.background   = '#fef2f2';
        btn.style.borderColor  = '#fca5a5';
        btn.style.color        = '#dc2626';
        desc.textContent = 'Switch dinonaktifkan — ping tidak akan dijalankan.';
    }
}

function toggleActive() {
    setToggleUI(!_editIsActive);
}

// ── Inline error helper ────────────────────────────────────────
function showSwitchError(input, message) {
    input.style.borderColor = 'var(--red-500, #ef4444)';
    input.style.boxShadow   = '0 0 0 3px rgba(239,68,68,0.15)';

    var el = document.createElement('div');
    el.className   = 'sw-inline-error';
    el.textContent = message;
    el.style.cssText = 'font-size:12px;color:#ef4444;font-weight:500;margin-top:5px;';

    var group = input.closest('.form-group');
    group.appendChild(el);

    input.addEventListener('change', function () {
        input.style.borderColor = '';
        input.style.boxShadow   = '';
        var err = group.querySelector('.sw-inline-error');
        if (err) err.remove();
    }, { once: true });

    input.addEventListener('input', function () {
        input.style.borderColor = '';
        input.style.boxShadow   = '';
        var err = group.querySelector('.sw-inline-error');
        if (err) err.remove();
    }, { once: true });
}

function clearSwitchErrors() {
    document.querySelectorAll('.sw-inline-error').forEach(function (el) { el.remove(); });
    ['input-name','input-ip','input-location'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) { el.style.borderColor = ''; el.style.boxShadow = ''; }
    });
}

// ── simpanLokasi ──────────────────────────────────────────────
function simpanLokasi() {
    document.querySelectorAll('.loc-modal-err').forEach(function(el){ el.remove(); });
    ['loc-gedung','loc-ruangan'].forEach(function(id){
        var el = document.getElementById(id);
        if (el) { el.style.borderColor = ''; el.style.boxShadow = ''; }
    });

    var gedung  = document.getElementById('loc-gedung');
    var lantai  = document.getElementById('loc-lantai');
    var ruangan = document.getElementById('loc-ruangan');
    var alert   = document.getElementById('loc-modal-alert');
    var btn     = document.getElementById('btn-simpan-lokasi');

    var hasError = false;
    if (!gedung.value.trim()) { showLocModalError(gedung, 'Nama Gedung wajib diisi.'); hasError = true; }
    if (!ruangan.value.trim()) { showLocModalError(ruangan, 'Ruangan wajib diisi.'); hasError = true; }
    if (hasError) return;

    btn.disabled    = true;
    btn.textContent = 'Menyimpan...';
    alert.style.display = 'none';

    fetch(window.NetWatch.routes.locationStore, {
        method : 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.NetWatch.csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ building: gedung.value.trim(), floor: lantai.value.trim() || null, room: ruangan.value.trim() })
    })
    .then(function(res) { return res.json().then(function(data){ return {status: res.status, data: data}; }); })
    .then(function(res) {
        btn.disabled  = false;
        btn.innerHTML = '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg> Simpan Lokasi';

        if (res.status === 201 || res.status === 200 || res.status === 409) {
            var loc   = res.data.location || res.data;
            var label = [loc.building, loc.floor, loc.room].filter(Boolean).join(' — ');
            document.querySelectorAll('select[name="location_id"], #edit-lokasi, #input-location').forEach(function(sel) {
                var exists = Array.from(sel.options).some(function(o){ return o.value == loc.id; });
                if (!exists) { var opt = document.createElement('option'); opt.value = loc.id; opt.text = label; sel.appendChild(opt); }
                if (sel.id === 'input-location') { sel.value = loc.id; sel.style.borderColor = ''; sel.style.boxShadow = ''; }
            });
            alert.style.display = 'block'; alert.style.background = '#f0fdf4'; alert.style.border = '1px solid #bbf7d0'; alert.style.color = '#15803d';
            alert.textContent = res.status === 409 ? 'Lokasi sudah ada dan telah dipilih di dropdown.' : 'Lokasi berhasil disimpan dan dipilih di dropdown.';
            setTimeout(function() { gedung.value = ''; lantai.value = ''; ruangan.value = ''; alert.style.display = 'none'; closeModal('modal-location'); }, 1200);
        } else {
            alert.style.display = 'block'; alert.style.background = '#fef2f2'; alert.style.border = '1px solid #fca5a5'; alert.style.color = '#dc2626';
            alert.textContent = res.data.message || 'Gagal menyimpan lokasi.';
        }
    })
    .catch(function() {
        btn.disabled  = false;
        btn.innerHTML = '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg> Simpan Lokasi';
        alert.style.display = 'block'; alert.style.background = '#fef2f2'; alert.style.border = '1px solid #fca5a5'; alert.style.color = '#dc2626';
        alert.textContent = 'Koneksi gagal. Coba lagi.';
    });
}

function showLocModalError(input, message) {
    input.style.borderColor = '#ef4444';
    input.style.boxShadow   = '0 0 0 3px rgba(239,68,68,0.15)';
    var el = document.createElement('div');
    el.className = 'loc-modal-err'; el.textContent = message;
    el.style.cssText = 'font-size:12px;color:#ef4444;font-weight:500;margin-top:5px;';
    input.closest('.form-group').appendChild(el);
    input.addEventListener('input', function(){
        input.style.borderColor = ''; input.style.boxShadow = '';
        var e = input.closest('.form-group').querySelector('.loc-modal-err');
        if (e) e.remove();
    }, { once: true });
}

// ── Simpan edit via AJAX & update baris tabel ─────────────────
function simpanEdit() {
    var id    = document.getElementById('edit-idx').value;
    var name  = document.getElementById('edit-nama').value.trim();
    var ip    = document.getElementById('edit-ip').value.trim();
    var locId = document.getElementById('edit-lokasi').value;

    if (!name || !ip || !locId) {
        alert('Semua field wajib diisi.');
        return;
    }

    var updateUrl = window.NetWatch.routes.switchUpdate.replace(':id', id);
    var toggleUrl = window.NetWatch.routes.switchToggle.replace(':id', id);

    // 1. Update data switch
    fetch(updateUrl, {
        method : 'PUT',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.NetWatch.csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ name: name, ip_address: ip, location_id: locId })
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (!data.success) { alert(data.message || 'Gagal menyimpan.'); return Promise.reject('stop'); }

        // 2. Update is_active
        return fetch(toggleUrl, {
            method : 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.NetWatch.csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ is_active: _editIsActive })
        });
    })
    .then(function(res) { return res ? res.json() : null; })
    .then(function(data) {
        if (!data) return;

        // Update DOM tabel
        var editBtn = document.querySelector('.btn-edit[data-id="' + id + '"]');
        if (editBtn) {
            editBtn.dataset.name     = name;
            editBtn.dataset.ip       = ip;
            editBtn.dataset.location = locId;
            editBtn.dataset.active   = _editIsActive ? '1' : '0';

            var row = editBtn.closest('tr');

            // Opacity baris
            row.style.opacity = _editIsActive ? '1' : '0.45';

            // Nama Switch
            row.cells[2].innerHTML = '<strong>' + name + '</strong>';

            // IP Address
            row.cells[3].innerHTML = '<span class="td-ip">' + ip + '</span>';

            // Lokasi
            var editSelect = document.getElementById('edit-lokasi');
            var locLabel   = editSelect.options[editSelect.selectedIndex]
                             ? editSelect.options[editSelect.selectedIndex].text : '-';
            row.cells[4].textContent = locLabel;

            // Badge status — jika disabled, tampilkan DISABLED
            var statusCell = row.cells[5];
            if (!_editIsActive) {
                statusCell.innerHTML = '<span class="badge badge-unknown"><span class="badge-dot"></span>DISABLED</span>';
            } else {
                // Kembalikan badge status asli (ambil dari data sebelumnya jika ada, atau biarkan sampai ping berikutnya)
                var currentBadge = statusCell.querySelector('.badge');
                if (currentBadge && currentBadge.textContent.trim() === 'DISABLED') {
                    statusCell.innerHTML = '<span class="badge badge-unknown"><span class="badge-dot"></span>UNKNOWN</span>';
                }
            }
        }

        closeModal('modal-edit');
        // Pindahkan baris disabled ke bawah, enabled ke atas
        var tbody = document.getElementById('switch-tbody');
        var rows  = Array.from(tbody.querySelectorAll('tr'));

        rows.sort(function(a, b) {
            var aBtn = a.querySelector('.btn-edit');
            var bBtn = b.querySelector('.btn-edit');
            if (!aBtn || !bBtn) return 0;
            var aActive = aBtn.dataset.active === '1' ? 1 : 0;
            var bActive = bBtn.dataset.active === '1' ? 1 : 0;
            return bActive - aActive; // enabled (1) di atas, disabled (0) di bawah
        });

        // Re-append bariss sesuai urutan baru
        rows.forEach(function(row) { tbody.appendChild(row); });

        // Update nomor urut
        tbody.querySelectorAll('tr').forEach(function(row, i) {
            var num = row.querySelector('.row-number');
            if (num) num.textContent = i + 1;
        });
    })
    .catch(function(err) {
        if (err !== 'stop') alert('Koneksi gagal. Coba lagi.');
    });
}

// ── Detail Switch: render tabel riwayat dengan latency ────────
function renderDetailTbody(logs) {
    var tbody = document.getElementById('detail-tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!logs || logs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--gray-400);padding:16px;">Belum ada data hari ini</td></tr>';
        return;
    }

    logs.forEach(function(log, i) {
        var status   = (log.status || '').toLowerCase();
        var badgeCls = status === 'up' ? 'badge-up' : (status === 'down' ? 'badge-down' : 'badge-unknown');
        var label    = status.toUpperCase();

        var latency = (log.latency !== null && log.latency !== undefined)
            ? '<span style="font-family:var(--font-mono,monospace);font-size:12px;">' + log.latency + ' ms</span>'
            : '<span style="color:var(--gray-400)">—</span>';

        var waktu = log.checked_at
            ? new Date(log.checked_at).toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', second:'2-digit'})
            : '—';

        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td>' + (i + 1) + '</td>' +
            '<td style="font-size:12.5px;">' + waktu + '</td>' +
            '<td><span class="badge ' + badgeCls + '"><span class="badge-dot"></span>' + label + '</span></td>' +
            '<td>' + latency + '</td>';
        tbody.appendChild(tr);
    });
}
</script>
@endsection
