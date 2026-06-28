{{--
    NetWatch — Admin Layout
    File: resources/views/layouts/admin.blade.php
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NetWatch — @yield('title', 'Admin')</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
<style>
/* ===================== TOPBAR ===================== */
.topbar {
    background: #fff;
    border-bottom: 1px solid var(--gray-200, #e5e7eb);
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 0 24px;
    position: sticky;
    top: 0;
    z-index: 10;
    height: var(--topbar-h, 60px);
}
.topbar-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--gray-900, #111827);
    white-space: nowrap;
}
.topbar-search {
    flex: 1;
    max-width: 320px;
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--gray-50, #f9fafb);
    border: 1px solid var(--gray-200, #e5e7eb);
    border-radius: 8px;
    padding: 0 12px;
    height: 36px;
}
.topbar-search svg {
    width: 15px;
    height: 15px;
    color: var(--gray-400, #9ca3af);
    flex-shrink: 0;
}
.topbar-search input {
    border: none;
    background: transparent;
    font-size: 13px;
    color: var(--gray-700, #374151);
    outline: none;
    width: 100%;
    font-family: inherit;
}
.topbar-search input::placeholder { color: var(--gray-400, #9ca3af); }

.topbar-right {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Live & Refresh badges */
.live-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11.5px;
    font-weight: 700;
    color: var(--green-600, #16a34a);
    background: var(--green-50, #f0fdf4);
    padding: 3px 10px;
    border-radius: 20px;
}
.live-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--green-500, #22c55e);
    animation: pulse 1.5s infinite;
}
.refresh-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11.5px;
    color: var(--gray-500, #6b7280);
    background: var(--gray-50, #f9fafb);
    border: 1px solid var(--gray-200, #e5e7eb);
    padding: 3px 10px;
    border-radius: 20px;
}
.refresh-badge svg {
    width: 13px;
    height: 13px;
}

@keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .4; } }

/* ===================== PROFILE DROPDOWN ===================== */
.topbar-profile {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    padding: 4px 10px;
    border-radius: 8px;
    border: 1px solid var(--gray-200, #e5e7eb);
    position: relative;
    user-select: none;
}
.topbar-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--red-600, #dc2626);
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}
.topbar-uname {
    font-size: 13px;
    font-weight: 600;
    color: var(--gray-700, #374151);
}
.topbar-chevron {
    width: 14px;
    height: 14px;
    color: var(--gray-400, #9ca3af);
    transition: transform .2s ease;
}
.topbar-profile.open .topbar-chevron {
    transform: rotate(180deg);
}

.profile-dropdown {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    min-width: 210px;
    background: #fff;
    border: 1px solid var(--gray-200, #e5e7eb);
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(0,0,0,.12), 0 2px 8px rgba(0,0,0,.06);
    overflow: hidden;
    z-index: 9999;
    opacity: 0;
    transform: translateY(-6px) scale(.97);
    pointer-events: none;
    transition: opacity .18s ease, transform .18s ease;
}
.profile-dropdown.open {
    opacity: 1;
    transform: translateY(0) scale(1);
    pointer-events: all;
}

.pd-user-info {
    padding: 14px 16px 12px;
    border-bottom: 1px solid var(--gray-100, #f3f4f6);
    display: flex;
    align-items: center;
    gap: 10px;
}
.pd-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--red-600, #dc2626);
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.pd-name {
    font-size: 13px;
    font-weight: 700;
    color: var(--gray-900, #111827);
    line-height: 1.2;
}
.pd-role {
    font-size: 11px;
    color: var(--gray-400, #9ca3af);
    font-weight: 500;
    margin-top: 2px;
}

.pd-menu { padding: 6px; }
.pd-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: var(--gray-700, #374151);
    cursor: pointer;
    text-decoration: none;
    transition: background .15s, color .15s;
    font-family: inherit;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
}
.pd-item svg {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
    color: var(--gray-400, #9ca3af);
    transition: color .15s;
}
.pd-item:hover {
    background: var(--gray-100, #f3f4f6);
    color: var(--gray-900, #111827);
}
.pd-item:hover svg { color: var(--gray-600, #4b5563); }

.pd-divider {
    height: 1px;
    background: var(--gray-100, #f3f4f6);
    margin: 4px 6px;
}

.pd-item.logout { color: var(--red-600, #dc2626); }
.pd-item.logout svg { color: var(--red-400, #f87171); }
.pd-item.logout:hover { background: var(--red-50, #fef2f2); color: var(--red-700, #b91c1c); }
.pd-item.logout:hover svg { color: var(--red-600, #dc2626); }
</style>
@stack('styles')
</head>
<body>

<div class="admin-layout">

  {{-- ====================================================== SIDEBAR ====================================================== --}}
  <aside class="sidebar">

    {{-- Brand --}}
    <div class="sidebar-brand">
      <div class="brand-icon">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/>
          <rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/>
          <circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/>
          <circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/>
        </svg>
      </div>
    </div>

    <nav class="sidebar-nav">
      <a class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1" stroke-width="2"/><rect x="14" y="3" width="7" height="7" rx="1" stroke-width="2"/><rect x="3" y="14" width="7" height="7" rx="1" stroke-width="2"/><rect x="14" y="14" width="7" height="7" rx="1" stroke-width="2"/></svg>
        <span class="nav-icon-label">Dashboard</span>
      </a>
      <a class="nav-item {{ request()->routeIs('admin.location.*') ? 'active' : '' }}" href="{{ route('admin.location.index') }}">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" stroke-width="2"/><circle cx="12" cy="9" r="2.5" stroke-width="2"/></svg>
        <span class="nav-icon-label">Lokasi</span>
      </a>
      <a class="nav-item {{ request()->routeIs('admin.switch.*') ? 'active' : '' }}" href="{{ route('admin.switch.create') }}">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="4" rx="1" stroke-width="2"/><rect x="2" y="14" width="20" height="4" rx="1" stroke-width="2"/><circle cx="6" cy="8" r="1" fill="currentColor" stroke="none"/><circle cx="6" cy="16" r="1" fill="currentColor" stroke="none"/></svg>
        <span class="nav-icon-label">Switch</span>
      </a>
      <a class="nav-item {{ request()->routeIs('admin.monitoring.*') ? 'active' : '' }}" href="{{ route('admin.monitoring.index') }}">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12" stroke-width="2"/></svg>
        <span class="nav-icon-label">Monitor</span>
      </a>
      <a class="nav-item {{ request()->routeIs('admin.log.*') ? 'active' : '' }}" href="{{ route('admin.log.index') }}">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2"/><polyline points="14 2 14 8 20 8" stroke-width="2"/></svg>
        <span class="nav-icon-label">Log</span>
      </a>
      <a class="nav-item {{ request()->routeIs('admin.user.*') ? 'active' : '' }}" href="{{ route('admin.user.create') }}">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke-width="2"/><circle cx="12" cy="7" r="4" stroke-width="2"/></svg>
        <span class="nav-icon-label">User</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="user-avatar" title="{{ auth()->user()->name ?? 'Admin' }}">
        {{ strtoupper(substr(auth()->user()->name ?? 'AK', 0, 2)) }}
      </div>
    </div>

  </aside>

  {{-- ====================================================== TOPBAR ====================================================== --}}
  <header class="topbar">
    <div class="topbar-title">@yield('title', 'Dashboard')</div>

    <div class="topbar-search">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8" stroke-width="2"/><line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"/></svg>
      <input type="text" placeholder="Cari switch, IP, lokasi...">
    </div>

    <div class="topbar-right">
      {{-- Profile Dropdown --}}
      <div class="topbar-profile" id="topbar-profile" onclick="toggleDropdown(event)">
        <div class="topbar-avatar">{{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 2)) }}</div>
        <span class="topbar-uname">{{ Auth::user()->name ?? 'Admin' }}</span>
        <svg class="topbar-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9" stroke-width="2"/></svg>

        <div class="profile-dropdown" id="profile-dropdown">
          <div class="pd-user-info">
            <div class="pd-avatar">{{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 2)) }}</div>
            <div>
              <div class="pd-name">{{ Auth::user()->name ?? 'Admin' }}</div>
              <div class="pd-role">{{ Auth::user()->role ?? 'Administrator' }}</div>
            </div>
          </div>
          <div class="pd-menu">
            <a href="{{ route('admin.password.change') }}" class="pd-item">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke-width="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4" stroke-width="2"/></svg>
              Ganti Password
            </a>
            <div class="pd-divider"></div>
            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
              @csrf
              <button type="submit" class="pd-item logout">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" stroke-width="2"/><polyline points="16 17 21 12 16 7" stroke-width="2"/><line x1="21" y1="12" x2="9" y2="12" stroke-width="2"/></svg>
                Logout
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </header>

  {{-- ====================================================== MAIN CONTENT ====================================================== --}}
  <main class="main-wrap">
    @yield('content')
  </main>

  {{-- ====================================================== FOOTER ====================================================== --}}
  <footer class="footer">
    <div class="footer-left"><strong>NetWatch</strong> — Sistem Monitoring Switch Jaringan</div>
    <div class="footer-right">v1.0.0 &nbsp;·&nbsp; © 2026 Divisi IT</div>
  </footer>

</div>{{-- .admin-layout --}}

@yield('modals')

<div class="toast-container" id="toast-container"></div>

<script src="{{ asset('assets/js/admin.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.3/Sortable.min.js"></script>

<script>
// ===== Profile Dropdown =====
function toggleDropdown(e) {
  e.stopPropagation();
  const profile  = document.getElementById('topbar-profile');
  const dropdown = document.getElementById('profile-dropdown');
  const isOpen   = dropdown.classList.contains('open');
  closeDropdown();
  if (!isOpen) {
    dropdown.classList.add('open');
    profile.classList.add('open');
  }
}
function closeDropdown() {
  document.getElementById('profile-dropdown')?.classList.remove('open');
  document.getElementById('topbar-profile')?.classList.remove('open');
}
document.addEventListener('click', function(e) {
  if (!document.getElementById('topbar-profile')?.contains(e.target)) closeDropdown();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeDropdown();
});
</script>

@yield('scripts')

</body>
</html>
