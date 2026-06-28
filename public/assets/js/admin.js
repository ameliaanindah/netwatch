/**
 * NetWatch — Admin JS
 * File: public/assets/js/admin.js
 *
 * Berisi: modal, toast, filter tabel, clock
 * Tidak ada dependency (vanilla JS only)
 */

/* ============================================================
   MODAL
   ============================================================ */

/**
 * Buka modal berdasarkan ID overlay
 * @param {string} id - ID elemen .modal-overlay
 */
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

/**
 * Tutup modal berdasarkan ID overlay
 * @param {string} id - ID elemen .modal-overlay
 */
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

// Tutup modal saat klik backdrop (luar kotak)
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
    }
});

// Tutup modal saat tekan Escape
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.open').forEach(function (el) {
            el.classList.remove('open');
        });
    }
});

/* ============================================================
   TOAST
   ============================================================ */

const TOAST_ICONS = {
    success: '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2.5"/></svg>',
    error:   '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><line x1="15" y1="9" x2="9" y2="15" stroke-width="2"/><line x1="9" y1="9" x2="15" y2="15" stroke-width="2"/></svg>',
    info:    '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/><line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/></svg>',
};

/**
 * Tampilkan toast notification
 * @param {'success'|'error'|'info'} type
 * @param {string} title
 * @param {string} [message]
 * @param {number} [duration=3500] - ms sebelum auto-dismiss
 */
function showToast(type, title, message, duration) {
    duration = duration || 3500;
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast ' + (type || 'info');
    toast.innerHTML =
        '<div class="toast-icon">' + (TOAST_ICONS[type] || TOAST_ICONS.info) + '</div>' +
        '<div class="toast-content">' +
            '<div class="toast-title">' + escapeHtml(title) + '</div>' +
            (message ? '<div class="toast-msg">' + escapeHtml(message) + '</div>' : '') +
        '</div>';

    container.appendChild(toast);

    setTimeout(function () {
        toast.style.transition = 'opacity .3s, transform .3s';
        toast.style.opacity    = '0';
        toast.style.transform  = 'translateY(10px)';
        setTimeout(function () { toast.remove(); }, 350);
    }, duration);
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

/* ============================================================
   TABLE FILTER
   ============================================================ */

/**
 * Filter baris tabel berdasarkan teks input
 * @param {string} val      - nilai input search
 * @param {string} [tbodyId] - ID tbody, default 'main-tbody'
 * @param {string} [countId] - ID elemen count label, default 'count-label'
 */
function filterTable(val, tbodyId, countId) {
    tbodyId  = tbodyId  || 'main-tbody';
    countId  = countId  || 'count-label';
    const q  = (val || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#' + tbodyId + ' tr');
    let cnt = 0;

    rows.forEach(function (row) {
        const match = row.textContent.toLowerCase().includes(q);
        row.style.display = match ? '' : 'none';
        if (match) cnt++;
    });

    const lbl = document.getElementById(countId);
    if (lbl) lbl.textContent = cnt;
}

/* ============================================================
   LIVE CLOCK
   ============================================================ */

/**
 * Update elemen #live-clock setiap detik
 */
function startLiveClock() {
    var el = document.getElementById('live-clock');
    if (!el) return;

    function tick() {
        el.textContent = new Date().toLocaleTimeString('id-ID', {
            hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    }
    tick();
    setInterval(tick, 1000);
}

/* ============================================================
   LOCATION QUICK-ADD (digunakan di switch/create)
   ============================================================ */

/**
 * Simpan lokasi baru via AJAX dan tambahkan ke semua dropdown#location_id
 * Membutuhkan: window.NetWatch.routes.locationStore & window.NetWatch.csrfToken
 */
function simpanLokasi() {
    var building = (document.getElementById('loc-gedung')  && document.getElementById('loc-gedung').value  || '').trim();
    var floor    = (document.getElementById('loc-lantai')  && document.getElementById('loc-lantai').value  || '').trim();
    var room     = (document.getElementById('loc-ruangan') && document.getElementById('loc-ruangan').value || '').trim();

    if (!building || !room) {
        showToast('error', 'Form tidak lengkap', 'Nama gedung dan ruangan wajib diisi.');
        return;
    }

    fetch(window.NetWatch.routes.locationStore, {
        method : 'POST',
        headers: {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : window.NetWatch.csrfToken,
            'Accept'       : 'application/json',
            'ngrok-skip-browser-warning': 'true',
        },
        body: JSON.stringify({ building, floor, room }),
    })
    .then(function (res) {
        return res.json().then(function (data) {
            if (!res.ok) { var e = new Error(data.message || 'HTTP ' + res.status); e.data = data; throw e; }
            return data;
        });
    })
    .then(function (data) {
        // Tambah option ke semua select[name="location_id"] dan #edit-lokasi
        var label = data.location.building + ' — ' + (data.location.floor || '') + ' — ' + data.location.room;
        document.querySelectorAll('select[name="location_id"], #edit-lokasi').forEach(function (sel) {
            var opt = document.createElement('option');
            opt.value       = data.location.id;
            opt.textContent = label;
            opt.selected    = true;
            sel.appendChild(opt);
        });
        // Reset & tutup modal
        ['loc-gedung','loc-lantai','loc-ruangan'].forEach(function (id) {
            var el = document.getElementById(id); if (el) el.value = '';
        });
        closeModal('modal-location');
        showToast('success', 'Lokasi ditambahkan', label);
    })
    .catch(function (err) {
        var errors = err.data && err.data.errors;
        var msg = errors ? Object.values(errors).flat().join(', ') : (err.message || 'Terjadi kesalahan.');
        showToast('error', 'Gagal menyimpan lokasi', msg);
    });
}

/* ============================================================
   SWITCH EDIT MODAL
   ============================================================ */

/**
 * Isi dan buka modal edit switch
 * Dipanggil dari event listener di masing-masing halaman
 */
document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-edit');
    if (!btn) return;

    document.getElementById('edit-idx').value      = btn.dataset.id       || '';
    document.getElementById('edit-nama').value     = btn.dataset.name     || '';
    document.getElementById('edit-ip').value       = btn.dataset.ip       || '';
    document.getElementById('edit-subtitle').textContent = 'Switch #' + btn.dataset.id;

    // Set selected option di #edit-lokasi
    var sel = document.getElementById('edit-lokasi');
    if (sel) {
        // Clone options dari select utama jika kosong
        if (sel.options.length <= 1) {
            var src = document.querySelector('select[name="location_id"]');
            if (src) {
                Array.from(src.options).forEach(function (opt) {
                    if (opt.value) sel.appendChild(opt.cloneNode(true));
                });
            }
        }
        sel.value = btn.dataset.location || '';
    }

    openModal('modal-edit');
});

/**
 * Simpan perubahan switch via AJAX
 */
function simpanEdit() {
    var id       = (document.getElementById('edit-idx')   && document.getElementById('edit-idx').value   || '').trim();
    var name     = (document.getElementById('edit-nama')  && document.getElementById('edit-nama').value  || '').trim();
    var ip       = (document.getElementById('edit-ip')    && document.getElementById('edit-ip').value    || '').trim();
    var location = (document.getElementById('edit-lokasi') && document.getElementById('edit-lokasi').value || '').trim();

    if (!name || !ip || !location) {
        showToast('error', 'Form tidak lengkap', 'Semua field wajib diisi.');
        return;
    }

    fetch(window.NetWatch.routes.switchUpdate.replace(':id', id), {
        method : 'POST',
        headers: {
            'Content-Type'           : 'application/json',
            'X-CSRF-TOKEN'           : window.NetWatch.csrfToken,
            'Accept'                 : 'application/json',
            'X-HTTP-Method-Override' : 'PUT',
            'ngrok-skip-browser-warning': 'true',
        },
        body: JSON.stringify({ _method: 'PUT', name, ip_address: ip, location_id: location }),
    })
    .then(function (res) {
        return res.json().then(function (data) {
            if (!res.ok) { var e = new Error(data.message || 'HTTP ' + res.status); e.data = data; throw e; }
            return data;
        });
    })
    .then(function (res) {
        closeModal('modal-edit');
        showToast('success', 'Switch berhasil diperbarui', res.message || '');
        setTimeout(function () { location.reload(); }, 900);
    })
    .catch(function (err) {
        var errors = err.data && err.data.errors;
        var msg = errors ? Object.values(errors).flat().join(', ') : (err.message || 'Terjadi kesalahan.');
        showToast('error', 'Gagal menyimpan perubahan', msg);
    });
}

/* ============================================================
   SWITCH DETAIL MODAL
   ============================================================ */

document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-detail');
    if (!btn) return;
    bukaDetail(btn.dataset.id);
});

function bukaDetail(id) {
    // Reset UI
    document.getElementById('detail-nama').textContent  = 'Memuat...';
    document.getElementById('detail-ip').textContent    = '';
    document.getElementById('d-ip').textContent         = '—';
    document.getElementById('d-lokasi').textContent     = '—';
    document.getElementById('d-status').innerHTML       = '—';
    document.getElementById('d-lastcheck').textContent  = '—';
    document.getElementById('detail-tbody').innerHTML   = '<tr><td colspan="4" style="text-align:center;color:var(--gray-400);padding:20px">Memuat data...</td></tr>';
    openModal('modal-detail');

    fetch(window.NetWatch.routes.switchDetail.replace(':id', id), {
        headers: {
            'Accept': 'application/json',
            'ngrok-skip-browser-warning': 'true',
        }
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
        var sw = data.switch || data;

        // DEBUG — hapus setelah lokasi muncul
        console.log('FULL RESPONSE:', data);
        console.log('SW OBJECT:', sw);
        console.log('SW LOCATION:', sw.location);
        console.log('SW IP:', sw.ip, sw.ip_address);

        // Nama & IP
        document.getElementById('detail-nama').textContent = sw.name || '—';
        document.getElementById('detail-ip').textContent   = sw.ip || sw.ip_address || '—';
        document.getElementById('d-ip').textContent        = sw.ip || sw.ip_address || '—';

        // Lokasi — sw.location adalah object {building, floor, room}
        var loc    = sw.location;
        var lokasi = '—';
        if (loc && typeof loc === 'object') {
            // object dari Laravel relasi
            lokasi = [loc.building, loc.floor, loc.room].filter(Boolean).join(' — ');
        } else if (typeof loc === 'string' && loc.length > 0) {
            // fallback jika sudah string
            lokasi = loc;
        }
        document.getElementById('d-lokasi').textContent = lokasi;

        // Last check
        document.getElementById('d-lastcheck').textContent = sw.last_check
            ? String(sw.last_check).substring(0, 16).replace('T', ' ')
            : '—';

        // Status badge
        var st    = (sw.status || 'unknown').toLowerCase();
        var badge = { up: 'badge-up', down: 'badge-down', anomaly: 'badge-anomaly', abnormal: 'badge-anomaly' };
        document.getElementById('d-status').innerHTML =
            '<span class="badge ' + (badge[st] || 'badge-unknown') + '">' +
            '<span class="badge-dot"></span>' + st.toUpperCase() + '</span>';

        // Log table
        var logs  = data.logs || [];
        var tbody = document.getElementById('detail-tbody');
        if (!logs.length) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--gray-400);padding:20px;font-style:italic">Belum ada log.</td></tr>';
            return;
        }
        tbody.innerHTML = logs.slice(0, 30).map(function (log, i) {
            var ls     = (log.status || '').toLowerCase();
            var lbadge = badge[ls] || 'badge-unknown';
            return '<tr>' +
                '<td>' + (i + 1) + '</td>' +
                '<td style="font-size:11.5px;color:var(--gray-500)">' + (log.checked_at || log.updated_at || '—') + '</td>' +
                '<td><span class="badge ' + lbadge + '"><span class="badge-dot"></span>' + ls.toUpperCase() + '</span></td>' +
                '<td>' + (log.latency ? '<span class="td-mono">' + log.latency + 'ms</span>' : '—') + '</td>' +
            '</tr>';
        }).join('');
    })
    .catch(function (err) {
        document.getElementById('detail-nama').textContent = 'Gagal memuat data';
        showToast('error', 'Gagal memuat detail switch', err.message || '');
        console.error('Detail error:', err);
    });
}

/* ============================================================
   LOCATION EDIT MODAL
   ============================================================ */

document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-edit-loc');
    if (!btn) return;

    document.getElementById('edit-loc-id').value          = btn.dataset.id          || '';
    document.getElementById('edit-loc-building').value    = btn.dataset.building    || '';
    document.getElementById('edit-loc-floor').value       = btn.dataset.floor       || '';
    document.getElementById('edit-loc-room').value        = btn.dataset.room        || '';
    document.getElementById('edit-loc-description').value = btn.dataset.description || '';

    var sub = document.getElementById('edit-loc-subtitle');
    if (sub) sub.textContent = 'Mengubah lokasi #' + btn.dataset.id;

    openModal('modal-edit-loc');
});

function simpanEditLokasi() {
    var id          = (document.getElementById('edit-loc-id').value          || '').trim();
    var building    = (document.getElementById('edit-loc-building').value    || '').trim();
    var floor       = (document.getElementById('edit-loc-floor').value       || '').trim();
    var room        = (document.getElementById('edit-loc-room').value        || '').trim();
    var description = (document.getElementById('edit-loc-description').value || '').trim();

    if (!building || !room) {
        showToast('error', 'Form tidak lengkap', 'Nama gedung dan ruangan wajib diisi.');
        return;
    }

    fetch(window.NetWatch.routes.locationUpdate.replace(':id', id), {
        method : 'POST',
        headers: {
            'Content-Type'           : 'application/json',
            'X-CSRF-TOKEN'           : window.NetWatch.csrfToken,
            'Accept'                 : 'application/json',
            'X-HTTP-Method-Override' : 'PUT',
            'ngrok-skip-browser-warning': 'true',
        },
        body: JSON.stringify({ _method: 'PUT', building, floor, room, description }),
    })
    .then(function (res) {
        return res.json().then(function (data) {
            if (!res.ok) { var e = new Error(data.message || 'HTTP ' + res.status); e.data = data; throw e; }
            return data;
        });
    })
    .then(function (res) {
        closeModal('modal-edit-loc');
        showToast('success', 'Lokasi berhasil diperbarui', res.message || '');
        setTimeout(function () { location.reload(); }, 900);
    })
    .catch(function (err) {
        var errors = err.data && err.data.errors;
        var msg = errors ? Object.values(errors).flat().join(', ') : (err.message || 'Terjadi kesalahan.');
        showToast('error', 'Gagal menyimpan perubahan', msg);
    });
}

/* ============================================================
   INIT
   ============================================================ */
document.addEventListener('DOMContentLoaded', function () {
    startLiveClock();

    // Flash toast dari session Laravel (injected via window.NetWatch.flash)
    var f = window.NetWatch && window.NetWatch.flash;
    if (f) {
        if (f.success) showToast('success', 'Berhasil!',       f.success);
        if (f.error)   showToast('error',   'Gagal!',          f.error);
        if (f.valErr)  showToast('error',   'Validasi gagal',  f.valErr);
    }
});
