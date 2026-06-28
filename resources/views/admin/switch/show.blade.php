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

  <form method="POST" action="{{ route('admin.switch.store') }}">
    @csrf
    <div class="card-body">
      <div class="form-grid">

        <div class="form-group">
          <label class="form-label">Nama Switch <span class="required">*</span></label>
          <input type="text" class="form-input" name="name"
                 placeholder="cth. SW-Gedung-A-Lantai1"
                 value="{{ old('name') }}" required>
        </div>

        <div class="form-group">
          <label class="form-label">IP Address <span class="required">*</span></label>
          <input type="text" class="form-input mono" name="ip_address"
                 placeholder="cth. 192.168.1.10"
                 value="{{ old('ip_address') }}" required>
        </div>

        <div class="form-group full">
          <label class="form-label">Lokasi <span class="required">*</span></label>
          <div class="location-row">
            <select class="form-select" name="location_id" required>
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
      <button class="btn btn-ghost" type="reset">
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
    <div class="table-search">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8" stroke-width="2"/><line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"/></svg>
      <input type="text" placeholder="Filter tabel..."
             onkeyup="filterTable(this.value, 'switch-tbody')">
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
          <td><span class="td-code">{{ $sw->code }}</span></td>
          <td><strong>{{ $sw->name }}</strong></td>
          <td><span class="td-ip">{{ $sw->ip_address }}</span></td>
          <td>
            {{ $sw->location->building ?? '-' }}
            — {{ $sw->location->floor ?? '-' }}
            — {{ $sw->location->room ?? '-' }}
          </td>
          <td>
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
                data-location="{{ $sw->location_id }}">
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
     MODALS (khusus halaman ini)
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
      <div class="form-grid" style="grid-template-columns:1fr;gap:14px;">
        <div class="form-group">
          <label class="form-label">Nama Gedung <span class="required">*</span></label>
          <input type="text" class="form-input" placeholder="cth. Gedung A" id="loc-gedung">
        </div>
        <div class="form-group">
          <label class="form-label">Lantai</label>
          <input type="text" class="form-input" placeholder="cth. Lantai 2" id="loc-lantai">
        </div>
        <div class="form-group">
          <label class="form-label">Ruangan <span class="required">*</span></label>
          <input type="text" class="form-input" placeholder="cth. Ruang Server" id="loc-ruangan">
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-location')">Batal</button>
      <button class="btn btn-primary btn-sm" onclick="simpanLokasi()">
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
        switchDetail : "{{ route('admin.switch.detail.ajax', ':id') }}",
        switchUpdate : "{{ url('/admin/switch') }}/:id",
        locationStore: "{{ route('admin.location.ajax') }}",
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
    // Sortable drag & drop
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
});
</script>
@endsection
