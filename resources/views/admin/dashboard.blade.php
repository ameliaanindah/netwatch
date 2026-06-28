@extends('layouts.admin')

@section('title', 'Dashboard')
@section('topbar-title', 'Dashboard')
@section('search-placeholder', 'Cari switch, IP, lokasi...')

@push('styles')
<style>
.alert-banner { background:var(--red-50); border:1px solid var(--red-200); border-radius:var(--radius); padding:13px 18px; display:flex; align-items:center; gap:12px; font-size:13px; color:var(--red-700); }
.alert-banner svg { width:18px; height:18px; color:var(--red-600); flex-shrink:0; }
.alert-banner strong { font-weight:700; }
.alert-dismiss { margin-left:auto; cursor:pointer; color:var(--red-400); font-size:20px; line-height:1; background:none; border:none; }

.stat-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; }
.stat-card { background:#fff; border:1px solid var(--gray-200); border-radius:var(--radius); padding:20px 22px; display:flex; align-items:center; gap:16px; box-shadow:var(--shadow-sm); position:relative; overflow:hidden; transition:box-shadow .2s; }
.stat-card:hover { box-shadow:var(--shadow-md); }
.stat-card::before { content:''; position:absolute; left:0; top:0; bottom:0; width:3px; background:var(--accent); }
.stat-icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:var(--icon-bg); flex-shrink:0; }
.stat-icon svg { width:22px; height:22px; }
.stat-label { font-size:12px; color:var(--gray-500); font-weight:500; margin-bottom:4px; }
.stat-value { font-size:26px; font-weight:800; color:var(--gray-900); line-height:1; }
.stat-sub { font-size:11.5px; color:var(--gray-400); margin-top:4px; }
.s-total  { --accent:var(--red-600);    --icon-bg:var(--red-50);    } .s-total  .stat-icon { color:var(--red-600); }
.s-up     { --accent:var(--green-500);  --icon-bg:var(--green-50);  } .s-up     .stat-icon { color:var(--green-600); }
.s-down   { --accent:var(--red-500);    --icon-bg:var(--red-50);    } .s-down   .stat-icon { color:var(--red-600); }
.s-anomaly{ --accent:var(--yellow-500); --icon-bg:var(--yellow-50); } .s-anomaly .stat-icon { color:var(--yellow-500); }

.two-col { display:grid; grid-template-columns:1fr 340px; gap:20px; }
.right-stack { display:flex; flex-direction:column; gap:20px; }

.live-indicator { display:inline-flex; align-items:center; gap:6px; font-size:11.5px; font-weight:700; color:var(--green-600); background:var(--green-50); padding:3px 10px; border-radius:20px; }
.live-dot { width:7px; height:7px; border-radius:50%; background:var(--green-500); animation:pulse 1.5s infinite; }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }

.badge { display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:20px; font-size:11px; font-weight:700; letter-spacing:.04em; }
.badge-dot { width:6px; height:6px; border-radius:50%; animation:pulse 2s infinite; }
.badge-up      { background:var(--green-50);  color:var(--green-600); } .badge-up      .badge-dot { background:var(--green-500); }
.badge-down    { background:var(--red-50);    color:var(--red-600);   } .badge-down    .badge-dot { background:var(--red-500); }
.badge-anomaly { background:var(--yellow-50); color:#92400e;          } .badge-anomaly .badge-dot { background:var(--yellow-500); }
.badge-unknown { background:var(--gray-100);  color:var(--gray-500);  } .badge-unknown .badge-dot { background:var(--gray-400); animation:none; }

.loc-list { display:flex; flex-direction:column; }
.loc-row { display:flex; align-items:center; padding:12px 22px; border-bottom:1px solid var(--gray-100); gap:16px; transition:background .12s; }
.loc-row:last-child { border-bottom:none; }
.loc-row:hover { background:var(--gray-50); }
.loc-name { flex:1; min-width:0; }
.loc-building { font-size:13px; font-weight:600; color:var(--gray-800); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.loc-floor { font-size:11.5px; color:var(--gray-400); margin-top:1px; }
.loc-switches { display:flex; flex-wrap:wrap; gap:5px; justify-content:flex-end; }
.sw-chip { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:20px; font-size:11.5px; font-weight:600; border:1px solid; white-space:nowrap; }
.sw-chip.up      { background:var(--green-50);  color:var(--green-600); border-color:#bbf7d0; }
.sw-chip.down    { background:var(--red-50);    color:var(--red-600);   border-color:#fecaca; }
.sw-chip.anomaly { background:var(--yellow-50); color:#92400e;          border-color:#fde68a; }
.sw-chip.unknown { background:var(--gray-100);  color:var(--gray-500);  border-color:var(--gray-200); }
.sw-chip-dot { width:6px; height:6px; border-radius:50%; background:currentColor; }
.no-sw { font-size:12px; color:var(--gray-400); font-style:italic; }

.mini-stats { display:grid; grid-template-columns:1fr 1fr; gap:12px; padding:18px 22px; }
.mini-stat { background:var(--gray-50); border-radius:8px; padding:14px; }
.mini-stat-label { font-size:11px; color:var(--gray-500); font-weight:500; }
.mini-stat-value { font-size:20px; font-weight:800; color:var(--gray-900); margin-top:4px; }
.mini-stat-value.red   { color:var(--red-600); }
.mini-stat-value.green { color:var(--green-600); }

.uptime-section { padding:18px 22px; border-top:1px solid var(--gray-100); }
.uptime-label { font-size:12px; font-weight:600; color:var(--gray-600); margin-bottom:10px; }
.uptime-bar-wrap { display:flex; gap:2px; }
.uptime-seg { height:6px; border-radius:3px; flex:1; }
.uptime-seg.ok      { background:var(--green-400); }
.uptime-seg.fail    { background:var(--red-400); }
.uptime-seg.warn    { background:var(--yellow-400); }
.uptime-seg.unknown { background:var(--gray-200); }
.uptime-legend { display:flex; gap:14px; margin-top:8px; }
.uptime-legend-item { display:flex; align-items:center; gap:5px; font-size:11px; color:var(--gray-500); }
.uptime-legend-dot { width:8px; height:8px; border-radius:50%; }

.event-list { display:flex; flex-direction:column; }
.event-item { display:flex; align-items:flex-start; gap:12px; padding:12px 22px; border-bottom:1px solid var(--gray-100); }
.event-item:last-child { border-bottom:none; }
.event-dot-wrap { margin-top:3px; flex-shrink:0; }
.event-dot { width:9px; height:9px; border-radius:50%; }
.event-dot.up      { background:var(--green-500); }
.event-dot.down    { background:var(--red-500); }
.event-dot.anomaly { background:var(--yellow-500); }
.event-dot.unknown { background:var(--gray-300); }
.event-msg  { font-size:12.5px; color:var(--gray-700); line-height:1.4; }
.event-msg strong { color:var(--gray-900); }
.event-time { font-size:11px; color:var(--gray-400); margin-top:2px; }

table.dash-table { width:100%; border-collapse:collapse; font-size:13px; }
table.dash-table thead tr { background:var(--gray-50); }
table.dash-table th { padding:10px 14px; text-align:left; font-size:11.5px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--gray-500); white-space:nowrap; border-bottom:1px solid var(--gray-200); }
table.dash-table td { padding:11px 14px; border-bottom:1px solid var(--gray-100); color:var(--gray-700); vertical-align:middle; }
table.dash-table tr:last-child td { border-bottom:none; }
table.dash-table tr:hover td { background:var(--gray-50); }
.td-ip   { font-family:'JetBrains Mono',monospace; font-size:12px; color:var(--gray-600); background:var(--gray-100); padding:2px 7px; border-radius:5px; }
.td-mono { font-family:'JetBrains Mono',monospace; font-size:12px; }

@media (max-width:1100px) { .stat-grid { grid-template-columns:repeat(2,1fr); } .two-col { grid-template-columns:1fr; } }
@media (max-width:640px)  { .stat-grid { grid-template-columns:1fr; } }
</style>
@endpush

@section('content')

<div class="page-header">
  <div class="breadcrumb"><span>Dashboard</span></div>
  <div class="page-title">Selamat Datang, {{ Auth::user()->name ?? 'Admin' }} 👋</div>
  <div class="page-sub">
    Ringkasan status jaringan switch —
    {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, DD MMMM YYYY') }}
    &nbsp;·&nbsp; <span id="live-clock"></span> WIB
  </div>
</div>

@if($alertSwitches->count() > 0)
<div class="alert-banner" id="alertBanner">
  <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/><line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/><line x1="12" y1="17" x2="12.01" y2="17" stroke-width="2"/></svg>
  <span>
    <strong>{{ $alertSwitches->count() }} Switch bermasalah</strong> —
    {{ $alertSwitches->map(fn($s) => $s->name . ' (' . $s->ip_address . ')')->implode(', ') }}
  </span>
  <button class="alert-dismiss" onclick="document.getElementById('alertBanner').style.display='none'">×</button>
</div>
@endif

{{-- Stat Cards --}}
<div class="stat-grid">
  <div class="stat-card s-total">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/><rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/><circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/></svg></div>
    <div>
      <div class="stat-label">Total Switch</div>
      <div class="stat-value">{{ $totalSwitch }}</div>
      <div class="stat-sub">di {{ $locations->count() }} lokasi</div>
    </div>
  </div>
  <div class="stat-card s-up">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg></div>
    <div>
      <div class="stat-label">Switch UP</div>
      <div class="stat-value" style="color:var(--green-600)">{{ $switchUp }}</div>
      <div class="stat-sub">{{ $totalSwitch > 0 ? round($switchUp/$totalSwitch*100,1) : 0 }}% dari total</div>
    </div>
  </div>
  <div class="stat-card s-down">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg></div>
    <div>
      <div class="stat-label">Switch DOWN</div>
      <div class="stat-value" style="color:var(--red-600)">{{ $switchDown }}</div>
      <div class="stat-sub">{{ $switchDown > 0 ? 'Perlu perhatian segera' : 'Semua aman' }}</div>
    </div>
  </div>
  <div class="stat-card s-anomaly">
    <div class="stat-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/><line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/></svg></div>
    <div>
      <div class="stat-label">Anomaly</div>
      <div class="stat-value" style="color:var(--yellow-500)">{{ $switchAnomal }}</div>
      <div class="stat-sub">{{ $switchAnomal > 0 ? 'Periksa segera' : 'Tidak ada anomali' }}</div>
    </div>
  </div>
</div>

{{-- Two Column --}}
<div class="two-col">

  {{-- Kiri: Status per Lokasi --}}
  <div class="card">
    <div class="card-header">
      <div class="card-header-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12" stroke-width="2"/></svg></div>
      <div>
        <div class="card-title">Status Switch per Lokasi</div>
        <div class="card-sub">Diperbarui: {{ \Carbon\Carbon::now()->format('H:i:s') }} — klik switch untuk detail</div>
      </div>
      <div class="card-header-right">
        <div class="live-indicator"><span class="live-dot"></span>LIVE</div>
      </div>
    </div>
    <div class="loc-list">
      @forelse($locations as $loc)
      <div class="loc-row">
        <div class="loc-name">
          <div class="loc-building">{{ $loc->building }}</div>
          <div class="loc-floor">{{ $loc->floor ?? '—' }} — {{ $loc->room }}</div>
        </div>
        <div class="loc-switches">
          @if($loc->switches->isEmpty())
            <span class="no-sw">Tidak ada switch</span>
          @else
            @foreach($loc->switches as $sw)
              @php
                $st = strtolower($sw->display_status ?? 'unknown');
                $chipClass = match($st) {
                  'up'                 => 'up',
                  'down'               => 'down',
                  'anomaly','abnormal' => 'anomaly',
                  default              => 'unknown'
                };
              @endphp
              <span class="sw-chip {{ $chipClass }}">
                <span class="sw-chip-dot"></span>
                {{ $sw->name }}
                @if($chipClass === 'up' && !empty($sw->latest_latency))
                  <span style="font-family:'JetBrains Mono',monospace;font-size:10px">{{ $sw->latest_latency }}ms</span>
                @endif
              </span>
            @endforeach
          @endif
        </div>
      </div>
      @empty
      <div class="loc-row"><span class="no-sw">Belum ada lokasi terdaftar.</span></div>
      @endforelse
    </div>
  </div>

  {{-- Kanan --}}
  <div class="right-stack">

    {{-- Statistik Hari Ini --}}
    <div class="card">
      <div class="card-header">
        <div class="card-header-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><polyline points="12 6 12 12 16 14" stroke-width="2"/></svg></div>
        <div>
          <div class="card-title">Statistik Hari Ini</div>
          <div class="card-sub">{{ \Carbon\Carbon::today()->format('d M Y') }}</div>
        </div>
      </div>
      <div class="mini-stats">
        <div class="mini-stat">
          <div class="mini-stat-label">Avg Latency</div>
          <div class="mini-stat-value">
            @if($avgLatency !== null)
              {{ round($avgLatency) }}<span style="font-size:13px;font-weight:500;color:var(--gray-500)">ms</span>
            @else
              <span style="font-size:14px;color:var(--gray-400)">—</span>
            @endif
          </div>
        </div>
        <div class="mini-stat">
          <div class="mini-stat-label">Uptime Rate</div>
          <div class="mini-stat-value {{ $uptimeRate >= 80 ? 'green' : 'red' }}">
            {{ $uptimeRate }}<span style="font-size:13px;font-weight:500;color:var(--gray-500)">%</span>
          </div>
        </div>
        <div class="mini-stat">
          <div class="mini-stat-label">Total Checks</div>
          <div class="mini-stat-value">{{ number_format($totalChecks) }}</div>
        </div>
        <div class="mini-stat">
          <div class="mini-stat-label">Fail Checks</div>
          <div class="mini-stat-value {{ $failChecks > 0 ? 'red' : '' }}">{{ number_format($failChecks) }}</div>
        </div>
      </div>
      <div class="uptime-section">
        <div class="uptime-label">Uptime Bar — 24 Jam Terakhir</div>
        <div class="uptime-bar-wrap">
          @foreach($uptimeBar as $seg)
            <div class="uptime-seg {{ $seg }}" title="{{ $loop->index }}:00"></div>
          @endforeach
        </div>
        <div class="uptime-legend">
          <div class="uptime-legend-item"><div class="uptime-legend-dot" style="background:var(--green-400)"></div>UP</div>
          <div class="uptime-legend-item"><div class="uptime-legend-dot" style="background:var(--red-400)"></div>DOWN</div>
          <div class="uptime-legend-item"><div class="uptime-legend-dot" style="background:var(--yellow-400)"></div>Sebagian DOWN</div>
          <div class="uptime-legend-item"><div class="uptime-legend-dot" style="background:var(--gray-200)"></div>Tidak ada data</div>
        </div>
      </div>
    </div>

    {{-- Event Terbaru --}}
    <div class="card">
      <div class="card-header">
        <div class="card-header-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2"/><polyline points="14 2 14 8 20 8" stroke-width="2"/></svg></div>
        <div>
          <div class="card-title">Event Terbaru</div>
          <div class="card-sub">10 log terakhir dari semua switch</div>
        </div>
        <div class="card-header-right"><a class="btn-sm-link" href="{{ route('admin.log.index') }}">Lihat semua →</a></div>
      </div>
      <div class="event-list">
        @forelse($recentEvents as $log)
        @php $dotClass = strtolower($log->status ?? 'unknown'); @endphp
        <div class="event-item">
          <div class="event-dot-wrap"><div class="event-dot {{ $dotClass }}"></div></div>
          <div class="event-body">
            <div class="event-msg">
              <strong>{{ optional($log->switch)->name ?? '—' }}</strong>
              — status <strong>{{ strtoupper($log->status) }}</strong>
              @if($log->latency)
                <span class="td-mono" style="font-size:11px;color:var(--gray-500)">({{ $log->latency }}ms)</span>
              @endif
            </div>
            <div class="event-time">
              {{ \Carbon\Carbon::parse($log->checked_at)->diffForHumans() }}
              — {{ optional(optional($log->switch)->location)->building ?? '—' }}
            </div>
          </div>
        </div>
        @empty
        <div class="event-item">
          <div class="event-body"><div class="event-msg" style="color:var(--gray-400);font-style:italic">Belum ada log hari ini.</div></div>
        </div>
        @endforelse
      </div>
    </div>

  </div>
</div>

{{-- Tabel Semua Switch --}}
<div class="card">
  <div class="card-header">
    <div class="card-header-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/><rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/><circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/></svg></div>
    <div>
      <div class="card-title">Semua Switch</div>
      <div class="card-sub">Status real-time seluruh perangkat terdaftar</div>
    </div>
    <div class="card-header-right" style="display:flex;gap:8px;align-items:center;">
      <a href="{{ route('admin.switch.export.csv') }}"
         style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;
                color:var(--green-600);background:var(--green-50);border:1px solid #bbf7d0;
                padding:5px 12px;border-radius:7px;text-decoration:none;">
        ↓ CSV
      </a>
      <a href="{{ route('admin.switch.export.sql') }}"
         style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;
                color:var(--gray-600);background:var(--gray-100);border:1px solid var(--gray-200);
                padding:5px 12px;border-radius:7px;text-decoration:none;">
        ↓ SQL
      </a>
      <a class="btn-sm-link" href="{{ route('admin.switch.create') }}">Kelola Switch →</a>
    </div>
  </div>
  <div class="table-wrap">
    <table class="dash-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Nama Switch</th>
          <th>IP Address</th>
          <th>Lokasi</th>
          <th>Status</th>
          <th>Latency</th>
          <th>Last Check</th>
        </tr>
      </thead>
      <tbody>
        @forelse($switches as $index => $sw)
        @php $status = strtolower($sw->display_status ?? 'unknown'); @endphp
        <tr>
          <td>{{ $index + 1 }}</td>
          <td><strong>{{ $sw->name }}</strong></td>
          <td><span class="td-ip">{{ $sw->ip_address }}</span></td>
          <td>
            {{ optional($sw->location)->building ?? '—' }}
            @if(optional($sw->location)->floor) — {{ $sw->location->floor }}@endif
            — {{ optional($sw->location)->room ?? '—' }}
          </td>
          <td>
            @if($status === 'up')
              <span class="badge badge-up"><span class="badge-dot"></span>UP</span>
            @elseif($status === 'down')
              <span class="badge badge-down"><span class="badge-dot"></span>DOWN</span>
            @elseif(in_array($status, ['anomaly','abnormal']))
              <span class="badge badge-anomaly"><span class="badge-dot"></span>ANOMALY</span>
            @else
              <span class="badge badge-unknown"><span class="badge-dot"></span>UNKNOWN</span>
            @endif
          </td>
          <td>
            @php $lat = optional($sw->logs()->where('status','up')->latest('checked_at')->first())->latency; @endphp
            @if($lat) <span class="td-mono">{{ $lat }}ms</span>
            @else <span style="color:var(--gray-400)">—</span>
            @endif
          </td>
          <td style="font-size:12px;color:var(--gray-500)">
            {{ $sw->last_check ? \Carbon\Carbon::parse($sw->last_check)->format('Y-m-d H:i') : '—' }}
          </td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--gray-400);font-style:italic">Belum ada switch terdaftar.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@endsection

@section('scripts')
<script>
// Live clock
function updateClock() {
    var el = document.getElementById('live-clock');
    if (el) el.textContent = new Date().toLocaleTimeString('id-ID', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
}
updateClock();
setInterval(updateClock, 1000);
setTimeout(function () { location.reload(); }, 30000);
</script>
@endsection
