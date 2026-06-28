<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Create Switch</title>

    <link rel="stylesheet" href="{{ asset('css/switch.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
</head>
<body>

<!-- ================= FORM CARD ================= -->
<div class="card">
    <h2 class="page-title">Tambah Switch</h2>


    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.switch.store') }}">
        @csrf

        <div class="form-group">
            <label>Nama Switch</label>
            <input type="text" name="name" required>
        </div>

        <div class="form-group">
            <label>IP Address</label>
            <input type="text" name="ip_address" placeholder="192.168.1.1" required>
        </div>

        <div class="form-group">
            <label>Lokasi</label>
            <div style="display:flex; gap:8px;">
                <select name="location_id" id="locationSelect" required>
                    <option value="">-- Pilih Lokasi --</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}">
                            {{ $location->building }} - {{ $location->room }}
                        </option>
                    @endforeach
                </select>
                <button type="button" id="openLocationModal">+</button>
            </div>
        </div>

        <button type="submit">Simpan Switch</button>
    </form>
</div>

<!-- ================= TABLE ================= -->
<div class="card">
    <h3 class="page-title">Daftar Switch</h3>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Code</th>
                <th>Nama</th>
                <th>IP Address</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th>Last Check</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
        @forelse($switches as $index => $switch)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $switch->code }}</td>
                <td>{{ $switch->name }}</td>
                <td>{{ $switch->ip_address }}</td>
                <td>
                    {{ $switch->location->building ?? '-' }} -
                    {{ $switch->location->room ?? '-' }}
                </td>

                <td>
    @if($switch->is_anomaly)
        <span class="badge badge-yellow">ANOMALI</span>

    @elseif($switch->display_status === 'UP')
        <span class="badge badge-green">UP</span>

    @elseif($switch->display_status === 'DOWN')
        <span class="badge badge-red">DOWN</span>

    @else
        <span class="badge badge-gray">UNKNOWN</span>
    @endif
</td>
                <td>
                    {{ optional($switch->latestLog?->updated_at)->format('H:i') ?? '-' }}
                </td>
                <td>{{ optional($switch->created_at)->translatedFormat('d F Y H:i') }}</td>
              <td>
                {{-- EDIT --}}
                <button class="btn-edit"
                    data-id="{{ $switch->id }}"
                    data-name="{{ $switch->name }}"
                    data-ip="{{ $switch->ip_address }}"
                    data-location="{{ $switch->location_id }}">
                    Edit
                </button>

                {{-- DETAIL --}}
                <button class="btn-detail openDetailModal" data-id="{{ $switch->id }}">
                Detail
                </button>
            </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align:center;">
                    Belum ada data switch
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
<!-- ================= MODAL TAMBAH LOKASI ================= -->
<!-- ================= MODAL TAMBAH LOKASI ================= -->
<div id="locationModal" class="modal">
    <div class="modal-content">
        <h3>Tambah Lokasi</h3>

        <input type="text" id="building" placeholder="Gedung" required>
        <input type="text" id="floor" placeholder="Lantai">
        <input type="text" id="room" placeholder="Ruangan" required>

        <div class="modal-actions">
            <button type="button" id="saveLocation" class="btn-primary">Simpan</button>
            <button type="button" id="closeLocationModal" class="btn-secondary">Batal</button>
        </div>
    </div>
</div>


<div id="detailModal" class="modal">
    <div class="modal-content large">
        <h3 id="detailName">Detail Switch</h3>
        <p><strong>IP:</strong> <span id="detailIp"></span></p>
        <p><strong>Lokasi:</strong> <span id="detailLocation"></span></p>
        <p><strong>Status Terakhir:</strong> <span id="detailStatus"></span></p>
        <hr>

        <h4>
        Riwayat Ping ({{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }})
        </h4>

            <table>
                <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Status</th>
                    <th>Latency</th>
                </tr>
                </thead>
                <tbody id="logTable"></tbody>
            </table>

<button id="closeDetailModal" class="btn-secondary">Tutup</button>
    </div>
</div>
<!-- ================= JS ================= -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
/* =========================================================
   OPEN DETAIL MODAL + LOAD DATA
========================================================= */
$(document).on('click', '.openDetailModal', function () {

    let id = $(this).data('id');

    let url = "{{ route('admin.switch.detail.ajax', ':id') }}";
    url = url.replace(':id', id);

    // buka modal
    $('#detailModal').css('display', 'flex');

    // reset isi
    $('#detailName').text('Loading...');
    $('#detailIp').text('-');
    $('#detailLocation').text('-');
    $('#detailStatus').text('LOADING...');
    $('#logTable').html('<tr><td colspan="3">Loading...</td></tr>');

    $.get(url)
        .done(function (res) {

            // ================= SWITCH INFO =================
            $('#detailName').text(res.switch.name);
            $('#detailIp').text(res.switch.ip);

            // lokasi
            let location = '-';
            if (res.switch.location) {
                location = res.switch.location.building + ' - ' + res.switch.location.room;
            }
            $('#detailLocation').text(location);

            // ================= STATUS TERAKHIR =================
// ================= STATUS TERAKHIR =================
let status = 'UNKNOWN';

if (res.switch.status) {
    status = res.switch.status.toUpperCase();
}

$('#detailStatus').text(status);

            $('#detailStatus').text(status);

            // ================= LOG TABLE =================
            let rows = '';

            if (res.logs && res.logs.length > 0) {
                res.logs.forEach(log => {
                    rows += `
                        <tr>
                            <td>${log.checked_at.substring(11,16)}</td>
                            <td>${log.status.toUpperCase()}</td>
                            <td>${log.latency ? log.latency + ' ms' : '-'}</td>
                        </tr>
                    `;
                });
            } else {
                rows = `<tr><td colspan="3">Belum ada data</td></tr>`;
            }

            $('#logTable').html(rows);
        })
        .fail(function (xhr) {
            console.error(xhr.responseText);
            $('#logTable').html(`
                <tr>
                    <td colspan="3">
                        ERROR ${xhr.status}<br>
                        ${xhr.responseText}
                    </td>
                </tr>
            `);
        });
});


/* =========================================================
   CLOSE MODAL (BUTTON)
========================================================= */
$(document).on('click', '#closeDetailModal', function () {
    $('#detailModal').hide();
});


/* =========================================================
   CLOSE MODAL (CLICK BACKGROUND)
========================================================= */
$(document).on('click', '#detailModal', function (e) {
    if (e.target.id === 'detailModal') {
        $('#detailModal').hide();
    }
});


/* =========================================================
   CLOSE MODAL (ESC KEY)
========================================================= */
$(document).on('keydown', function (e) {
    if (e.key === 'Escape') {
        $('#detailModal').hide();
    }
});
</script>

<script>
    $('#openLocationModal').on('click', function () {
    $('#locationModal').css('display', 'flex');
});

$('#closeLocationModal').on('click', function () {
    $('#locationModal').hide();
});
$('#saveLocation').on('click', function () {

    let building = $('#building').val();
    let floor = $('#floor').val();
    let room = $('#room').val();

    if (!building || !room) {
        alert('Gedung dan Ruangan wajib diisi');
        return;
    }

    $.post("{{ route('admin.location.ajax') }}", {
        _token: "{{ csrf_token() }}",
        building: building,
        floor: floor,
        room: room
    })
    .done(function (res) {

        let text = res.location
            ? res.location.building + ' - ' + res.location.room
            : res.building + ' - ' + res.room;

        let id = res.location ? res.location.id : res.id;

        // masukin ke select2
        let option = new Option(text, id, true, true);
        $('#locationSelect').append(option).trigger('change');

        // reset & tutup
        $('#building').val('');
        $('#floor').val('');
        $('#room').val('');
        $('#locationModal').hide();
    })
    .fail(function (xhr) {

        // kalau lokasi sudah ada
        if (xhr.status === 409) {
            let loc = xhr.responseJSON.location;
            let text = loc.building + ' - ' + loc.room;

            let option = new Option(text, loc.id, true, true);
            $('#locationSelect').append(option).trigger('change');

            alert('Lokasi sudah ada, otomatis dipilih');
            $('#locationModal').hide();
        }
    });
});
</script>

<script>
$(document).ready(function () {

    // ===============================
    // BUKA MODAL TAMBAH LOKASI
    // ===============================
    $('#openLocationModal').on('click', function () {
        $('#locationModal').css('display', 'flex');
    });

    // ===============================
    // TUTUP MODAL
    // ===============================
    $('#closeLocationModal').on('click', function () {
        $('#locationModal').hide();
    });

    // klik area gelap → tutup
    $('#locationModal').on('click', function (e) {
        if (e.target.id === 'locationModal') {
            $(this).hide();
        }
    });

    // ===============================
    // SIMPAN LOKASI (AJAX)
    // ===============================
    $('#saveLocation').on('click', function () {
        let building = $('#building').val().trim();
        let room = $('#room').val().trim();

        if (!building || !room) {
            alert('Gedung dan ruangan wajib diisi');
            return;
        }

        $.ajax({
            url: "{{ route('admin.location.ajax') }}",
            method: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                building: building,
                room: room
            },
            success: function (res) {

                // tambah ke select lokasi
                $('#locationSelect').append(
                    `<option value="${res.id}" selected>
                        ${res.building} - ${res.room}
                    </option>`
                );

                // reset & tutup modal
                $('#building').val('');
                $('#room').val('');
                $('#locationModal').hide();
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                alert('Gagal menyimpan lokasi');
            }
        });
    });

});
</script>
</body>
</html>
