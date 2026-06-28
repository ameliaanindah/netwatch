@extends('layouts.admin')

@section('title', 'Monitoring')
@section('topbar-title', 'Monitoring')
@section('search-placeholder', 'Cari gedung, lokasi, switch...')

@push('styles')
<style>
/* =========================================================
   STATS BAR
   ========================================================= */
.stats-bar { display:grid; grid-template-columns:repeat(5,1fr); gap:16px; margin-bottom:28px; }
.stat-card { background:#fff; border:1px solid var(--gray-100); border-radius:14px; padding:20px 22px; display:flex; align-items:center; gap:16px; box-shadow:0 1px 4px rgba(0,0,0,.04); transition:box-shadow .2s,transform .2s; position:relative; overflow:hidden; }
.stat-card:hover { box-shadow:0 6px 24px rgba(0,0,0,.08); transform:translateY(-2px); }
.stat-card::before { content:''; position:absolute; top:0; left:0; width:4px; height:100%; border-radius:4px 0 0 4px; }
.stat-card.up::before       { background:#22c55e; }
.stat-card.down::before     { background:#ef4444; }
.stat-card.anomaly::before  { background:#f59e0b; }
.stat-card.total::before    { background:var(--red-400); }
.stat-card.disabled::before { background:#94a3b8; }
.stat-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.stat-icon svg { width:22px; height:22px; }
.stat-card.up       .stat-icon { background:#dcfce7; color:#16a34a; }
.stat-card.down     .stat-icon { background:#fee2e2; color:#dc2626; }
.stat-card.anomaly  .stat-icon { background:#fef9c3; color:#d97706; }
.stat-card.total    .stat-icon { background:var(--red-50); color:var(--red-500); }
.stat-card.disabled .stat-icon { background:#f1f5f9; color:#64748b; }
.stat-info { flex:1; min-width:0; }
.stat-label { font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.06em; color:var(--gray-400); margin-bottom:4px; }
.stat-value { font-size:28px; font-weight:800; color:var(--gray-900); line-height:1; }

/* =========================================================
   LIVE DOT / BADGES / CHIPS
   ========================================================= */
.live-dot { display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:600; color:#16a34a; background:#dcfce7; padding:3px 10px; border-radius:99px; }
.live-dot::before { content:''; width:7px; height:7px; background:#16a34a; border-radius:50%; animation:pulseLive 1.6s ease-in-out infinite; }
@keyframes pulseLive { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.7)} }

.refresh-label  { font-size:12.5px; color:var(--gray-500); font-weight:500; }
.refresh-select { font-family:inherit; font-size:13px; padding:5px 10px; border:1px solid var(--gray-200); border-radius:8px; background:#fff; color:var(--gray-700); cursor:pointer; outline:none; }
.refresh-select:focus { border-color:var(--red-400); }
.btn-refresh { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; font-size:13px; font-weight:600; font-family:inherit; background:var(--red-50); color:var(--red-500); border:1px solid #fee2e2; border-radius:8px; cursor:pointer; transition:background .2s,transform .1s; }
.btn-refresh:hover  { background:#fee2e2; }
.btn-refresh:active { transform:scale(.96); }
.btn-refresh svg { width:14px; height:14px; }
.btn-refresh.spinning svg { animation:spin .8s linear infinite; }
@keyframes spin { to{transform:rotate(360deg)} }

.last-updated { font-size:12px; color:var(--gray-400); display:flex; align-items:center; gap:5px; }
.last-updated svg { width:13px; height:13px; }

.filter-chips { display:flex; gap:8px; flex-wrap:wrap; }
.chip { padding:5px 14px; border-radius:99px; font-size:12.5px; font-weight:600; cursor:pointer; border:1.5px solid transparent; transition:all .15s; user-select:none; }
.chip:not(.active) { background:#fff !important; color:var(--gray-500) !important; border-color:var(--gray-200) !important; }
.chip.all           { background:var(--red-50); color:var(--red-500); border-color:#fecaca; }
.chip.up-chip       { background:#dcfce7; color:#16a34a; border-color:#bbf7d0; }
.chip.down-chip     { background:#fee2e2; color:#dc2626; border-color:#fecaca; }
.chip.anomaly-chip  { background:#fef9c3; color:#b45309; border-color:#fde68a; }
.chip.disabled-chip { background:#f1f5f9; color:#475569; border-color:#e2e8f0; }
.chip:hover { transform:translateY(-1px); box-shadow:0 2px 8px rgba(0,0,0,.06); }

.badge { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:99px; font-size:11.5px; font-weight:700; letter-spacing:.04em; }
.badge-dot { width:6px; height:6px; border-radius:50%; }
.badge-up      { background:#dcfce7; color:#16a34a; }
.badge-up      .badge-dot { background:#16a34a; animation:pulseLive 1.6s ease-in-out infinite; }
.badge-down    { background:#fee2e2; color:#dc2626; }
.badge-down    .badge-dot { background:#dc2626; }
.badge-anomaly { background:#fef9c3; color:#b45309; }
.badge-anomaly .badge-dot { background:#f59e0b; animation:pulseLive 1.6s ease-in-out infinite; }
.badge-unknown { background:var(--gray-100); color:var(--gray-500); }
.badge-unknown .badge-dot { background:var(--gray-400); }

/* =========================================================
   DRAG HANDLE
   ========================================================= */
.drag-handle { cursor:grab; color:var(--gray-300); display:inline-flex; align-items:center; gap:6px; user-select:none; transition:color .15s; }
.drag-handle:hover  { color:var(--red-400); }
.drag-handle:active { cursor:grabbing; }
.drag-handle svg    { width:14px; height:14px; flex-shrink:0; }
.row-number         { font-size:13px; color:var(--gray-500); min-width:18px; display:inline-block; text-align:right; }
.sortable-ghost  { background:var(--red-50) !important; border-left:3px solid var(--red-400); opacity:.7; }
.sortable-chosen { box-shadow:0 4px 20px rgba(220,38,38,.15); background:#fff !important; }
.sortable-drag   { opacity:0 !important; }

/* =========================================================
   SWITCH CARDS
   ========================================================= */
.switch-cells { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
.sw-card {
    display:inline-flex; align-items:center; gap:5px;
    padding:4px 8px 4px 7px; border-radius:8px; border:1.5px solid;
    cursor:pointer; transition:all .18s; user-select:none;
    font-size:11.5px; font-weight:600; background:#fff;
    white-space:nowrap;
}
.sw-card:hover  { transform:translateY(-1px); box-shadow:0 3px 10px rgba(0,0,0,.10); }
.sw-card:active { transform:scale(.97); }
.sw-card.up      { border-color:#86efac; color:#15803d; }
.sw-card.up      .sw-dot { background:#22c55e; animation:pulseLive 1.6s ease-in-out infinite; }
.sw-card.down    { border-color:#fca5a5; color:#b91c1c; }
.sw-card.down    .sw-dot { background:#ef4444; }
.sw-card.anomaly { border-color:#fcd34d; color:#92400e; }
.sw-card.anomaly .sw-dot { background:#f59e0b; animation:pulseLive 1.6s ease-in-out infinite; }
.sw-card.unknown { border-color:var(--gray-200); color:var(--gray-500); }
.sw-card.unknown .sw-dot { background:var(--gray-300); }
.sw-card.disabled { border-color:#e2e8f0; color:#94a3b8; background:#f8fafc; cursor:default; pointer-events:none; }
.sw-card.disabled .sw-dot { background:#cbd5e1; }
.sw-dot    { width:7px; height:7px; border-radius:50%; flex-shrink:0; }
.sw-name   { max-width:90px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sw-latency { font-family:'JetBrains Mono',monospace; font-size:10px; font-weight:500; opacity:.7; background:rgba(0,0,0,.05); padding:1px 4px; border-radius:3px; }

.lastcheck-cell { font-size:12px; color:var(--gray-500); }
.lastcheck-time { font-size:10.5px; color:var(--gray-400); margin-top:1px; }

/* =========================================================
   TABLE
   ========================================================= */
#mon-table { table-layout:fixed; width:100%; }
#mon-table td, #mon-table th { overflow:hidden; }
#mon-table td       { font-size:13px; }
#mon-table td strong { font-size:13px; }
.switch-cells { display:flex; flex-wrap:wrap; gap:5px; align-items:center; }
tbody tr.data-row:hover { background:#f8fafc; }

/* =========================================================
   MODAL BASE
   ========================================================= */
.mon-modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); backdrop-filter:blur(4px); z-index:9999; align-items:center; justify-content:center; padding:16px; }
.mon-modal-overlay.show { display:flex !important; }
.mon-modal { background:#fff; border-radius:20px; width:100%; max-width:620px; max-height:90vh; overflow-y:auto; box-shadow:0 24px 60px rgba(0,0,0,.25); animation:monModalIn .2s ease; }
@keyframes monModalIn { from{transform:scale(.94) translateY(12px);opacity:0} to{transform:scale(1) translateY(0);opacity:1} }
.mon-modal-header { padding:22px 24px 0; display:flex; align-items:flex-start; justify-content:space-between; }
.mon-modal-title  { font-size:17px; font-weight:800; color:var(--gray-900); }
.mon-modal-sub    { font-size:12.5px; color:var(--gray-400); margin-top:3px; font-family:'JetBrains Mono',monospace; }
.mon-modal-close  { width:32px; height:32px; border-radius:8px; border:none; background:var(--gray-100); color:var(--gray-500); cursor:pointer; display:flex; align-items:center; justify-content:center; flex-shrink:0; transition:background .15s,color .15s; }
.mon-modal-close:hover { background:#fee2e2; color:#dc2626; }
.mon-modal-close svg { width:16px; height:16px; }
.mon-modal-body   { padding:20px 24px; }
.mon-modal-footer { padding:0 24px 22px; display:flex; justify-content:flex-end; }

/* =========================================================
   DATE NAVIGATOR
   ========================================================= */
.mon-date-nav {
    display:flex; align-items:center; gap:8px;
    padding:10px 24px 8px; border-bottom:1px solid #f1f5f9; margin-bottom:4px;
}
.mon-day-pills {
    display:flex; gap:5px; flex:1;
    overflow-x:auto; scrollbar-width:none; padding:2px 0;
}
.mon-day-pills::-webkit-scrollbar { display:none; }
.mon-day-pill {
    flex-shrink:0; display:flex; flex-direction:column; align-items:center; gap:3px;
    padding:5px 9px 6px; border-radius:9px; border:1.5px solid #f1f5f9;
    cursor:pointer; transition:all .15s; min-width:46px; user-select:none; background:#f8fafc;
}
.mon-day-pill.active  { opacity: 1 !important; background: var(--red-50); border-color: #fca5a5; box-shadow: 0 2px 8px rgba(239,68,68,.12); }

.mon-day-pill.no-data { opacity:.45; }
.pill-date  { font-size:11px; font-weight:700; color:var(--gray-700); font-family:'JetBrains Mono',monospace; line-height:1; }
.pill-label { font-size:9.5px; font-weight:600; color:var(--gray-400); text-transform:uppercase; letter-spacing:.04em; white-space:nowrap; }
.pill-dot   { width:6px; height:6px; border-radius:50%; background:var(--gray-300); margin-top:1px; }
.mon-day-pill.active .pill-date  { color:var(--red-500); }
.mon-day-pill.active .pill-label { color:var(--red-400); }
.mon-day-pill.active .pill-dot.dot-nodata { background:#fca5a5; }
.pill-dot.dot-ok      { background:#22c55e; }
.pill-dot.dot-partial { background:#f59e0b; }
.pill-dot.dot-bad     { background:#ef4444; }
.pill-dot.dot-nodata  { background:var(--gray-300); }
.mon-nav-arrow {
    width:28px; height:28px; border-radius:7px; border:1px solid var(--gray-200);
    background:#fff; color:var(--gray-500); cursor:pointer;
    display:flex; align-items:center; justify-content:center; flex-shrink:0; transition:all .15s;
}
.mon-nav-arrow:hover:not(:disabled) { background:var(--red-50); color:var(--red-500); border-color:#fca5a5; }
.mon-nav-arrow:disabled { opacity:.3; cursor:default; }

/* =========================================================
   MODAL — DETAIL GRID & CHART
   ========================================================= */
.detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px; }
.detail-item { background:#f8fafc; border-radius:10px; padding:12px 14px; }
.detail-item.full { grid-column:1/-1; }
.detail-item-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--gray-400); margin-bottom:4px; }
.detail-item-value { font-size:14px; font-weight:700; color:var(--gray-800); font-family:'JetBrains Mono',monospace; }

.uptime-wrap    { display:flex; align-items:center; gap:8px; }
.uptime-bar-bg  { flex:1; height:6px; background:var(--gray-100); border-radius:99px; overflow:hidden; }
.uptime-bar-fill { height:100%; border-radius:99px; background:linear-gradient(90deg,#22c55e,#16a34a); }
.uptime-pct     { font-size:12px; font-weight:700; color:var(--gray-600); min-width:36px; text-align:right; }

.chart-wrap       { background:#f8fafc; border-radius:12px; padding:14px 16px 10px; margin-bottom:16px; }
.chart-label      { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--gray-500); margin-bottom:10px; }
.chart-canvas-wrap { position:relative; height:130px; }

/* =========================================================
   MODAL — STATISTIK LATENCY
   ========================================================= */
.modal-stats-row { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; margin-bottom:16px; }
.modal-stat { background:#f8fafc; border-radius:10px; padding:10px 12px; text-align:center; border:1px solid #f1f5f9; }
.modal-stat-val { font-size:20px; font-weight:800; color:var(--gray-900); font-family:'JetBrains Mono',monospace; line-height:1.1; }
.modal-stat-lbl { font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--gray-400); margin-top:3px; }
.modal-stat.s-danger  .modal-stat-val { color:#dc2626; }
.modal-stat.s-warn    .modal-stat-val { color:#d97706; }
.modal-stat.s-success .modal-stat-val { color:#16a34a; }

/* =========================================================
   MODAL — THRESHOLD BOX
   ========================================================= */
.threshold-box { border-radius:10px; padding:12px 14px; margin-bottom:16px; border:1.5px solid; }
.threshold-box.thr-ok      { background:#f0fdf4; border-color:#86efac; }
.threshold-box.thr-anomaly { background:#fffbeb; border-color:#fcd34d; }
.threshold-box.thr-down    { background:#fff5f5; border-color:#fca5a5; }
.threshold-box-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--gray-500); margin-bottom:8px; display:flex; align-items:center; gap:6px; }
.threshold-box-title svg { width:13px; height:13px; flex-shrink:0; }
.threshold-row { display:flex; align-items:center; justify-content:space-between; font-size:12.5px; color:var(--gray-700); margin-top:6px; }
.threshold-val { font-family:'JetBrains Mono',monospace; font-weight:700; font-size:13px; }
.threshold-tag { padding:2px 8px; border-radius:99px; font-size:11px; font-weight:700; }
.threshold-tag.tg-ok     { background:#dcfce7; color:#16a34a; }
.threshold-tag.tg-breach { background:#fee2e2; color:#dc2626; }
.threshold-tag.tg-warn   { background:#fef9c3; color:#b45309; }

/* =========================================================
   MODAL — INCIDENT TABLE
   ========================================================= */
.section-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--gray-500); margin:0 0 8px; }
.incident-wrap { border:1px solid #f1f5f9; border-radius:10px; overflow:hidden; margin-bottom:4px; }
.incident-table { width:100%; border-collapse:collapse; font-size:12px; }
.incident-table th { background:#f8fafc; padding:8px 10px; text-align:left; font-size:10.5px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--gray-400); border-bottom:1px solid #f1f5f9; }
.incident-table td { padding:8px 10px; border-bottom:1px solid #f8fafc; color:var(--gray-700); font-family:'JetBrains Mono',monospace; font-size:11.5px; vertical-align:middle; }
.incident-table tr:last-child td { border-bottom:none; }
.incident-table tr:hover td { background:#f8fafc; }
.inc-dur { display:inline-flex; align-items:center; padding:2px 8px; border-radius:99px; font-size:11px; font-weight:700; }
.inc-dur.dur-long   { background:#fee2e2; color:#dc2626; }
.inc-dur.dur-medium { background:#fef9c3; color:#b45309; }
.inc-dur.dur-short  { background:#dcfce7; color:#16a34a; }
.inc-resolved { color:#16a34a; font-weight:600; }
.inc-ongoing  { color:#dc2626; font-weight:700; }

@media (max-width:1200px) { .stats-bar { grid-template-columns:repeat(3,1fr); } }
@media (max-width:700px)  { .stats-bar { grid-template-columns:repeat(2,1fr); } .modal-stats-row { grid-template-columns:repeat(2,1fr); } }
</style>
@endpush

@section('content')

<div class="page-header">
  <div class="breadcrumb">
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6" stroke-width="2"/></svg>
    <span>Monitoring</span>
  </div>
  <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
    <div class="page-title">Monitoring per Lokasi</div>
    <span class="live-dot">LIVE</span>
  </div>
  <div class="page-sub">Status switch dikelompokkan berdasarkan lokasi — <strong>klik switch</strong> untuk melihat detail &amp; grafik latency</div>
</div>

<!-- Stats Bar -->
<div class="stats-bar">
  <div class="stat-card total">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/><rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/><circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/></svg></div>
    <div class="stat-info"><div class="stat-label">Total Switch</div><div class="stat-value">{{ $totalSwitch }}</div></div>
  </div>
  <div class="stat-card up">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg></div>
    <div class="stat-info"><div class="stat-label">UP</div><div class="stat-value">{{ $countUp }}</div></div>
  </div>
  <div class="stat-card down">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg></div>
    <div class="stat-info"><div class="stat-label">DOWN</div><div class="stat-value">{{ $countDown }}</div></div>
  </div>
  <div class="stat-card anomaly">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/><line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/><line x1="12" y1="17" x2="12.01" y2="17" stroke-width="2"/></svg></div>
    <div class="stat-info"><div class="stat-label">Anomaly</div><div class="stat-value">{{ $countAnomaly }}</div></div>
  </div>
  <div class="stat-card disabled">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg></div>
    <div class="stat-info"><div class="stat-label">Disabled</div><div class="stat-value">{{ $countDisabled }}</div></div>
  </div>
</div>

<!-- Table Card -->
<div class="card">
  <div class="table-toolbar" style="flex-wrap:wrap;gap:12px;">
    <div class="filter-chips">
      <span class="chip all active"     data-filter="all"      onclick="monSetFilter(this)">Semua Lokasi</span>
      <span class="chip up-chip"        data-filter="up"       onclick="monSetFilter(this)">Ada UP</span>
      <span class="chip down-chip"      data-filter="down"     onclick="monSetFilter(this)">Ada DOWN</span>
      <span class="chip anomaly-chip"   data-filter="anomaly"  onclick="monSetFilter(this)">Ada ANOMALY</span>
      <span class="chip disabled-chip"  data-filter="disabled" onclick="monSetFilter(this)">Ada Disabled</span>
    </div>
    <div style="display:flex;align-items:center;gap:12px;margin-left:auto;flex-wrap:wrap;">
      <div class="last-updated">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><polyline points="12 6 12 12 16 14" stroke-width="2"/></svg>
        Diperbarui: <span id="mon-last-updated">—</span>
      </div>
      <a href="{{ route('admin.monitoring.export.csv') }}"
         style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:var(--green-600);background:var(--green-50);border:1px solid #bbf7d0;padding:5px 12px;border-radius:7px;text-decoration:none;">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" stroke-width="2"/><polyline points="7 10 12 15 17 10" stroke-width="2"/><line x1="12" y1="15" x2="12" y2="3" stroke-width="2"/></svg>
        Export CSV
      </a>
      <a href="{{ route('admin.monitoring.export.sql') }}"
         style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:var(--gray-600);background:var(--gray-100);border:1px solid var(--gray-200);padding:5px 12px;border-radius:7px;text-decoration:none;">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" stroke-width="2"/><polyline points="7 10 12 15 17 10" stroke-width="2"/><line x1="12" y1="15" x2="12" y2="3" stroke-width="2"/></svg>
        Export SQL
      </a>
      <div style="display:flex;align-items:center;gap:8px;">
        <span class="refresh-label">Auto-refresh:</span>
        <select class="refresh-select" id="mon-refresh-interval" onchange="monSetAutoRefresh(this.value)">
          <option value="0">Mati</option>
          <option value="10">10 detik</option>
          <option value="30" selected>30 detik</option>
          <option value="60">1 menit</option>
        </select>
        <button class="btn-refresh" id="mon-btn-refresh" onclick="monRefreshNow()">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10" stroke-width="2"/><path d="M3.51 15a9 9 0 1 0 .49-3.96" stroke-width="2"/></svg>
          Refresh
        </button>
      </div>
    </div>
  </div>

  <div style="padding:0 24px 12px;font-size:13px;color:var(--gray-500);">
    Menampilkan <strong id="mon-visible-count">{{ $locations->count() }}</strong> lokasi
  </div>

  <div class="table-wrap">
    <table id="mon-table">
      <thead>
        <tr>
          <th style="width:65px">No</th>
          <th style="width:18%">Gedung</th>
          <th style="width:10%">Lantai</th>
          <th style="width:13%">Ruangan</th>
          <th>Switch</th>
          <th style="width:130px">Last Check</th>
        </tr>
      </thead>
      <tbody id="mon-tbody">
        @forelse($locations as $index => $loc)
        @php
          $switches    = $loc->switches ?? collect();
          $hasUp       = $switches->contains(fn($s) => $s->is_active && strtolower($s->display_status ?? $s->status) === 'up');
          $hasDown     = $switches->contains(fn($s) => $s->is_active && strtolower($s->display_status ?? $s->status) === 'down');
          $hasAnomaly  = $switches->contains(fn($s) => $s->is_active && in_array(strtolower($s->display_status ?? $s->status), ['anomaly','abnormal']));
          $hasDisabled = $switches->contains(fn($s) => !$s->is_active);
          $lastCheck   = $switches->where('is_active', true)->max(fn($s) => $s->last_check ?? null);
        @endphp
        <tr class="data-row"
            data-has-up="{{ $hasUp ? '1' : '0' }}"
            data-has-down="{{ $hasDown ? '1' : '0' }}"
            data-has-anomaly="{{ $hasAnomaly ? '1' : '0' }}"
            data-has-disabled="{{ $hasDisabled ? '1' : '0' }}"
            data-search="{{ strtolower($loc->building . ' ' . $loc->floor . ' ' . $loc->room) }}">
          <td>
            <div class="drag-handle" title="Seret untuk ubah urutan">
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
          <td>
            <div class="switch-cells">
              @forelse($switches as $sw)
              @php
                $swActive = intval($sw->is_active ?? 1);
                $swStatus = $swActive
                    ? strtolower($sw->display_status ?? $sw->status ?? 'unknown')
                    : 'disabled';
                if ($swStatus === 'abnormal') $swStatus = 'anomaly';
                $latency = ($swActive && isset($sw->latestLog)) ? ($sw->latestLog->latency ?? null) : null;
              @endphp
              <div class="sw-card {{ $swStatus }}"
                   data-active="{{ $swActive }}"
                   title="{{ $sw->name }}{{ !$swActive ? ' (Disabled)' : '' }}"
                   @if($swActive) onclick="monOpenDetail({{ $sw->id }})" @endif>
                <span class="sw-dot"></span>
                <span class="sw-name">{{ $sw->name }}</span>
                @if(!$swActive)
                  <span class="sw-latency" style="opacity:.5;">off</span>
                @elseif($latency !== null)
                  <span class="sw-latency">{{ $latency }}ms</span>
                @endif
              </div>
              @empty
              <span style="font-size:12px;color:var(--gray-400);">Tidak ada switch</span>
              @endforelse
            </div>
          </td>
          <td>
            @if($lastCheck)
              <div class="lastcheck-cell">
                {{ \Carbon\Carbon::parse($lastCheck)->diffForHumans() }}
                <div class="lastcheck-time">{{ \Carbon\Carbon::parse($lastCheck)->format('H:i:s') }}</div>
              </div>
            @else
              <span style="color:var(--gray-400);font-size:12px;">—</span>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="6">
          <div class="empty-state">
            <div class="empty-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12" stroke-width="2"/></svg></div>
            <div class="empty-title">Belum ada data lokasi</div>
            <div class="empty-desc">Tambahkan lokasi dan switch terlebih dahulu.</div>
          </div>
        </td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@endsection

@section('modals')
<div class="mon-modal-overlay" id="mon-modal">
  <div class="mon-modal">

    <div class="mon-modal-header">
      <div>
        <div class="mon-modal-title" id="mon-modal-name">Detail Switch</div>
        <div class="mon-modal-sub"   id="mon-modal-ip">—</div>
      </div>
      <button class="mon-modal-close" onclick="monCloseDetail()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/>
          <line x1="6"  y1="6" x2="18" y2="18" stroke-width="2"/>
        </svg>
      </button>
    </div>

    {{-- MODE TABS --}}
    <div style="display:flex;gap:0;padding:10px 24px 0;border-bottom:1px solid #f1f5f9;">
      <button class="mon-mode-tab active" data-mode="daily"   onclick="monSwitchMode('daily')">Harian</button>
      <button class="mon-mode-tab"        data-mode="weekly"  onclick="monSwitchMode('weekly')">Mingguan</button>
      <button class="mon-mode-tab"        data-mode="monthly" onclick="monSwitchMode('monthly')">Bulanan</button>
      <button class="mon-mode-tab"        data-mode="yearly"  onclick="monSwitchMode('yearly')">Tahunan</button>
    </div>

    {{-- CONTEXT BREADCRUMB — misal "2026 › Juni › Minggu ke-2" --}}
    <div id="mon-breadcrumb" style="display:none;padding:6px 24px;font-size:11.5px;color:var(--gray-400);display:flex;align-items:center;gap:6px;flex-wrap:wrap;border-bottom:1px solid #f8fafc;">
    </div>

    {{-- PERIOD NAVIGATOR --}}
    <div class="mon-date-nav" id="mon-period-nav">
      <button class="mon-nav-arrow" id="mon-nav-prev" onclick="monNavPeriod(-1)">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><polyline points="15 18 9 12 15 6" stroke-width="2"/></svg>
      </button>
      <div class="mon-day-pills" id="mon-day-pills"></div>
      <button class="mon-nav-arrow" id="mon-nav-next" onclick="monNavPeriod(1)">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><polyline points="9 18 15 12 9 6" stroke-width="2"/></svg>
      </button>
    </div>

    {{-- BANNER historis --}}
    <div id="mon-hist-banner" style="display:none;margin:0 24px 8px;padding:6px 12px;background:#fef9c3;border:1px solid #fde68a;border-radius:8px;font-size:12px;font-weight:600;color:#92400e;align-items:center;gap:6px;">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><rect x="3" y="4" width="18" height="18" rx="2" stroke-width="2"/><line x1="16" y1="2" x2="16" y2="6" stroke-width="2"/><line x1="8" y1="2" x2="8" y2="6" stroke-width="2"/><line x1="3" y1="10" x2="21" y2="10" stroke-width="2"/></svg>
      <span id="mon-hist-banner-text"></span>
    </div>

    <div class="mon-modal-body">

      <div id="mon-modal-loading" style="text-align:center;padding:40px 0;color:var(--gray-400);">
        <svg style="width:28px;height:28px;animation:spin .8s linear infinite;margin-bottom:8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <polyline points="1 4 1 10 7 10" stroke-width="2"/>
          <path d="M3.51 15a9 9 0 1 0 .49-3.96" stroke-width="2"/>
        </svg>
        <div style="font-size:13px;">Memuat data...</div>
      </div>

      <div id="mon-modal-content" style="display:none;">

        <div style="margin-bottom:14px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <span id="mon-badge" class="badge">—</span>
          <span id="mon-loc-text" style="font-size:12.5px;color:var(--gray-500);">—</span>
          <span id="mon-anomaly-label" style="display:none;font-size:11.5px;font-weight:600;color:#b45309;background:#fef9c3;padding:2px 9px;border-radius:6px;"></span>
        </div>

        <div class="detail-grid">
          <div class="detail-item"><div class="detail-item-label">Kode Switch</div><div class="detail-item-value" id="mon-code">—</div></div>
          <div class="detail-item"><div class="detail-item-label">IP Address</div><div class="detail-item-value" id="mon-ip2">—</div></div>
          <div class="detail-item"><div class="detail-item-label">Ping Terakhir</div><div class="detail-item-value" id="mon-ping">—</div></div>
          <div class="detail-item"><div class="detail-item-label">Last Check</div><div class="detail-item-value" id="mon-lastcheck">—</div></div>
          <div class="detail-item full">
            <div class="detail-item-label">Uptime — <span id="mon-uptime-date-label">—</span></div>
            <div class="uptime-wrap" style="margin-top:6px;">
              <div class="uptime-bar-bg"><div class="uptime-bar-fill" id="mon-uptime-bar" style="width:0%"></div></div>
              <span class="uptime-pct" id="mon-uptime-pct">—</span>
            </div>
          </div>
        </div>

        <div class="section-label">Statistik Latency — <span id="mon-stat-date-label">—</span></div>
        <div class="modal-stats-row">
          <div class="modal-stat">         <div class="modal-stat-val" id="mon-stat-avg">—</div><div class="modal-stat-lbl">Avg (ms)</div></div>
          <div class="modal-stat s-success"><div class="modal-stat-val" id="mon-stat-min">—</div><div class="modal-stat-lbl">Min (ms)</div></div>
          <div class="modal-stat s-warn">   <div class="modal-stat-val" id="mon-stat-max">—</div><div class="modal-stat-lbl">Max (ms)</div></div>
          <div class="modal-stat s-danger"> <div class="modal-stat-val" id="mon-stat-loss">—</div><div class="modal-stat-lbl">Packet Loss</div></div>
        </div>

        <div id="mon-threshold-box" class="threshold-box thr-ok">
          <div class="threshold-box-title">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/><line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/></svg>
            Threshold &amp; Status Anomaly
          </div>
          <div class="threshold-row"><span>Threshold latency</span><span class="threshold-val" id="mon-thr-val">—</span></div>
          <div class="threshold-row"><span>Avg latency periode ini</span><span id="mon-thr-avg-tag" class="threshold-tag tg-ok">—</span></div>
          <div class="threshold-row"><span>Timeout — <span id="mon-thr-period">—</span></span><span class="threshold-val" id="mon-thr-timeout">—</span></div>
          <div class="threshold-row" id="mon-thr-reason-row" style="display:none;">
            <span>Penyebab</span>
            <span id="mon-thr-reason" style="font-size:12px;font-weight:600;color:#b45309;max-width:55%;text-align:right;line-height:1.4;">—</span>
          </div>
        </div>

        {{-- DAILY: 2 chart (per-jam & raw ping) | NON-DAILY: 1 chart agregat --}}
        <div id="mon-chart-daily" style="display:none;">
          <div class="chart-wrap">
            <div class="chart-label">Grafik Per Jam — <span id="mon-chart-date-label">—</span></div>
            <div class="chart-canvas-wrap">
              <canvas id="mon-chart-hourly" role="img" aria-label="Grafik latency per jam"></canvas>
              <div id="mon-chart-hourly-empty" style="display:none;position:absolute;inset:0;align-items:center;justify-content:center;font-size:13px;color:var(--gray-400);background:#f8fafc;border-radius:8px;">Belum ada data</div>
            </div>
          </div>
          <div class="chart-wrap" style="margin-top:12px;">
            <div class="chart-label">Grafik Raw Ping — <span id="mon-chart-date-label2">—</span></div>
            <div class="chart-canvas-wrap">
              <canvas id="mon-chart-raw" role="img" aria-label="Grafik raw ping switch"></canvas>
              <div id="mon-chart-raw-empty" style="display:none;position:absolute;inset:0;align-items:center;justify-content:center;font-size:13px;color:var(--gray-400);background:#f8fafc;border-radius:8px;">Belum ada data</div>
            </div>
          </div>
        </div>

        <div id="mon-chart-aggregate" style="display:none;">
          <div class="chart-wrap">
            <div class="chart-label">Grafik Latency — <span id="mon-chart-date-label3">—</span></div>
            <div class="chart-canvas-wrap">
              <canvas id="mon-chart" role="img" aria-label="Grafik latency switch"></canvas>
              <div id="mon-chart-empty" style="display:none;position:absolute;inset:0;align-items:center;justify-content:center;font-size:13px;color:var(--gray-400);background:#f8fafc;border-radius:8px;">Belum ada data</div>
            </div>
          </div>
        </div>

        <div id="mon-incident-section">
          <div class="section-label" style="margin-top:4px;">Riwayat Incident — <span id="mon-inc-date-label">—</span></div>
          <div class="incident-wrap">
            <table class="incident-table">
              <thead>
                <tr>
                  <th style="width:32px">#</th>
                  <th>Mulai DOWN</th><th>Kembali UP</th><th>Durasi</th><th>Status</th>
                </tr>
              </thead>
              <tbody id="mon-incident-tbody">
                <tr><td colspan="5" style="text-align:center;color:var(--gray-400);padding:16px 0;font-size:12px;">Memuat...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

    <div class="mon-modal-footer">
      <button class="btn btn-ghost btn-sm" onclick="monCloseDetail()">Tutup</button>
    </div>
  </div>
</div>
@endsection


@push('styles')
<style>
.mon-day-pills {
    cursor: grab;
    scroll-behavior: smooth;
}
.mon-day-pills:active {
    cursor: grabbing;
}
.mon-mode-tab {
    padding:8px 16px; font-size:12.5px; font-weight:600; font-family:inherit;
    border:none; border-bottom:2.5px solid transparent; background:transparent;
    color:var(--gray-400); cursor:pointer; transition:all .15s;
    margin-right:2px;
}
.mon-mode-tab:hover  { color:var(--gray-600); }
.mon-mode-tab.active { color:var(--red-500); border-bottom-color:var(--red-400); }
#mon-breadcrumb { display:flex !important; }
</style>
@endpush

@push('styles')
<style>
/* ── Mode tabs ── */
.mon-mode-tab {
    padding:7px 16px; font-size:12.5px; font-weight:600; font-family:inherit;
    border:none; border-bottom:2px solid transparent; background:transparent;
    color:var(--gray-400); cursor:pointer; transition:all .15s; border-radius:0;
}
.mon-mode-tab:hover { color:var(--gray-600); }
.mon-mode-tab.active { color:var(--red-500); border-bottom-color:var(--red-400); }
</style>
@endpush


@section('scripts')
<script>
window.NetWatch = {
    csrfToken : "{{ csrf_token() }}",
    routes    : { switchDetail: "{{ route('admin.monitoring.switch.detail.ajax', ':id') }}" },
};
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
/* ================================================================
   STATE GLOBAL
   ================================================================ */
var monFilter          = 'all';
var monSearch          = '';
var monRefTimer        = null;
var monChart        = null;
var monChartHourly  = null;
var monChartRaw     = null;
var monCurrentSwitchId = null;
var monCurrentMode     = 'daily';

/*
  monCtx menyimpan "koordinat" periode aktif per mode:
    daily   : { date: 'YYYY-MM-DD' }
    weekly  : { year: N, week: N, nav_year: N, nav_month: N }
    monthly : { year: N, month: N }
    yearly  : { year: N }
*/
var monCtx  = {};
var monNav  = [];   // array nav items dari response terakhir

/* ================================================================
   INIT
   ================================================================ */
document.addEventListener('DOMContentLoaded', function () {
    monUpdateTime();
    monSetAutoRefresh(document.getElementById('mon-refresh-interval').value);
    monApplyFilters();

    var tbody = document.getElementById('mon-tbody');
    if (tbody && typeof Sortable !== 'undefined') {
        Sortable.create(tbody, {
            handle:'.drag-handle', animation:180,
            ghostClass:'sortable-ghost', chosenClass:'sortable-chosen', dragClass:'sortable-drag',
            onEnd:function(){ tbody.querySelectorAll('tr.data-row').forEach(function(row,i){ var n=row.querySelector('.row-number');if(n)n.textContent=i+1; }); }
        });
    }
    document.getElementById('mon-modal').addEventListener('click', function(e){ if(e.target===this) monCloseDetail(); });
});

function monUpdateTime(){
    var n=new Date(),el=document.getElementById('mon-last-updated');
    if(el) el.textContent=pad(n.getHours())+':'+pad(n.getMinutes())+':'+pad(n.getSeconds());
}
function pad(v){ return String(v).padStart(2,'0'); }

/* ================================================================
   FILTER / SEARCH
   ================================================================ */
function monSetFilter(el){
    document.querySelectorAll('.chip').forEach(function(c){c.classList.remove('active');});
    el.classList.add('active'); monFilter=el.getAttribute('data-filter'); monApplyFilters();
}
function monFilterTable(val){ monSearch=(val||'').toLowerCase().trim(); monApplyFilters(); }
function monApplyFilters(){
    var rows=document.querySelectorAll('#mon-tbody tr.data-row'),vis=0;
    rows.forEach(function(row){
        var fm=true;
        if(monFilter==='up')       fm=row.dataset.hasUp==='1';
        if(monFilter==='down')     fm=row.dataset.hasDown==='1';
        if(monFilter==='anomaly')  fm=row.dataset.hasAnomaly==='1';
        if(monFilter==='disabled') fm=row.dataset.hasDisabled==='1';
        var sm=!monSearch||(row.dataset.search||'').includes(monSearch);
        var show=fm&&sm; row.style.display=show?'':'none'; if(show)vis++;
        row.querySelectorAll('.sw-card').forEach(function(card){
            var ia=card.dataset.active==='1';
            card.style.display=(monFilter==='disabled')?(!ia?'':'none'):(ia?'':'none');
        });
    });
    var vc=document.getElementById('mon-visible-count'); if(vc)vc.textContent=vis;
}

/* ================================================================
   AUTO REFRESH
   ================================================================ */
function monSetAutoRefresh(sec){
    if(monRefTimer) clearInterval(monRefTimer);
    var s=parseInt(sec); if(s>0) monRefTimer=setInterval(monRefreshNow,s*1000);
}
function monRefreshNow(){
    var btn=document.getElementById('mon-btn-refresh');
    if(btn) btn.classList.add('spinning');
    setTimeout(function(){ if(btn) btn.classList.remove('spinning'); monUpdateTime(); },800);
}

/* ================================================================
   FORMAT HELPERS
   ================================================================ */
function fmtTime(str){
    if(!str) return '—'; var d=new Date(str);
    return pad(d.getHours())+':'+pad(d.getMinutes())+':'+pad(d.getSeconds());
}
function fmtDuration(s){
    if(s==null||isNaN(s)||s<0) return '—';
    if(s<60)   return s+' dtk';
    if(s<3600) return Math.floor(s/60)+' mnt '+(s%60)+' dtk';
    return Math.floor(s/3600)+' jam '+Math.floor((s%3600)/60)+' mnt';
}
function durClass(s){ if(s==null) return 'dur-short'; if(s>=300) return 'dur-long'; if(s>=60) return 'dur-medium'; return 'dur-short'; }

/* ================================================================
   MODE SWITCH (tab diklik)
   ================================================================ */
function monSwitchMode(mode){
    monCurrentMode = mode;
    document.querySelectorAll('.mon-mode-tab').forEach(function(t){
        t.classList.toggle('active', t.dataset.mode===mode);
    });

    var params = {mode: mode};

    // Jika ada konteks aktif, sesuaikan periode
if(mode === 'weekly'){
    if(monCtx.year && monCtx.week){
        // dari tab weekly sebelumnya — pakai week yang aktif
        params.year = monCtx.year;
        params.week = monCtx.week;
    } else if(monCtx.year && monCtx.month){
        // dari tab monthly — ke minggu yang mengandung hari ini di bulan itu,
        // atau minggu terakhir bulan itu kalau bukan bulan ini
        var today = new Date();
        var isCurrentMonth = (monCtx.year === today.getFullYear() && monCtx.month === today.getMonth()+1);
        if(isCurrentMonth){
            // biarkan default → backend pakai minggu sekarang
        } else {
            // hari terakhir bulan itu (bukan hari pertama!)
            var lastDay = new Date(monCtx.year, monCtx.month, 0); // day=0 = hari terakhir bulan
            params.date = monCtx.year+'-'+String(monCtx.month).padStart(2,'0')+'-'+String(lastDay.getDate()).padStart(2,'0');
        }
    }
    // kalau tidak ada context → default ke minggu sekarang, tidak kirim params tambahan
}
    if(mode === 'daily' && monCtx.year && monCtx.month){
        var today = new Date();
        // Kalau bulan aktif = bulan ini, pakai hari ini; kalau lain, pakai hari pertama
        if(monCtx.year === today.getFullYear() && monCtx.month === today.getMonth()+1){
            // biarkan default (hari ini)
        } else {
            params.date = monCtx.year + '-' + String(monCtx.month).padStart(2,'0') + '-01';
        }
    }
    if(mode === 'monthly' && monCtx.year){
        params.year = monCtx.year;
    }
    if(mode === 'yearly' && monCtx.year){
        params.year = monCtx.year;
    }

    monCtx = {};
    monNav = [];
    monDoFetch(params);
}

/* ================================================================
   NAVIGATOR PILLS
   ================================================================ */
function monRenderPills(navItems){
    monNav = navItems || [];
    var container = document.getElementById('mon-day-pills');
    if(!container) return;

    container.innerHTML = monNav.map(function(item, idx){
        var dotCls = item.has_data
            ? (item.uptime_pct >= 95 ? 'dot-ok' : (item.uptime_pct >= 70 ? 'dot-partial' : 'dot-bad'))
            : 'dot-nodata';
        var isCls = item.is_active ? 'active' : '';
        var noCls = item.has_data  ? '' : 'no-data';
        return '<div class="mon-day-pill '+isCls+' '+noCls+'" data-idx="'+idx+'" onclick="monPillClick('+idx+')">'
            + '<span class="pill-date">'+(item.short||item.label)+'</span>'
            + '<span class="pill-label">'+item.label+'</span>'
            + '<span class="pill-dot '+dotCls+'"'+(item.uptime_pct!=null?' title="Uptime '+item.uptime_pct+'%"':'')+' ></span>'
            + '</div>';
    }).join('');

    var ap = container.querySelector('.mon-day-pill.active');
    if(ap) setTimeout(function(){ ap.scrollIntoView({block:'nearest',inline:'center',behavior:'smooth'}); }, 50);

    var activeIdx = monNav.findIndex(function(it){ return it.is_active; });
    if(activeIdx < 0) activeIdx = monNav.length - 1;

    var prev = document.getElementById('mon-nav-prev');
    var next = document.getElementById('mon-nav-next');

    // Weekly: nav fix 5 minggu, prev/next hanya geser dalam array
    if(monCurrentMode === 'weekly'){
        if(prev) prev.disabled = (activeIdx <= 0);
        if(next) next.disabled = (activeIdx >= monNav.length - 1);
    } else {
        // Mode lain tetap bisa keluar array
        if(prev) prev.disabled = false;
        if(next){
            var canNext = activeIdx < monNav.length - 1;
            if(!canNext && monNav[activeIdx]){
                var item = monNav[activeIdx];
                var today = new Date(); today.setHours(0,0,0,0);
                if(monCurrentMode === 'daily' && item.date){
                    var parts = item.date.split('-');
                    var d = new Date(parts[0], parts[1]-1, parts[2]);
                    d.setDate(d.getDate()+1);
                    canNext = d <= today;
                } else if(monCurrentMode === 'monthly'){
                    var now = new Date();
                    canNext = !(item.year===now.getFullYear() && item.month===now.getMonth()+1);
                } else if(monCurrentMode === 'yearly'){
                    canNext = item.year < new Date().getFullYear();
                }
            }
            next.disabled = !canNext;
        }
    }

    monInitPillDrag(container);
}

/* Drag / swipe horizontal pada pill container */
function monInitPillDrag(el){
    if(el._dragInit) return;
    el._dragInit = true;
    var isDown = false, startX, scrollLeft;

    el.addEventListener('mousedown', function(e){
        isDown    = true;
        startX    = e.pageX - el.offsetLeft;
        scrollLeft= el.scrollLeft;
        el.style.cursor = 'grabbing';
        el.style.userSelect = 'none';
    });
    el.addEventListener('mouseleave', function(){ isDown=false; el.style.cursor=''; });
    el.addEventListener('mouseup',    function(){ isDown=false; el.style.cursor=''; });
    el.addEventListener('mousemove',  function(e){
        if(!isDown) return;
        e.preventDefault();
        var x    = e.pageX - el.offsetLeft;
        var walk = (x - startX) * 1.2;
        el.scrollLeft = scrollLeft - walk;
    });

    // Touch support
    var touchStartX, touchScrollLeft;
    el.addEventListener('touchstart', function(e){
        touchStartX    = e.touches[0].pageX;
        touchScrollLeft= el.scrollLeft;
    }, {passive:true});
    el.addEventListener('touchmove', function(e){
        var dx = touchStartX - e.touches[0].pageX;
        el.scrollLeft = touchScrollLeft + dx;
    }, {passive:true});
}

/* Nav arrow — untuk weekly fetch periode di luar nav array */
function monNavPeriod(dir){
    var activeIdx = monNav.findIndex(function(it){ return it.is_active; });
    if(activeIdx < 0) activeIdx = monNav.length - 1;
    var ni = activeIdx + dir;

    if(ni >= 0 && ni < monNav.length){
        // Masih dalam nav array — klik pill biasa
        monPillClick(ni);
        return;
    }

    // Di luar array — hitung periode baru dari yang aktif
    var activeItem = monNav[activeIdx];
    if(!activeItem) return;

    var params = {mode: monCurrentMode};

    if(monCurrentMode === 'weekly'){
        // Hitung isoWeek aktif lalu geser ±1
        var mon = new Date(activeItem.week_start + 'T00:00:00');
        mon.setDate(mon.getDate() + dir * 7);
        // Konversi ke ISO week
        var tmp = new Date(mon);
        tmp.setHours(0,0,0,0);
        tmp.setDate(tmp.getDate() + 4 - (tmp.getDay()||7));
        var yearStart = new Date(tmp.getFullYear(),0,1);
        var isoWeek = Math.ceil((((tmp-yearStart)/86400000)+1)/7);
        var isoYear = tmp.getFullYear();
        params.year = isoYear;
        params.week = isoWeek;
    }
    else if(monCurrentMode === 'daily'){
        // Jangan sampai ke masa depan
        var today = new Date(); today.setHours(0,0,0,0);
        var d = new Date(activeItem.date + 'T00:00:00');
        d.setDate(d.getDate() + dir);
        if(d > today) return;
        params.date = d.toISOString().slice(0,10);
    }
    else if(monCurrentMode === 'monthly'){
        var y = activeItem.year, m = activeItem.month + dir;
        if(m < 1){ m=12; y--; }
        if(m > 12){ m=1;  y++; }
        var today2 = new Date();
        if(y > today2.getFullYear() || (y===today2.getFullYear() && m>today2.getMonth()+1)) return;
        params.year = y; params.month = m;
    }
    else if(monCurrentMode === 'yearly'){
        var ny = activeItem.year + dir;
        if(ny > new Date().getFullYear()) return;
        params.year = ny;
    }

    monCtx = {}; monNav = [];
    monDoFetch(params);
}

function monPillClick(idx){
    var item = monNav[idx];
    if(!item || !monCurrentSwitchId) return;

    var params = {mode: monCurrentMode};

    if(item.type === 'week'){
        params.date = item.week_start;
    }
    else if(item.type === 'day'){
        params.date = item.date;
    }
    else if(item.type === 'month'){
        params.year  = item.year;
        params.month = item.month;
    }
    else if(item.type === 'year'){
        params.year = item.year;
    }

    monDoFetch(params);
}

function monNavPeriod(dir){
    var activeIdx = monNav.findIndex(function(it){ return it.is_active; });
    if(activeIdx < 0) activeIdx = monNav.length - 1;
    var ni = activeIdx + dir;

    if(ni >= 0 && ni < monNav.length){
        monPillClick(ni);
        return;
    }

    // Di luar array — hitung dari week_start aktif
    var activeItem = monNav[activeIdx];
    if(!activeItem) return;

    var params = {mode: monCurrentMode};

    if(monCurrentMode === 'weekly'){
        var parts = activeItem.week_start.split('-');
        var d = new Date(parts[0], parts[1]-1, parts[2]);
        d.setDate(d.getDate() + dir * 7);

        var today = new Date(); today.setHours(0,0,0,0);
        if(d > today) return;

        params.date = d.getFullYear()+'-'
            +String(d.getMonth()+1).padStart(2,'0')+'-'
            +String(d.getDate()).padStart(2,'0');
    }
    else if(monCurrentMode === 'daily'){
        var parts = activeItem.date.split('-');
        var d = new Date(parts[0], parts[1]-1, parts[2]);
        d.setDate(d.getDate() + dir);
        var today = new Date(); today.setHours(0,0,0,0);
        if(d > today) return;
        params.date = d.getFullYear()+'-'
            +String(d.getMonth()+1).padStart(2,'0')+'-'
            +String(d.getDate()).padStart(2,'0');
    }
    else if(monCurrentMode === 'monthly'){
        var y = activeItem.year, m = activeItem.month + dir;
        if(m < 1){ m=12; y--; }
        if(m > 12){ m=1; y++; }
        var now = new Date();
        if(y > now.getFullYear() || (y===now.getFullYear() && m > now.getMonth()+1)) return;
        params.year = y; params.month = m;
    }
    else if(monCurrentMode === 'yearly'){
        var ny = activeItem.year + dir;
        if(ny > new Date().getFullYear()) return;
        params.year = ny;
    }

    monCtx = {}; monNav = [];
    monDoFetch(params);
}
/* ================================================================
   BREADCRUMB — konteks hierarki navigasi
   Tahunan: "2026"
   Bulanan: "2026 › Juni"  + klik tahun → pindah ke yearly
   Mingguan: "2026 › Juni › Mgg ke-2"  + klik atas
   Harian: "2026 › Juni › Mgg ke-2 › Senin 2/6"
   ================================================================ */
function monRenderBreadcrumb(data){
    var el = document.getElementById('mon-breadcrumb');
    if(!el) return;
    var mode  = data.mode;
    var parts = [];
    var mn    = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    var mfull = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

    if(mode==='yearly'){
        parts.push('<span style="color:var(--gray-700);font-weight:600;">'+data.year+'</span>');
    }
    if(mode==='monthly'){
        parts.push('<span class="mon-bc-link" onclick="monSwitchMode(\'yearly\')">'+data.year+'</span>');
        parts.push('<span>›</span>');
        parts.push('<span style="color:var(--gray-700);font-weight:600;">'+mfull[data.month-1]+'</span>');
    }
    if(mode==='weekly'){
        var navYear  = data.nav_year  || data.year;
        var navMonth = data.nav_month || 1;
        parts.push('<span class="mon-bc-link" onclick="monSwitchMode(\'yearly\')">'+navYear+'</span>');
        parts.push('<span>›</span>');
        parts.push('<span class="mon-bc-link" onclick="monFetchMonthly('+navYear+','+navMonth+')">'+mfull[navMonth-1]+'</span>');
        parts.push('<span>›</span>');
        parts.push('<span style="color:var(--gray-700);font-weight:600;">'+data.period_label+'</span>');
    }
    if(mode==='daily' && data.date){
        var d = new Date(data.date+'T00:00:00');
        var weekNum = data.week_number || '';
        parts.push('<span style="color:var(--gray-600);">'+d.getFullYear()+' › '+mn[d.getMonth()]+' › '+d.toLocaleDateString('id-ID',{weekday:'short',day:'numeric'})+'</span>');
    }

    if(parts.length){
        el.innerHTML = parts.join(' ');
        el.style.display = 'flex';
    } else {
        el.style.display = 'none';
    }
}

function monFetchMonthly(year, month){
    monCurrentMode = 'monthly';
    document.querySelectorAll('.mon-mode-tab').forEach(function(t){ t.classList.toggle('active', t.dataset.mode==='monthly'); });
    monDoFetch({mode:'monthly', year:year, month:month});
}

/* ================================================================
   MODAL — OPEN / CLOSE / FETCH
   ================================================================ */
function monOpenDetail(id){
    monCurrentSwitchId = id;
    monCurrentMode     = 'daily';
    monCtx             = {};
    monNav             = [];

    document.querySelectorAll('.mon-mode-tab').forEach(function(t){ t.classList.toggle('active', t.dataset.mode==='daily'); });
    document.getElementById('mon-modal').classList.add('show');
    document.getElementById('mon-modal-loading').style.display = 'block';
    document.getElementById('mon-modal-content').style.display = 'none';
    document.getElementById('mon-breadcrumb').style.display    = 'none';
    document.getElementById('mon-hist-banner').style.display   = 'none';

    monDoFetch({mode:'daily'});
}

function monDoFetch(params){
    if(!monCurrentSwitchId) return;

    var content = document.getElementById('mon-modal-content');
    var loading = document.getElementById('mon-modal-loading');

    if(content.style.display !== 'none'){
        content.style.opacity      = '0.4';
        content.style.pointerEvents= 'none';
    } else {
        loading.style.display = 'block';
        loading.innerHTML = '<svg style="width:28px;height:28px;animation:spin .8s linear infinite;margin-bottom:8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10" stroke-width="2"/><path d="M3.51 15a9 9 0 1 0 .49-3.96" stroke-width="2"/></svg><div style="font-size:13px;">Memuat data...</div>';
    }

    var url = window.NetWatch.routes.switchDetail.replace(':id', monCurrentSwitchId);
    var qs  = Object.entries(params)
        .filter(function(kv){ return kv[1] !== undefined && kv[1] !== null && kv[1] !== ''; })
        .map(function(kv){ return encodeURIComponent(kv[0])+'='+encodeURIComponent(kv[1]); })
        .join('&');
    if(qs) url += '?' + qs;

    fetch(url, {headers:{'Accept':'application/json','X-CSRF-TOKEN':window.NetWatch.csrfToken}})
        .then(function(r){ if(!r.ok) return r.json().then(function(e){ throw new Error(e.message||'HTTP '+r.status); }); return r.json(); })
        .then(function(data){
            if(data.error) throw new Error(data.message||'Gagal memuat data');
            // Simpan context periode aktif
            if(data.mode==='daily')   monCtx = {date: data.date};
            if(data.mode==='weekly')  monCtx = {year: data.year, week: data.week, nav_year: data.nav_year, nav_month: data.nav_month};
            if(data.mode==='monthly') monCtx = {year: data.year, month: data.month};
            if(data.mode==='yearly')  monCtx = {year: data.year};

            monRenderDetail(data);
        })
        .catch(function(err){
            loading.innerHTML = '<div style="color:#dc2626;font-size:13px;padding:20px 0;text-align:center;">&#9888; '+err.message+'</div>';
            loading.style.display = 'block';
            content.style.opacity      = '';
            content.style.pointerEvents= '';
            content.style.display      = 'none';
        });
}

function monCloseDetail(){
    document.getElementById('mon-modal').classList.remove('show');
    if(monChart)       { monChart.destroy();       monChart       = null; }
    if(monChartHourly) { monChartHourly.destroy();  monChartHourly = null; }
    if(monChartRaw)    { monChartRaw.destroy();      monChartRaw    = null; }
    monCurrentSwitchId = null; monCtx = {}; monNav = [];
}

/* ================================================================
   RENDER DETAIL
   ================================================================ */
function monRenderDetail(data){
    var sw        = data.switch;
    var stats     = data.stats     || {};
    var incidents = data.incidents || [];
    var mode      = data.mode;
    var label     = data.period_label || '—';

    /* header */
    document.getElementById('mon-modal-name').textContent = sw.name || '—';
    document.getElementById('mon-modal-ip').textContent   = sw.ip   || '—';

    /* breadcrumb */
    monRenderBreadcrumb(data);

    /* nav pills */
    if(data.nav && data.nav.length) monRenderPills(data.nav);

    /* banner historis */
    var isNow = (mode==='daily' && data.is_today)
             || (mode==='yearly'  && data.year  === new Date().getFullYear())
             || (mode==='monthly' && data.year  === new Date().getFullYear() && data.month === new Date().getMonth()+1)
             || (mode==='weekly'  && data.is_current_week);
    var banner = document.getElementById('mon-hist-banner');
    if(!isNow){
        document.getElementById('mon-hist-banner-text').textContent = '📅  ' + label;
        banner.style.display = 'flex';
    } else {
        banner.style.display = 'none';
    }

    /* label semua elemen yang pakai period label */
['mon-uptime-date-label','mon-stat-date-label',
 'mon-chart-date-label','mon-chart-date-label2','mon-chart-date-label3',
 'mon-inc-date-label'].forEach(function(id){
    var el=document.getElementById(id); if(el) el.textContent=label;
});
    var tp=document.getElementById('mon-thr-period'); if(tp) tp.textContent=label.toLowerCase();

    /* badge status */
    var st  = (sw.status||'unknown').toLowerCase();
    var bcl = st==='up'?'badge-up':st==='down'?'badge-down':(st==='anomaly'||st==='abnormal')?'badge-anomaly':'badge-unknown';
    var badge = document.getElementById('mon-badge');
    badge.className = 'badge '+bcl;
    badge.innerHTML = '<span class="badge-dot"></span>'+st.toUpperCase();

    var lel = document.getElementById('mon-anomaly-label');
    if(data.anomaly_reason){ lel.textContent='⚠ '+data.anomaly_reason; lel.style.display=''; }
    else lel.style.display='none';

    /* lokasi */
    var loc = sw.location;
    document.getElementById('mon-loc-text').textContent = loc
        ? [loc.building, loc.floor||null, loc.room].filter(Boolean).join(' — ') : '—';

    /* detail grid */
    document.getElementById('mon-code').textContent      = sw.code  || '—';
    document.getElementById('mon-ip2').textContent       = sw.ip    || '—';
    document.getElementById('mon-lastcheck').textContent = fmtTime(sw.last_check);
    var lastLog = (data.logs && data.logs.length) ? data.logs[0] : null;
    document.getElementById('mon-ping').textContent = (lastLog && lastLog.latency!=null) ? lastLog.latency+' ms' : '—';

    /* uptime bar */
    var pct = data.uptime_pct;
    document.getElementById('mon-uptime-bar').style.width = pct!=null ? pct+'%' : '0%';
    document.getElementById('mon-uptime-pct').textContent = pct!=null ? pct+'%' : '—';

    /* stats */
    document.getElementById('mon-stat-avg').textContent  = stats.avg_latency!=null ? stats.avg_latency  : '—';
    document.getElementById('mon-stat-min').textContent  = stats.min_latency!=null ? stats.min_latency  : '—';
    document.getElementById('mon-stat-max').textContent  = stats.max_latency!=null ? stats.max_latency  : '—';
    document.getElementById('mon-stat-loss').textContent = stats.packet_loss!=null ? stats.packet_loss+'%' : '—';

    /* threshold box */
    var threshold  = data.threshold || sw.threshold_latency || null;
    var thrBox     = document.getElementById('mon-threshold-box');
    var thrAvgTag  = document.getElementById('mon-thr-avg-tag');
    var avgLat     = stats.avg_latency;
    var timeoutCnt = stats.timeout_count!=null ? stats.timeout_count : 0;
    var totalPings = stats.total!=null ? stats.total : 0;

    document.getElementById('mon-thr-val').textContent     = threshold!=null ? threshold+' ms' : 'Tidak dikonfigurasi';
    document.getElementById('mon-thr-timeout').textContent = timeoutCnt+'x timeout / '+totalPings+' ping';

    if(threshold!=null && avgLat!=null){
        thrAvgTag.textContent = avgLat+' ms';
        if(avgLat > threshold)           { thrAvgTag.className='threshold-tag tg-breach'; thrBox.className='threshold-box thr-anomaly'; }
        else if(avgLat > threshold*0.8)  { thrAvgTag.className='threshold-tag tg-warn';   thrBox.className='threshold-box thr-anomaly'; }
        else                             { thrAvgTag.className='threshold-tag tg-ok';      thrBox.className='threshold-box thr-ok'; }
    } else {
        thrAvgTag.textContent = avgLat!=null ? avgLat+' ms' : '—';
        thrAvgTag.className   = 'threshold-tag tg-ok';
        thrBox.className = st==='down'?'threshold-box thr-down':(st==='anomaly'||st==='abnormal')?'threshold-box thr-anomaly':'threshold-box thr-ok';
    }
    var trRow = document.getElementById('mon-thr-reason-row');
    if(data.anomaly_reason){ document.getElementById('mon-thr-reason').textContent=data.anomaly_reason; trRow.style.display=''; }
    else trRow.style.display='none';

    /* chart */
    monRenderChart(data);

    /* incident — hanya mode daily */
    var incSection = document.getElementById('mon-incident-section');
    if(mode==='daily'){
        incSection.style.display='';
        monRenderIncidents(incidents, label);
    } else {
        incSection.style.display='none';
    }

    /* show content */
    document.getElementById('mon-modal-loading').style.display = 'none';
    var contentEl = document.getElementById('mon-modal-content');
    contentEl.style.display      = 'block';
    contentEl.style.opacity      = '';
    contentEl.style.pointerEvents= '';
}

/* ================================================================
   CHART
   ================================================================ */
function monRenderChart(data){
    var mode      = data.mode;
    var threshold = data.threshold || null;

    // Hancurkan semua chart lama
    if(monChart)       { monChart.destroy();       monChart       = null; }
    if(monChartHourly) { monChartHourly.destroy();  monChartHourly = null; }
    if(monChartRaw)    { monChartRaw.destroy();      monChartRaw    = null; }

    var dailyWrap = document.getElementById('mon-chart-daily');
    var aggWrap   = document.getElementById('mon-chart-aggregate');

    if(mode === 'daily'){
        dailyWrap.style.display = '';
        aggWrap.style.display   = 'none';
        monRenderChartHourly(data, threshold);
        monRenderChartRaw(data, threshold);
    } else {
        dailyWrap.style.display = 'none';
        aggWrap.style.display   = '';
        monRenderChartAggregate(data, threshold);
    }
}

/* ── Chart 1: Per Jam (24 slot fix) ── */
function monRenderChartHourly(data, threshold){
    var canvas  = document.getElementById('mon-chart-hourly');
    var emptyEl = document.getElementById('mon-chart-hourly-empty');
    var logs    = (data.logs||[]).slice().reverse();

    // Kelompokkan per jam
    var hourMap = {};
    logs.forEach(function(l){
        if(!l.checked_at) return;
        var h = new Date(l.checked_at).getHours();
        if(!hourMap[h]) hourMap[h] = { latencies:[], status:l.status };
        if(l.latency != null) hourMap[h].latencies.push(parseFloat(l.latency));
        hourMap[h].status = l.status;
    });

    var labels=[], values=[], ptColors=[];
    for(var h=0; h<24; h++){
        labels.push(String(h).padStart(2,'0')+':00');
        var slot = hourMap[h];
        if(!slot){
            values.push(null);
            ptColors.push('rgba(0,0,0,0)');
        } else {
            var avg = slot.latencies.length
                ? Math.round(slot.latencies.reduce(function(a,b){return a+b;},0)/slot.latencies.length)
                : null;
            values.push(avg);
            var s=(slot.status||'').toLowerCase();
            ptColors.push(s==='up'?'#22c55e':s==='down'?'#ef4444':'#f59e0b');
        }
    }

    var hasData = values.some(function(v){ return v!==null; });
    if(!hasData){ monShowChartEmpty(canvas,emptyEl,'Belum ada data latency'); return; }
    canvas.style.display=''; emptyEl.style.display='none';

    var datasets = [{
        label:'Avg Latency/Jam', data:values,
        borderColor:'#3b82f6', backgroundColor:'rgba(59,130,246,.07)',
        borderWidth:2,
        pointRadius:values.map(function(v){ return v!==null?4:0; }),
        pointBackgroundColor:ptColors, pointBorderColor:'#fff', pointBorderWidth:1.5,
        fill:true, tension:0.4, spanGaps:true,
    }];
    if(threshold) datasets.push({
        label:'Threshold ('+threshold+' ms)',
        data:new Array(24).fill(threshold),
        borderColor:'rgba(239,68,68,.45)', borderDash:[5,4],
        borderWidth:1.5, pointRadius:0, fill:false,
    });

    monChartHourly = new Chart(canvas.getContext('2d'),{
        type:'line', data:{labels:labels, datasets:datasets},
        options:{
            responsive:true, maintainAspectRatio:false,
            plugins:{
                legend:{display:!!threshold, labels:{font:{size:11},boxWidth:14,padding:8}},
                tooltip:{callbacks:{label:function(ctx){
                    if(ctx.datasetIndex>0) return 'Threshold: '+threshold+' ms';
                    if(ctx.raw===null) return 'Tidak ada ping';
                    var slot=hourMap[ctx.dataIndex];
                    return (ctx.raw)+' ms avg · '+(slot?slot.latencies.length:0)+' ping · '+(slot?slot.status.toUpperCase():'');
                }}}
            },
            scales:{
                x:{grid:{display:false},ticks:{font:{size:10,family:'JetBrains Mono,monospace'},callback:function(v,i){ return i%2===0?labels[i]:''; }}},
                y:{grid:{color:'#f1f5f9'},beginAtZero:true,ticks:{font:{size:10},callback:function(v){return v+' ms';}}}
            }
        }
    });
}

/* ── Chart 2: Raw Ping (max 120 titik terakhir) ── */
function monRenderChartRaw(data, threshold){
    var canvas  = document.getElementById('mon-chart-raw');
    var emptyEl = document.getElementById('mon-chart-raw-empty');
    var logs    = (data.logs||[]).slice().reverse().slice(-120); // max 120 ping terakhir

    var hasLat = logs.some(function(l){ return l.latency!=null; });
    if(!hasLat){ monShowChartEmpty(canvas,emptyEl,'Belum ada data ping'); return; }
    canvas.style.display=''; emptyEl.style.display='none';

    var labels   = logs.map(function(l){ return fmtTime(l.checked_at).substring(0,5); });
    var values   = logs.map(function(l){ return l.latency!=null?parseFloat(l.latency):null; });
    var ptColors = logs.map(function(l){
        var s=(l.status||'').toLowerCase();
        return s==='up'?'#22c55e':s==='down'?'#ef4444':'#f59e0b';
    });

    var datasets = [{
        label:'Latency (per ping)', data:values,
        borderColor:'#ef4444', backgroundColor:'rgba(239,68,68,.06)',
        borderWidth:1.5,
        pointRadius:values.map(function(v){ return v!==null?2.5:0; }),
        pointBackgroundColor:ptColors, pointBorderColor:'#fff', pointBorderWidth:1,
        fill:true, tension:0.2, spanGaps:true,
    }];
    if(threshold) datasets.push({
        label:'Threshold ('+threshold+' ms)',
        data:new Array(logs.length).fill(threshold),
        borderColor:'rgba(239,68,68,.45)', borderDash:[5,4],
        borderWidth:1.5, pointRadius:0, fill:false,
    });

    monChartRaw = new Chart(canvas.getContext('2d'),{
        type:'line', data:{labels:labels, datasets:datasets},
        options:{
            responsive:true, maintainAspectRatio:false,
            plugins:{
                legend:{display:!!threshold, labels:{font:{size:11},boxWidth:14,padding:8}},
                tooltip:{callbacks:{label:function(ctx){
                    if(ctx.datasetIndex>0) return 'Threshold: '+threshold+' ms';
                    var l=logs[ctx.dataIndex];
                    return (ctx.raw!=null?ctx.raw+' ms':'timeout')+' · '+(l?l.status.toUpperCase():'');
                }}}
            },
            scales:{
                x:{grid:{display:false},ticks:{font:{size:10,family:'JetBrains Mono,monospace'},maxTicksLimit:12}},
                y:{grid:{color:'#f1f5f9'},beginAtZero:true,ticks:{font:{size:10},callback:function(v){return v+' ms';}}}
            }
        }
    });
}

/* ── Chart Agregat (weekly/monthly/yearly) — tidak berubah ── */
function monRenderChartAggregate(data, threshold){
    var canvas  = document.getElementById('mon-chart');
    var emptyEl = document.getElementById('mon-chart-empty');
    canvas.getContext('2d').clearRect(0,0,canvas.width,canvas.height);

    var chartData = data.chart_data || [];
    var hasData   = chartData.some(function(d){ return d.avg!=null; });
    if(!hasData){ monShowChartEmpty(canvas,emptyEl,'Belum ada data untuk periode ini'); return; }
    canvas.style.display=''; emptyEl.style.display='none';

    var labels  = chartData.map(function(d){ return d.label; });
    var avgVals = chartData.map(function(d){ return d.avg; });
    var uptimes = chartData.map(function(d){ return d.uptime_pct; });

    var barColors  = uptimes.map(function(u){ if(u==null)return'rgba(226,232,240,.5)';if(u>=95)return'rgba(34,197,94,.3)';if(u>=70)return'rgba(245,158,11,.3)';return'rgba(239,68,68,.3)'; });
    var barBorders = uptimes.map(function(u){ if(u==null)return'#cbd5e1';if(u>=95)return'#22c55e';if(u>=70)return'#f59e0b';return'#ef4444'; });

    var datasets=[
        {type:'line',label:'Avg Latency (ms)',data:avgVals,yAxisID:'y',
         borderColor:'#ef4444',backgroundColor:'rgba(239,68,68,.08)',
         borderWidth:2,pointRadius:4,pointBackgroundColor:'#ef4444',
         pointBorderColor:'#fff',pointBorderWidth:1.5,fill:true,tension:0.35,spanGaps:true},
        {type:'bar',label:'Uptime (%)',data:uptimes,yAxisID:'y2',
         backgroundColor:barColors,borderColor:barBorders,borderWidth:1,borderRadius:4},
    ];
    if(threshold) datasets.push({
        type:'line',label:'Threshold ('+threshold+' ms)',data:new Array(labels.length).fill(threshold),yAxisID:'y',
        borderColor:'rgba(239,68,68,.4)',borderDash:[5,4],borderWidth:1.5,pointRadius:0,fill:false,
    });

    monChart = new Chart(canvas.getContext('2d'),{
        type:'bar', data:{labels:labels,datasets:datasets},
        options:{
            responsive:true,maintainAspectRatio:false,
            plugins:{
                legend:{display:true,labels:{font:{size:11},boxWidth:16,padding:10}},
                tooltip:{callbacks:{label:function(ctx){
                    if(ctx.dataset.label==='Uptime (%)') return 'Uptime: '+(ctx.raw!=null?ctx.raw+'%':'—');
                    if(ctx.dataset.label.startsWith('Threshold')) return 'Threshold: '+threshold+' ms';
                    var cd=chartData[ctx.dataIndex];
                    return 'Avg: '+(ctx.raw!=null?ctx.raw+' ms':'—')+(cd?' | Min: '+(cd.min||'—')+' Max: '+(cd.max||'—'):'');
                }}}
            },
            scales:{
                x:{grid:{display:false},ticks:{font:{size:10},maxRotation:45,autoSkip:false}},
                y:{position:'left',grid:{color:'#f1f5f9'},beginAtZero:true,ticks:{font:{size:10},callback:function(v){return v+' ms';}}},
                y2:{position:'right',grid:{drawOnChartArea:false},min:0,max:100,ticks:{font:{size:10},callback:function(v){return v+'%';}}}
            }
        }
    });
}

function monShowChartEmpty(canvas, emptyEl, msg){
    canvas.style.display='none'; emptyEl.style.display='flex'; emptyEl.textContent=msg;
}

/* ================================================================
   INCIDENT TABLE
   ================================================================ */
function monRenderIncidents(incidents, label){
    var tbody=document.getElementById('mon-incident-tbody');
    if(!incidents||!incidents.length){
        tbody.innerHTML='<tr><td colspan="5" style="text-align:center;color:#16a34a;padding:14px 0;font-size:12px;font-weight:600;">✓ Tidak ada incident pada '+label.toLowerCase()+'</td></tr>';
        return;
    }
    tbody.innerHTML=incidents.map(function(inc,i){
        var dc=durClass(inc.duration);
        return '<tr>'
            +'<td style="color:var(--gray-400);">'+(i+1)+'</td>'
            +'<td style="color:#dc2626;font-weight:600;">'+fmtTime(inc.start)+'</td>'
            +'<td class="'+(inc.resolved?'inc-resolved':'inc-ongoing')+'">'+(inc.resolved?fmtTime(inc.end):'● Masih berlangsung')+'</td>'
            +'<td><span class="inc-dur '+dc+'">'+fmtDuration(inc.duration)+'</span></td>'
            +'<td style="font-size:11px;font-weight:700;'+(inc.resolved?'color:#16a34a;':'color:#dc2626;')+'">'+(inc.resolved?'RESOLVED':'ONGOING')+'</td>'
            +'</tr>';
    }).join('');
}

/* ================================================================
   BREADCRUMB LINK STYLE
   ================================================================ */
document.addEventListener('DOMContentLoaded', function(){
    var style = document.createElement('style');
    style.textContent = '.mon-bc-link{color:var(--red-400);cursor:pointer;font-weight:500;}.mon-bc-link:hover{text-decoration:underline;}';
    document.head.appendChild(style);
});
</script>
@endsection