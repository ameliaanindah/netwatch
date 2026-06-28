<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NetWatch — Network Status</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=JetBrains+Mono:wght@400;500;600&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/viewer.css') }}">
{{-- HAPUS <style> inline lama yang override .header-logout-btn --}}
</head>
<body>

<!-- ===== HEADER ===== -->
<header class="site-header">
  <div class="header-inner">
    <div class="logo-mark">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/>
        <rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/>
        <circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/>
        <circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/>
      </svg>
    </div>
    <div>
      <div class="logo-text">Net<span>Watch</span></div>
      <div class="header-subtitle">Network Status Monitor</div>
    </div>
    <div class="header-divider"></div>
    <div class="header-search">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8" stroke-width="2"/><line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"/></svg>
      <input type="text" placeholder="Cari lokasi atau switch..." id="viewer-search" oninput="applyFilters()">
    </div>
<div class="header-right">
  <span class="live-pill"><span class="live-pulse"></span>LIVE</span>
  <div class="clock-display" id="viewer-clock">00:00:00</div>
  <span class="header-date" id="viewer-date">—</span>

  <div class="header-user-sep"></div>

  {{-- ✅ User dropdown (mirip admin) --}}
  <div class="user-dropdown-wrap" id="userDropdownWrap">
    <button class="user-dropdown-btn" id="userDropdownBtn" type="button">
      <div class="header-user-avatar">
        {{ strtoupper(substr(Auth::user()->name ?? 'V', 0, 2)) }}
      </div>
      <span class="header-user-name">{{ Auth::user()->name ?? 'Viewer' }}</span>
      <svg class="ud-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
        <polyline points="6 9 12 15 18 9" stroke-width="2.5"/>
      </svg>
    </button>

    <div class="user-dropdown-menu" id="userDropdownMenu">
      {{-- Header info --}}
      <div class="udm-header">
        <div class="udm-avatar">
          {{ strtoupper(substr(Auth::user()->name ?? 'V', 0, 2)) }}
        </div>
        <div>
          <div class="udm-name">{{ Auth::user()->name ?? 'Viewer' }}</div>
          <div class="udm-role">{{ Auth::user()->role ?? 'viewer' }}</div>
        </div>
      </div>

      {{-- Menu items --}}
<button type="button" class="udm-item" onclick="openVpwModal();document.getElementById('userDropdownMenu').classList.remove('show');document.getElementById('userDropdownBtn').classList.remove('open');">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <rect x="3" y="11" width="18" height="11" rx="2" stroke-width="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4" stroke-width="2"/>
    </svg>
    Ganti Password
</button>

      <div class="udm-divider"></div>

      <form method="POST" action="{{ route('logout') }}" style="margin:0;padding:0;">
        @csrf
        <button type="submit" class="udm-item udm-logout">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" stroke-width="2"/>
            <polyline points="16 17 21 12 16 7" stroke-width="2"/>
            <line x1="21" y1="12" x2="9" y2="12" stroke-width="2"/>
          </svg>
          Logout
        </button>
      </form>
    </div>
  </div>
</div>
</header>

<!-- ===== HERO ===== -->
<section class="hero-section">
  <div class="hero-inner">
    <div class="hero-top">
      <div>
        <div class="hero-eyebrow">Status Jaringan Real-time</div>
        <div class="hero-title">Network <em>Overview</em><br>Infrastruktur Switch</div>
        <div class="hero-sub" id="hero-sub-text">Memuat data jaringan...</div>
      </div>
      <div class="health-ring-wrap">
        <div class="health-ring">
          <svg width="72" height="72" viewBox="0 0 72 72">
            <circle class="health-ring-track" cx="36" cy="36" r="28"/>
            <circle class="health-ring-fill" id="health-ring-fill" cx="36" cy="36" r="28" stroke-dasharray="175.93" stroke-dashoffset="175.93"/>
          </svg>
          <div class="health-ring-label" id="health-ring-pct">—</div>
        </div>
        <div>
          <div class="health-info-title">Overall Health</div>
          <div class="health-info-sub" id="health-info-sub">Menghitung...</div>
          <div class="health-status-tag good" id="health-status-tag"><span>● Baik</span></div>
        </div>
      </div>
    </div>
    <div class="stat-strip">
      <div class="stat-card sc-total">
        <div class="stat-icon-wrap"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/><rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/><circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/></svg></div>
        <div><div class="stat-label">Total Switch</div><div class="stat-value" id="stat-total">—</div><div class="stat-pct" id="stat-loc-count">di — lokasi</div></div>
      </div>
      <div class="stat-card sc-up">
        <div class="stat-icon-wrap"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg></div>
        <div><div class="stat-label">Switch UP</div><div class="stat-value" id="stat-up">—</div><div class="stat-pct" id="stat-up-pct">—% dari total</div></div>
      </div>
      <div class="stat-card sc-down">
        <div class="stat-icon-wrap"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg></div>
        <div><div class="stat-label">Switch DOWN</div><div class="stat-value" id="stat-down">—</div><div class="stat-pct" id="stat-down-sub">—</div></div>
      </div>
      <div class="stat-card sc-anomaly">
        <div class="stat-icon-wrap"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/><line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/></svg></div>
        <div><div class="stat-label">Anomaly</div><div class="stat-value" id="stat-anomaly">—</div><div class="stat-pct" id="stat-anomaly-sub">—</div></div>
      </div>
    </div>
  </div>
</section>

<!-- ===== PAGE BODY ===== -->
<div class="page-body">

  <!-- Alert banner -->
  <div class="alert-top" id="alert-banner" style="display:none;">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/><line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/></svg>
    <div class="alert-top-text" id="alert-text">—</div>
    <button class="alert-close" onclick="this.parentElement.style.display='none'">×</button>
  </div>

  <!-- Section header -->
  <div class="col-header">
    <div class="col-title">Status per Lokasi</div>
    <div class="col-count" id="visible-count">— lokasi</div>
    <div class="filter-row">
      <span class="fchip f-all active" data-f="all"     onclick="setFilter(this)">Semua</span>
      <span class="fchip f-up"         data-f="up"      onclick="setFilter(this)"><span class="fchip-dot"></span>UP</span>
      <span class="fchip f-down"       data-f="down"    onclick="setFilter(this)"><span class="fchip-dot"></span>DOWN</span>
      <span class="fchip f-anomaly"    data-f="anomaly" onclick="setFilter(this)"><span class="fchip-dot"></span>Anomaly</span>
    </div>
  </div>

  <!-- 2-column layout -->
  <div class="two-col" id="two-col">

    <!-- LEFT — location cards -->
    <div class="loc-list" id="loc-list">
      <!-- rendered by JS -->
    </div>

    <!-- SPLITTER -->
    <div class="col-splitter" id="col-splitter">
      <div class="splitter-inner">
        <div class="splitter-arrow left">‹</div>
        <div class="splitter-grip">
          <div></div><div></div><div></div>
          <div></div><div></div><div></div>
        </div>
        <div class="splitter-arrow right">›</div>
      </div>
    </div>

    <!-- RIGHT — detail panel -->
    <div class="detail-panel" id="detail-panel">
      <!-- Empty state -->
      <div class="detail-empty" id="dp-empty">
        <div class="detail-empty-icon">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12" stroke-width="2"/></svg>
        </div>
        <div class="detail-empty-title">Pilih Switch untuk Detail</div>
        <div class="detail-empty-sub">Klik salah satu switch pada kartu lokasi di sebelah kiri untuk melihat grafik latency, statistik, dan riwayat incident.</div>
      </div>

      <!-- Loading state -->
      <div class="dp-loading" id="dp-loading" style="display:none;">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10" stroke-width="2"/><path d="M3.51 15a9 9 0 1 0 .49-3.96" stroke-width="2"/></svg>
        <p>Memuat data switch...</p>
      </div>

      <!-- Content -->
      <div id="dp-content" style="display:none;">
        <!-- Header -->
        <div class="dp-head">
          <div class="dp-head-left">
            <div class="dp-status-icon unknown" id="dp-icon">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/><rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/><circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/></svg>
            </div>
            <div>
              <div class="dp-sw-name" id="dp-name">—</div>
              <div class="dp-sw-ip"   id="dp-ip">—</div>
            </div>
          </div>
          <button class="dp-close-btn" onclick="closeDetail()" title="Tutup">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/><line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/></svg>
          </button>
        </div>

        <!-- Body -->
        <div class="dp-body">

          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
            <span class="badge" id="dp-badge">—</span>
            <span style="font-size:12px;color:var(--gray-500);" id="dp-loc">—</span>
          </div>
          <div class="dp-anomaly-banner" id="dp-anomaly-banner" style="display:none;">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/><line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/></svg>
            <span id="dp-anomaly-text">—</span>
          </div>

          <!-- Info grid -->
          <div class="dp-section">
            <div class="dp-label">Informasi Switch</div>
            <div class="dp-info-grid">
              <div class="dp-info-item"><div class="dp-info-key">Kode</div><div class="dp-info-val" id="dp-code">—</div></div>
              <div class="dp-info-item"><div class="dp-info-key">IP Address</div><div class="dp-info-val" id="dp-ip2">—</div></div>
              <div class="dp-info-item"><div class="dp-info-key">Ping Terakhir</div><div class="dp-info-val" id="dp-ping">—</div></div>
              <div class="dp-info-item"><div class="dp-info-key">Last Check</div><div class="dp-info-val" id="dp-lc">—</div></div>
              <div class="dp-info-item span2">
                <div class="dp-info-key">Uptime Hari Ini</div>
                <div class="dp-uptime-row" style="margin-top:7px;">
                  <div class="dp-uptime-bg"><div class="dp-uptime-fill" id="dp-uptime-bar" style="width:0%"></div></div>
                  <span class="dp-uptime-pct" id="dp-uptime-pct">—</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Latency stats -->
          <div class="dp-section">
            <div class="dp-label">Statistik Latency — Hari Ini</div>
            <div class="dp-lat-row">
              <div class="dp-lat-stat"><div class="dp-lat-val" id="dp-avg">—</div><div class="dp-lat-lbl">Avg (ms)</div></div>
              <div class="dp-lat-stat s-ok"><div class="dp-lat-val" id="dp-min">—</div><div class="dp-lat-lbl">Min (ms)</div></div>
              <div class="dp-lat-stat s-warn"><div class="dp-lat-val" id="dp-max">—</div><div class="dp-lat-lbl">Max (ms)</div></div>
              <div class="dp-lat-stat s-bad"><div class="dp-lat-val" id="dp-loss">—</div><div class="dp-lat-lbl">Pkt Loss</div></div>
            </div>
          </div>

          <!-- Threshold box -->
          <div class="dp-thr-box ok" id="dp-thr-box">
            <div class="dp-thr-title">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke-width="2"/><line x1="12" y1="9" x2="12" y2="13" stroke-width="2"/></svg>
              Threshold &amp; Status Anomaly
            </div>
            <div class="dp-thr-row"><span>Threshold latency</span><span class="dp-thr-val" id="dp-thr">— ms</span></div>
            <div class="dp-thr-row"><span>Avg latency</span><span class="dp-thr-tag ok" id="dp-thr-avg">—</span></div>
            <div class="dp-thr-row"><span>Timeout hari ini</span><span class="dp-thr-val" id="dp-timeout">—</span></div>
            <div class="dp-thr-row" id="dp-reason-row" style="display:none;"><span>Penyebab</span><span id="dp-reason" style="font-size:11.5px;font-weight:600;color:#92400e;text-align:right;max-width:60%;line-height:1.4;">—</span></div>
          </div>

          <!-- Chart -->
          <div class="dp-section">
            <div class="dp-label">Grafik Latency — Hari Ini</div>
            <div class="dp-chart-box">
              <div class="dp-chart-canvas"><canvas id="dp-chart"></canvas></div>
            </div>
          </div>

          <!-- 24h uptime bar -->
          <div class="dp-section">
            <div class="dp-label">Uptime 24 Jam</div>
            <div class="dp-24h-bar" id="dp-24h-bar"></div>
            <div class="dp-24h-legend">
              <div class="dp-24h-legend-item"><div class="dp-24h-legend-dot" style="background:var(--green-400)"></div>UP</div>
              <div class="dp-24h-legend-item"><div class="dp-24h-legend-dot" style="background:var(--red-400)"></div>DOWN</div>
              <div class="dp-24h-legend-item"><div class="dp-24h-legend-dot" style="background:var(--yellow-400)"></div>Anomaly</div>
              <div class="dp-24h-legend-item"><div class="dp-24h-legend-dot" style="background:var(--gray-200)"></div>Tidak ada data</div>
            </div>
          </div>

          <!-- Incidents -->
          <div class="dp-section">
            <div class="dp-label">Riwayat Incident — Hari Ini</div>
            <div class="dp-inc-wrap">
              <table class="dp-inc-table">
                <thead><tr><th style="width:28px">#</th><th>Mulai DOWN</th><th>Kembali UP</th><th>Durasi</th><th>Status</th></tr></thead>
                <tbody id="dp-incidents"></tbody>
              </table>
            </div>
          </div>

        </div><!-- /dp-body -->
      </div><!-- /dp-content -->
    </div><!-- /detail-panel -->

  </div><!-- /two-col -->
</div><!-- /page-body -->

{{-- ===== MODAL GANTI PASSWORD (VIEWER) ===== --}}
{{-- Taruh sebelum </body> di viewer.blade.php --}}

<div class="vpw-overlay" id="vpwOverlay" onclick="closeVpwModal(event)">
  <div class="vpw-modal" id="vpwModal">

    <div class="vpw-head">
      <div class="vpw-head-icon">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <rect x="3" y="11" width="18" height="11" rx="2" stroke-width="2"/>
          <path d="M7 11V7a5 5 0 0 1 10 0v4" stroke-width="2"/>
        </svg>
      </div>
      <div>
        <div class="vpw-title">Ganti Password</div>
        <div class="vpw-sub">Gunakan password yang kuat dan unik</div>
      </div>
      <button class="vpw-close" onclick="closeVpwModal()" title="Tutup">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/>
          <line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/>
        </svg>
      </button>
    </div>

    {{-- Alert success / error --}}
    <div class="vpw-alert vpw-alert-error" id="vpwAlertError" style="display:none;">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/><line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/></svg>
      <span id="vpwAlertErrorText">—</span>
    </div>

    <form id="vpwForm" autocomplete="off">
      @csrf

      {{-- Password Saat Ini --}}
      <div class="vpw-field">
        <label class="vpw-label" for="vpw_current">Password Saat Ini <span>*</span></label>
        <div class="vpw-input-wrap">
          <input class="vpw-input" type="password" id="vpw_current" name="current_password"
            placeholder="Masukkan password saat ini" autocomplete="current-password" required>
          <button type="button" class="vpw-eye" onclick="vpwToggle('vpw_current', this)" tabindex="-1">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
              <circle cx="12" cy="12" r="3" stroke-width="2"/>
            </svg>
          </button>
        </div>
        <div class="vpw-field-error" id="err_current_password"></div>
      </div>

      <div class="vpw-divider"></div>

      {{-- Password Baru --}}
      <div class="vpw-field">
        <label class="vpw-label" for="vpw_new">Password Baru <span>*</span></label>
        <div class="vpw-input-wrap">
          <input class="vpw-input" type="password" id="vpw_new" name="new_password"
            placeholder="Buat password baru" autocomplete="new-password"
            required oninput="vpwStrength(this.value)">
          <button type="button" class="vpw-eye" onclick="vpwToggle('vpw_new', this)" tabindex="-1">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
              <circle cx="12" cy="12" r="3" stroke-width="2"/>
            </svg>
          </button>
        </div>
        <div class="vpw-strength" id="vpwStrength" style="display:none">
          <div class="vpw-strength-bars">
            <div class="vpw-bar" id="vpwb1"></div>
            <div class="vpw-bar" id="vpwb2"></div>
            <div class="vpw-bar" id="vpwb3"></div>
            <div class="vpw-bar" id="vpwb4"></div>
          </div>
          <span class="vpw-strength-label" id="vpwStrengthLabel"></span>
        </div>
        <div class="vpw-field-error" id="err_new_password"></div>
      </div>

      {{-- Konfirmasi Password Baru --}}
      <div class="vpw-field">
        <label class="vpw-label" for="vpw_confirm">Konfirmasi Password Baru <span>*</span></label>
        <div class="vpw-input-wrap">
          <input class="vpw-input" type="password" id="vpw_confirm" name="new_password_confirmation"
            placeholder="Ulangi password baru" autocomplete="new-password" required>
          <button type="button" class="vpw-eye" onclick="vpwToggle('vpw_confirm', this)" tabindex="-1">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/>
              <circle cx="12" cy="12" r="3" stroke-width="2"/>
            </svg>
          </button>
        </div>
        <div class="vpw-field-error" id="err_new_password_confirmation"></div>
      </div>

      <div class="vpw-btn-row">
        <button type="button" class="vpw-btn-cancel" onclick="closeVpwModal()">Batal</button>
        <button type="submit" class="vpw-btn-submit" id="vpwSubmitBtn">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <rect x="3" y="11" width="18" height="11" rx="2" stroke-width="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4" stroke-width="2"/>
          </svg>
          <span id="vpwSubmitText">Ubah Password</span>
        </button>
      </div>
    </form>

  </div>
</div>

<style>
/* ── Modal overlay ── */
.vpw-overlay {
  display: none;
  position: fixed; inset: 0; z-index: 1000;
  background: rgba(0,0,0,0.55);
  align-items: center; justify-content: center;
  padding: 16px;
  backdrop-filter: blur(2px);
}
.vpw-overlay.show { display: flex; }

/* ── Modal box ── */
.vpw-modal {
  background: #fff;
  border-radius: 14px;
  width: 100%; max-width: 460px;
  box-shadow: 0 20px 60px rgba(0,0,0,0.25);
  overflow: hidden;
  animation: vpwSlideIn .2s ease;
}
@keyframes vpwSlideIn {
  from { opacity: 0; transform: translateY(-12px) scale(0.97); }
  to   { opacity: 1; transform: translateY(0)     scale(1);    }
}

/* ── Header ── */
.vpw-head {
  display: flex; align-items: center; gap: 12px;
  padding: 18px 20px;
  border-bottom: 1px solid #f3f4f6;
}
.vpw-head-icon {
  width: 38px; height: 38px; border-radius: 9px;
  background: #fef2f2;
  display: flex; align-items: center; justify-content: center;
  color: #dc2626; flex-shrink: 0;
}
.vpw-head-icon svg { width: 18px; height: 18px; }
.vpw-title  { font-size: 14px; font-weight: 700; color: #111827; }
.vpw-sub    { font-size: 11.5px; color: #9ca3af; margin-top: 1px; }
.vpw-close  {
  margin-left: auto; width: 30px; height: 30px; border-radius: 7px;
  border: 1px solid #e5e7eb; background: #fff; cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  color: #9ca3af; flex-shrink: 0; transition: background .13s, color .13s;
}
.vpw-close:hover { background: #f9fafb; color: #374151; }
.vpw-close svg { width: 15px; height: 15px; }

/* ── Alerts ── */
.vpw-alert {
  display: flex; align-items: flex-start; gap: 10px;
  padding: 11px 20px; font-size: 12.5px; font-weight: 600;
}
.vpw-alert svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }
.vpw-alert-error { background: #fef2f2; color: #dc2626; border-bottom: 1px solid #fecaca; }

/* ── Form ── */
#vpwForm { padding: 20px; display: flex; flex-direction: column; gap: 16px; }

.vpw-field { display: flex; flex-direction: column; gap: 5px; }
.vpw-label { font-size: 12px; font-weight: 600; color: #374151; }
.vpw-label span { color: #ef4444; margin-left: 2px; }

.vpw-input-wrap { position: relative; }
.vpw-input {
  width: 100%; height: 40px;
  border: 1px solid #e5e7eb; border-radius: 8px;
  padding: 0 40px 0 12px;
  font-size: 13px; font-family: inherit;
  color: #1f2937; background: #f9fafb;
  outline: none;
  transition: border-color .15s, box-shadow .15s, background .15s;
  box-sizing: border-box;
}
.vpw-input:focus { border-color: #f87171; background: #fff; box-shadow: 0 0 0 3px rgba(239,68,68,.1); }
.vpw-input.is-invalid { border-color: #ef4444; background: #fef2f2; }

.vpw-eye {
  position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
  background: none; border: none; cursor: pointer; padding: 0;
  color: #9ca3af; display: flex; align-items: center;
  transition: color .13s;
}
.vpw-eye:hover { color: #4b5563; }
.vpw-eye svg { width: 16px; height: 16px; }

.vpw-field-error { font-size: 11px; font-weight: 600; color: #dc2626; min-height: 14px; }

/* ── Strength meter ── */
.vpw-strength { display: flex; flex-direction: column; gap: 5px; margin-top: 2px; }
.vpw-strength-bars { display: flex; gap: 4px; }
.vpw-bar { flex: 1; height: 3px; border-radius: 2px; background: #e5e7eb; transition: background .25s; }
.vpw-strength-label { font-size: 11px; font-weight: 600; color: #9ca3af; }

.vpw-divider { height: 1px; background: #f3f4f6; }

/* ── Buttons ── */
.vpw-btn-row {
  display: flex; align-items: center; justify-content: flex-end;
  gap: 10px; padding-top: 4px;
}
.vpw-btn-cancel {
  height: 38px; padding: 0 18px; border-radius: 8px;
  border: 1px solid #e5e7eb; background: #fff;
  font-size: 13px; font-weight: 600; color: #4b5563;
  cursor: pointer; font-family: inherit;
  transition: background .13s, color .13s;
}
.vpw-btn-cancel:hover { background: #f9fafb; color: #111827; }
.vpw-btn-submit {
  height: 38px; padding: 0 20px; border-radius: 8px;
  border: none; background: #dc2626; color: #fff;
  font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit;
  display: flex; align-items: center; gap: 7px;
  transition: background .13s, box-shadow .13s;
}
.vpw-btn-submit:hover { background: #b91c1c; box-shadow: 0 4px 12px rgba(220,38,38,.3); }
.vpw-btn-submit:disabled { background: #f87171; cursor: not-allowed; box-shadow: none; }
.vpw-btn-submit svg { width: 15px; height: 15px; }
</style>

<script>
// ── Open / Close modal ──
function openVpwModal() {
  document.getElementById('vpwOverlay').classList.add('show');
  document.body.style.overflow = 'hidden';
  // reset form
  document.getElementById('vpwForm').reset();
  document.getElementById('vpwAlertError').style.display = 'none';
  document.getElementById('vpwStrength').style.display = 'none';
  ['err_current_password','err_new_password','err_new_password_confirmation'].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.textContent = '';
  });
  ['vpw_current','vpw_new','vpw_confirm'].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('is-invalid');
  });
}

function closeVpwModal(e) {
  if (e && e.target !== document.getElementById('vpwOverlay')) return;
  document.getElementById('vpwOverlay').classList.remove('show');
  document.body.style.overflow = '';
}

// ── Toggle show/hide password ──
function vpwToggle(id, btn) {
  var input = document.getElementById(id);
  var show  = input.type === 'password';
  input.type = show ? 'text' : 'password';
  btn.querySelector('svg').innerHTML = show
    ? '<line x1="1" y1="1" x2="23" y2="23" stroke-width="2"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 11 7 11 7a13.16 13.16 0 0 1-1.67 2.68" stroke-width="2"/><path d="M6.61 6.61A13.53 13.53 0 0 0 1 12s4 8 11 8a9.74 9.74 0 0 0 5.39-1.61" stroke-width="2"/><circle cx="12" cy="12" r="3" stroke-width="2"/>'
    : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke-width="2"/><circle cx="12" cy="12" r="3" stroke-width="2"/>';
}

// ── Strength meter ──
function vpwStrength(val) {
  var wrap  = document.getElementById('vpwStrength');
  var label = document.getElementById('vpwStrengthLabel');
  var bars  = ['vpwb1','vpwb2','vpwb3','vpwb4'].map(function(id){ return document.getElementById(id); });
  if (!val) { wrap.style.display = 'none'; return; }
  wrap.style.display = 'flex';
  var score = 0;
  if (val.length >= 8)  score++;
  if (val.length >= 12) score++;
  if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
  if (/[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val)) score++;
  var colors    = ['#ef4444','#f97316','#eab308','#22c55e'];
  var labels    = ['Sangat Lemah','Lemah','Sedang','Kuat'];
  var txtColors = ['#dc2626','#ea580c','#ca8a04','#16a34a'];
  bars.forEach(function(b, i){ b.style.background = i < score ? colors[score-1] : '#e5e7eb'; });
  label.textContent = labels[score-1] || '';
  label.style.color = txtColors[score-1] || '#9ca3af';
}

// ── Submit via AJAX ──
document.getElementById('vpwForm').addEventListener('submit', function(e) {
  e.preventDefault();

  var btn      = document.getElementById('vpwSubmitBtn');
  var btnText  = document.getElementById('vpwSubmitText');
  var alertErr = document.getElementById('vpwAlertError');
  var alertErrText = document.getElementById('vpwAlertErrorText');

  // clear errors
  alertErr.style.display = 'none';
  ['err_current_password','err_new_password','err_new_password_confirmation'].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.textContent = '';
  });
  ['vpw_current','vpw_new','vpw_confirm'].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('is-invalid');
  });

  // loading state
  btn.disabled = true;
  btnText.textContent = 'Menyimpan...';

  var formData = new FormData(this);

  fetch('{{ route("viewer.password.update") }}', {
    method : 'POST',
    headers: {
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        : '{{ csrf_token() }}',
      'Accept': 'application/json',
    },
    body: formData,
  })
  .then(function(res) { return res.json(); })
  .then(function(data) {
    if (data.success) {
      // redirect ke login dengan pesan sukses
      window.location.href = data.redirect;
    } else {
      // tampilkan error per field
      if (data.errors) {
        Object.keys(data.errors).forEach(function(field) {
          var errEl  = document.getElementById('err_' + field);
          var inputMap = {
            'current_password'          : 'vpw_current',
            'new_password'              : 'vpw_new',
            'new_password_confirmation' : 'vpw_confirm',
          };
          var inputEl = document.getElementById(inputMap[field]);
          if (errEl)   errEl.textContent = data.errors[field][0];
          if (inputEl) inputEl.classList.add('is-invalid');
        });
      } else {
        alertErrText.textContent = data.message || 'Terjadi kesalahan.';
        alertErr.style.display = 'flex';
      }
    }
  })
  .catch(function() {
    alertErrText.textContent = 'Gagal terhubung ke server. Coba lagi.';
    alertErr.style.display = 'flex';
  })
  .finally(function() {
    btn.disabled = false;
    btnText.textContent = 'Ubah Password';
  });
});

// Tutup modal dengan Escape
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    document.getElementById('vpwOverlay').classList.remove('show');
    document.body.style.overflow = '';
  }
});
</script>

<footer class="site-footer">
  <div><strong>NetWatch</strong> — Sistem Monitoring Switch Jaringan · <span id="footer-time">—</span></div>
  <div>v1.0.0 &nbsp;·&nbsp; © 2026 Divisi IT &nbsp;·&nbsp; Auto-refresh 30 dtk</div>
</footer>

<!-- Toast -->
<div class="order-toast" id="order-toast">
  <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2"/></svg>
  <span>Urutan tersimpan</span>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.3/Sortable.min.js"></script>
<script>
  window.NetWatchViewer = {
    csrfToken : "{{ csrf_token() }}",
    routes    : {
      locationsJson: "{{ route('viewer.monitoring.json') }}",
      switchDetail : "{{ route('viewer.switch.detail', ':id') }}"
    }
  };
  var INITIAL_DATA = {!! json_encode($locationsJson) !!};

  // ── User Dropdown ──
(function () {
  const btn  = document.getElementById('userDropdownBtn');
  const menu = document.getElementById('userDropdownMenu');
  if (!btn || !menu) return;

  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    const isOpen = menu.classList.contains('show');
    btn.classList.toggle('open', !isOpen);
    menu.classList.toggle('show', !isOpen);
  });

  document.addEventListener('click', function () {
    btn.classList.remove('open');
    menu.classList.remove('show');
  });
})();
</script>

<script src="{{ asset('assets/js/viewer.js') }}"></script>

</body>
</html>
