{{--
    NetWatch — Log Riwayat Ping
    File: resources/views/log/index.blade.php
--}}
@extends('layouts.admin')

@section('title', 'Log Riwayat Ping')
@section('topbar-title', 'Log Riwayat Ping')
@section('search-placeholder', 'Cari log...')

@section('content')

<div class="page-header">
    <div class="breadcrumb">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6" stroke-width="2"/></svg>
        <span>Log</span>
    </div>
    <div class="page-title">Log Riwayat Ping</div>
    <div class="page-sub">Riwayat hasil ping semua switch — filter, lihat, dan kelola data log lama</div>
</div>

{{-- ============================================================
     STATS BAR
============================================================ --}}
<div class="log-stats-bar">
    <div class="log-stat-card total">
        <div class="log-stat-icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2"/>
                <polyline points="14 2 14 8 20 8" stroke-width="2"/>
            </svg>
        </div>
        <div class="log-stat-info">
            <div class="log-stat-label">Total Log</div>
            <div class="log-stat-value">{{ number_format($totalLog) }}</div>
        </div>
    </div>
    <div class="log-stat-card up">
        <div class="log-stat-icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <polyline points="20 6 9 17 4 12" stroke-width="2"/>
            </svg>
        </div>
        <div class="log-stat-info">
            <div class="log-stat-label">Status UP</div>
            <div class="log-stat-value">{{ number_format($totalUp) }}</div>
        </div>
    </div>
    <div class="log-stat-card down">
        <div class="log-stat-icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/>
                <line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/>
            </svg>
        </div>
        <div class="log-stat-info">
            <div class="log-stat-label">Status DOWN</div>
            <div class="log-stat-value">{{ number_format($totalDown) }}</div>
        </div>
    </div>
    <div class="log-stat-card info">
        <div class="log-stat-icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" stroke-width="2"/>
                <polyline points="12 6 12 12 16 14" stroke-width="2"/>
            </svg>
        </div>
        <div class="log-stat-info">
            <div class="log-stat-label">Rentang Filter</div>
            <div class="log-stat-value" style="font-size:13px;font-weight:700;">
                {{ \Carbon\Carbon::parse($dateFrom)->format('d M') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}
            </div>
        </div>
    </div>
</div>

{{-- ============================================================
     FILTER CARD
============================================================ --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <div class="card-header-icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" stroke-width="2"/>
            </svg>
        </div>
        <div>
            <div class="card-title">Filter Log</div>
            <div class="card-sub">Pilih switch dan rentang tanggal untuk menampilkan log</div>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.log.index') }}" id="filter-form">
            <div class="log-filter-grid">
                <div class="form-group">
                    <label class="form-label">Switch</label>
                    <select class="form-select" name="switch_id">
                        <option value="">— Semua Switch —</option>
                        @foreach($switches as $sw)
                            <option value="{{ $sw->id }}" {{ $switchId == $sw->id ? 'selected' : '' }}>
                                {{ $sw->name }} ({{ $sw->ip_address }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" class="form-input" name="date_from"
                           value="{{ $dateFrom }}" max="{{ now()->toDateString() }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" class="form-input" name="date_to"
                           value="{{ $dateTo }}" max="{{ now()->toDateString() }}">
                </div>
                <div class="form-group" style="display:flex;align-items:flex-end;gap:8px;">
                    <button type="submit" class="btn btn-primary" style="flex:1;">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                            <circle cx="11" cy="11" r="8" stroke-width="2"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"/>
                        </svg>
                        Tampilkan
                    </button>
                    <a href="{{ route('admin.log.index') }}" class="btn btn-ghost">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ============================================================
     TABEL LOG
============================================================ --}}
<div class="card">
    <div class="table-toolbar" style="flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="font-size:13px;color:var(--gray-500);">
                Menampilkan <strong>{{ $logs->count() }}</strong> dari <strong>{{ number_format($logs->total()) }}</strong> log
            </div>
        </div>
<div style="display:flex;align-items:center;gap:8px;margin-left:auto;flex-wrap:wrap;">

    {{-- TOMBOL EKSPOR — ikut filter aktif --}}
    <a href="{{ route('admin.log.export.csv',
                array_filter([
                    'switch_id' => $switchId,
                    'date_from' => $dateFrom,
                    'date_to'   => $dateTo,
                ])) }}"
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
    <a href="{{ route('admin.log.export.sql',
                array_filter([
                    'switch_id' => $switchId,
                    'date_from' => $dateFrom,
                    'date_to'   => $dateTo,
                ])) }}"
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

    <button class="btn-log-danger" onclick="confirmDeleteOld()">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                    <polyline points="3 6 5 6 21 6" stroke-width="2"/>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" stroke-width="2"/>
                </svg>
                Hapus Log Lama (sebelum hari ini)
    </button>
    <button class="btn-log-warning" onclick="openDeleteModal()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
            <circle cx="12" cy="12" r="10" stroke-width="2"/>
            <line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/>
            <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2.5"/>
        </svg>
        Hapus Rentang Custom
    </button>
</div>
        </div>
    </div>

    <div class="table-wrap">
        <table id="log-table">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th style="width:160px">Switch</th>
                    <th style="width:120px">IP Address</th>
                    <th style="width:90px">Status</th>
                    <th style="width:100px">Latency</th>
                    <th>Waktu Ping</th>
                    <th style="width:120px">Tanggal</th>
                </tr>
            </thead>
            <tbody id="log-tbody">
                @forelse($logs as $index => $log)
                <tr>
                    <td style="color:var(--gray-400);font-size:12px;">
                        {{ ($logs->currentPage() - 1) * $logs->perPage() + $index + 1 }}
                    </td>
                    <td><strong style="font-size:13px;">{{ $log->switch->name ?? '—' }}</strong></td>
                    <td><span class="td-ip">{{ $log->switch->ip_address ?? '—' }}</span></td>
                    <td>
                        @if(strtolower($log->status) === 'up')
                            <span class="badge badge-up"><span class="badge-dot"></span>UP</span>
                        @else
                            <span class="badge badge-down"><span class="badge-dot"></span>DOWN</span>
                        @endif
                    </td>
                    <td>
                        @if($log->latency !== null)
                            <span class="log-latency {{ $log->latency > 150 ? 'lat-high' : ($log->latency > 80 ? 'lat-mid' : 'lat-ok') }}">
                                {{ $log->latency }} ms
                            </span>
                        @else
                            <span style="color:var(--gray-300);font-size:12px;">—</span>
                        @endif
                    </td>
                    <td style="font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--gray-700);">
                        {{ \Carbon\Carbon::parse($log->checked_at)->format('H:i:s') }}
                    </td>
                    <td style="font-size:12px;color:var(--gray-500);">
                        {{ \Carbon\Carbon::parse($log->checked_at)->format('d M Y') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <div class="empty-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2"/>
                                    <polyline points="14 2 14 8 20 8" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="empty-title">Tidak ada log ditemukan</div>
                            <div class="empty-desc">Coba ubah filter tanggal atau pilih switch yang berbeda.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
    <div class="log-pagination">
        {{ $logs->links('pagination::simple-bootstrap-4') }}
    </div>
    @endif
</div>

@endsection

{{-- ============================================================
     MODALS
============================================================ --}}
@section('modals')

{{-- Modal: Form Hapus Log Lama --}}
<div class="modal-overlay" id="modal-delete-old">
    <div class="modal modal-sm">
        <div class="modal-header">
            <div class="modal-header-info">
                <div class="modal-title" style="color:#dc2626;">Hapus Log Lama</div>
                <div class="modal-subtitle">Hapus semua log sebelum hari ini</div>
            </div>
            <button class="modal-close" onclick="closeModal('modal-delete-old')">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/>
                    <line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/>
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="log-delete-warning">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/>
                    <line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/>
                    <line x1="12" y1="17" x2="12.01" y2="17" stroke-width="2.5"/>
                </svg>
                Data yang dihapus <strong>tidak dapat dikembalikan!</strong>
            </div>
            <div class="switch-picker-wrap">
                <label class="form-label">Pilih Switch</label>
                <div class="switch-master-row">
                    <label class="switch-master-label">
                        <input type="checkbox" id="old-check-all" onchange="toggleOldAll(this)" checked>
                        Semua Switch
                    </label>
                    <span class="switch-count-hint" id="old-selected-count"></span>
                </div>
                <div class="switch-checklist" id="old-switch-list">
                    @foreach($switches as $sw)
                    <label class="switch-check-item">
                        <input type="checkbox" class="old-switch-cb" value="{{ $sw->id }}"
                               data-name="{{ $sw->name }}" data-ip="{{ $sw->ip_address }}"
                               onchange="updateOldCount()" checked>
                        <span class="switch-check-name">{{ $sw->name }}</span>
                        <span class="switch-check-ip">{{ $sw->ip_address }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-delete-old')">Batal</button>
            <button class="btn-danger-full btn-sm-pad" onclick="submitDeleteOld()">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13">
                    <polyline points="3 6 5 6 21 6" stroke-width="2"/>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" stroke-width="2"/>
                </svg>
                Lanjutkan
            </button>
        </div>
    </div>
</div>

{{-- Modal: Konfirmasi Hapus Log Lama --}}
<div class="modal-overlay" id="modal-confirm-old">
    <div class="modal modal-sm">
        <div class="modal-body modal-body-confirm">
            <div class="confirm-icon-wrap danger">
                <svg fill="none" stroke="#dc2626" viewBox="0 0 24 24" width="30" height="30">
                    <polyline points="3 6 5 6 21 6" stroke-width="2"/>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" stroke-width="2"/>
                    <path d="M10 11v6M14 11v6" stroke-width="2"/>
                </svg>
            </div>
            <div class="confirm-title">Hapus Log Lama?</div>
            <div class="confirm-desc">Log berikut akan dihapus permanen:</div>
            <div id="confirm-old-info" class="confirm-info-box"></div>
            <div class="confirm-warning-badge">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/>
                    <line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/>
                    <line x1="12" y1="17" x2="12.01" y2="17" stroke-width="2.5"/>
                </svg>
                Data tidak dapat dikembalikan!
            </div>
            <div class="confirm-actions">
                <button class="btn btn-ghost" onclick="backToDeleteOld()" style="min-width:100px;">Kembali</button>
                <button class="btn-danger-full" onclick="doDeleteOld()">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                        <polyline points="3 6 5 6 21 6" stroke-width="2"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" stroke-width="2"/>
                    </svg>
                    Ya, Hapus Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal: Form Hapus Rentang Custom --}}
<div class="modal-overlay" id="modal-delete-custom">
    <div class="modal modal-sm">
        <div class="modal-header">
            <div class="modal-header-info">
                <div class="modal-title" style="color:#dc2626;">Hapus Log Rentang Custom</div>
                <div class="modal-subtitle">Log dalam rentang ini akan dihapus permanen</div>
            </div>
            <button class="modal-close" onclick="closeModal('modal-delete-custom')">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/>
                    <line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/>
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="log-delete-warning">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/>
                    <line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/>
                    <line x1="12" y1="17" x2="12.01" y2="17" stroke-width="2.5"/>
                </svg>
                Data yang dihapus <strong>tidak dapat dikembalikan!</strong>
            </div>
            <div class="form-grid form-grid-single">
                <div class="form-group">
                    <label class="form-label">Dari Tanggal <span class="required">*</span></label>
                    <input type="date" class="form-input" id="del-from" max="{{ now()->subDay()->toDateString() }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Sampai Tanggal <span class="required">*</span></label>
                    <input type="date" class="form-input" id="del-to" max="{{ now()->subDay()->toDateString() }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Pilih Switch</label>
                    <div class="switch-master-row">
                        <label class="switch-master-label">
                            <input type="checkbox" id="custom-check-all" onchange="toggleCustomAll(this)" checked>
                            Semua Switch
                        </label>
                        <span class="switch-count-hint" id="custom-selected-count"></span>
                    </div>
                    <div class="switch-checklist" id="custom-switch-list">
                        @foreach($switches as $sw)
                        <label class="switch-check-item">
                            <input type="checkbox" class="custom-switch-cb" value="{{ $sw->id }}"
                                   data-name="{{ $sw->name }}" data-ip="{{ $sw->ip_address }}"
                                   onchange="updateCustomCount()" checked>
                            <span class="switch-check-name">{{ $sw->name }}</span>
                            <span class="switch-check-ip">{{ $sw->ip_address }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost btn-sm" onclick="closeModal('modal-delete-custom')">Batal</button>
            <button class="btn-danger-full btn-sm-pad" onclick="submitDeleteCustom()">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13">
                    <polyline points="3 6 5 6 21 6" stroke-width="2"/>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" stroke-width="2"/>
                </svg>
                Lanjutkan
            </button>
        </div>
    </div>
</div>

{{-- Modal: Konfirmasi Hapus Custom --}}
<div class="modal-overlay" id="modal-confirm-custom">
    <div class="modal modal-sm">
        <div class="modal-body modal-body-confirm">
            <div class="confirm-icon-wrap warning">
                <svg fill="none" stroke="#b45309" viewBox="0 0 24 24" width="30" height="30">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/>
                    <line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/>
                    <line x1="12" y1="17" x2="12.01" y2="17" stroke-width="2.5"/>
                </svg>
            </div>
            <div class="confirm-title">Konfirmasi Hapus Log</div>
            <div class="confirm-desc">Log berikut akan dihapus permanen:</div>
            <div id="confirm-custom-info" class="confirm-info-box"></div>
            <div class="confirm-warning-badge">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/>
                    <line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/>
                    <line x1="12" y1="17" x2="12.01" y2="17" stroke-width="2.5"/>
                </svg>
                Data tidak dapat dikembalikan!
            </div>
            <div class="confirm-actions">
                <button class="btn btn-ghost" onclick="backToDeleteCustom()" style="min-width:100px;">Kembali</button>
                <button class="btn-danger-full" onclick="doDeleteCustom()">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                        <polyline points="3 6 5 6 21 6" stroke-width="2"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" stroke-width="2"/>
                    </svg>
                    Ya, Hapus Log
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/log.css') }}">
@endpush

@section('scripts')
    <script>
        window.NetWatch       = window.NetWatch || {};
        window.NetWatch.routes = window.NetWatch.routes || {};
        window.NetWatch.routes.logDelete    = "{{ route('admin.log.destroy') }}";
        window.NetWatch.routes.logDeleteOld = "{{ route('admin.log.destroy.old') }}";
        window.NetWatch.csrfToken           = "{{ csrf_token() }}";
    </script>
    <script src="{{ asset('assets/js/log.js') }}"></script>
@endsection
