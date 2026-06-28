<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Switch Monitoring</title>

    <link rel="stylesheet" href="{{ asset('css/switch.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
</head>
<body>

<!-- ================= SIDEBAR ================= -->
<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-network-wired"></i>
        <span>NET MONITOR</span>
    </div>
    <ul class="sidebar-menu">
        <li><a href="#"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <li><a href="#"><i class="fas fa-map-marker-alt"></i> Location</a></li>
        <li class="active"><a href="#"><i class="fas fa-toggle-on"></i> Switch</a></li>
    </ul>
</div>

<!-- ================= MAIN ================= -->
<div class="main-content">

<header>
    <div class="search-wrapper">
        <i class="fas fa-search"></i>
        <input type="search" placeholder="Cari switch...">
    </div>
    <div class="user-wrapper">
        <img src="https://ui-avatars.com/api/?name=Admin&background=800000&color=fff">
        <div>
            <h4>Admin</h4>
            <small>Settings | Logout</small>
        </div>
    </div>
</header>

<main>

<h2 class="dash-title">Monitoring Switch</h2>

<!-- ================= FORM ================= -->
<section class="card">
    <h3>Tambah Switch Baru</h3>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.switch.store') }}" class="form-grid">
        @csrf

        <div class="form-group">
            <label>Nama Switch</label>
            <input type="text" name="name" required>
        </div>

        <div class="form-group">
            <label>IP Address</label>
            <input type="text" name="ip_address" required>
        </div>

        <div class="form-group">
            <label>Pilih Lokasi</label>
            <select name="location_id" required>
                <option value="">-- Pilih Lokasi --</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}">
                        {{ $loc->building }} - {{ $loc->room }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group btn-container">
            <button type="submit" class="btn-primary">Tambah Switch</button>
        </div>
    </form>
</section>

<!-- ================= TABLE ================= -->
<section class="card table-section">
    <div class="table-responsive">
        <table width="100%">
            <thead>
            <tr>
                <th>No</th>
                <th>Code</th>
                <th>Nama</th>
                <th>IP</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th>Last Check</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
            </thead>

            <tbody>
            @forelse($switches as $i => $switch)
            <tr>
                <td>{{ $i+1 }}</td>
                <td>{{ $switch->code }}</td>
                <td>{{ $switch->name }}</td>
                <td>{{ $switch->ip_address }}</td>
                <td>
                    {{ $switch->location->building ?? '-' }} -
                    {{ $switch->location->room ?? '-' }}
                </td>

                <td>
                    @if($switch->is_anomaly)
                        <span class="status warning">ANOMALI</span>
                    @elseif($switch->display_status === 'UP')
                        <span class="status online">UP</span>
                    @elseif($switch->display_status === 'DOWN')
                        <span class="status offline">DOWN</span>
                    @else
                        <span class="status unknown">UNKNOWN</span>
                    @endif
                </td>

                <td>
                    {{ optional($switch->latestLog?->updated_at)->diffForHumans() ?? '-' }}
                </td>

                <td>{{ $switch->created_at->format('d-m-Y') }}</td>

                <td class="actions">
                    <button class="btn-icon detail openDetail"
                            data-id="{{ $switch->id }}">
                        <i class="ti ti-menu-2"></i>
                    </button>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align:center;">Belum ada data</td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

    <div class="modal-content modal-detail">

        <!-- Accent -->
        <div class="modal-accent"></div>

        <!-- Header -->
        <div class="modal-header">
            <div>
                <h3 id="modalTitle">Detail Switch</h3>
                <small class="modal-subtitle">Network Infrastructure</small>
            </div>
            <span class="close-modal">&times;</span>
        </div>

        <!-- Scroll Area -->
        <div class="modal-body custom-scrollbar">

            <!-- Info -->
            <div class="detail-grid">
                <div class="detail-card">
                    <span class="label">IP Address</span>
                    <p id="detailIp">-</p>
                </div>

                <div class="detail-card">
                    <span class="label">Location</span>
                    <p id="detailLocation">-</p>
                </div>

                <div class="detail-card">
                    <span class="label">Last Status</span>
                    <span id="detailStatus" class="status unknown">UNKNOWN</span>
                </div>
            </div>

            <hr class="divider">

            <!-- Ping -->
            <div class="ping-header">
                <div>
                    <h4>Riwayat Ping</h4>
                    <small>{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</small>
                </div>
                <button class="btn-refresh">Refresh</button>
            </div>

            <div class="ping-table-wrapper">
                <table class="ping-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Latency</th>
                        </tr>
                    </thead>
                    <tbody id="logTable">
                        <tr>
                            <td colspan="3">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
</main>
</div>


<!-- ================= MODAL DETAIL SWITCH ================= -->
<div id="detailModal" class="modal">
    <div class="modal-content modal-detail">

        <div class="modal-accent"></div>

        <div class="modal-header">
            <div>
                <h3 id="modalTitle">Detail Switch</h3>
                <small class="modal-subtitle">Network Infrastructure</small>
            </div>
            <span class="close-modal">&times;</span>
        </div>

        <div class="modal-body custom-scrollbar">

            <div class="detail-grid">
                <div class="detail-card">
                    <span class="label">IP Address</span>
                    <p id="detailIp">-</p>
                </div>

                <div class="detail-card">
                    <span class="label">Location</span>
                    <p id="detailLocation">-</p>
                </div>

                <div class="detail-card">
                    <span class="label">Last Status</span>
                    <span id="detailStatus" class="status unknown">UNKNOWN</span>
                </div>
            </div>

            <hr class="divider">

            <div class="ping-header">
                <div>
                    <h4>Riwayat Ping</h4>
                    <small>{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</small>
                </div>
                <button class="btn-refresh">Refresh</button>
            </div>

            <div class="ping-table-wrapper">
                <table class="ping-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Latency</th>
                        </tr>
                    </thead>
                    <tbody id="logTable">
                        <tr>
                            <td colspan="3">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

        <div class="modal-footer">
            <button type="button" class="btn-secondary closeBtn">Tutup</button>
        </div>

    </div>
</div>

        <!-- Footer -->
        <div class="modal-footer">
            <button type="button" class="btn-secondary closeBtn">Tutup</button>
        </div>

    </div>
</div>


<script>
    const DETAIL_URL = "{{ route('admin.switch.detail.ajax', ':id') }}";
</script>
<script src="{{ asset('assets/js/switch.js') }}"></script>

</body>
</html>
