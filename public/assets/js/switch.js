/**
 * public/assets/js/switch.js
 * NetWatch — Halaman Create Switch
 * Pure Vanilla JS — tidak butuh jQuery
 */

/* ============================================================
   HELPERS: MODAL
============================================================ */
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('show');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('show');
}

// Klik background overlay → tutup modal
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('show');
    }
});

// ESC key → tutup semua modal
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.show').forEach(function (el) {
            el.classList.remove('show');
        });
    }
});

/* ============================================================
   HELPERS: TOAST
============================================================ */
function showToast(type, title, sub) {
    const iconSuccess = `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke-width="2.5"/></svg>`;
    const iconError   = `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/><line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2.5"/></svg>`;

    const toast = document.createElement('div');
    toast.className = 'toast ' + type;
    toast.innerHTML = `
        <div class="toast-icon">${type === 'success' ? iconSuccess : iconError}</div>
        <div class="toast-body">
            <div class="toast-msg">${title}</div>
            <div class="toast-sub">${sub || ''}</div>
        </div>
        <button class="toast-close" onclick="this.closest('.toast').remove()">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <line x1="18" y1="6" x2="6" y2="18" stroke-width="2"/>
                <line x1="6" y1="6" x2="18" y2="18" stroke-width="2"/>
            </svg>
        </button>
    `;

    const container = document.getElementById('toast-container');
    if (container) container.appendChild(toast);

    requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('show')));

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 350);
    }, 4000);
}

/* ============================================================
   HELPERS: BADGE STATUS
============================================================ */
function statusBadge(status) {
    const s = (status || '').toLowerCase();
    const map = {
        up:       { cls: 'badge-up',      label: 'Up' },
        down:     { cls: 'badge-down',    label: 'Down' },
        anomaly:  { cls: 'badge-anomaly', label: 'Anomaly' },
        abnormal: { cls: 'badge-anomaly', label: 'Abnormal' },
        unknown:  { cls: 'badge-unknown', label: 'Unknown' },
    };
    const d = map[s] || map.unknown;
    return `<span class="badge ${d.cls}"><span class="badge-dot"></span>${d.label}</span>`;
}

/* ============================================================
   HELPERS: FETCH JSON
============================================================ */
function fetchJSON(url, options) {
    const defaults = {
        headers: {
            'Accept'                    : 'application/json',
            'ngrok-skip-browser-warning': 'true',
        }
    };
    const merged = Object.assign({}, defaults, options);
    if (options && options.headers) {
        merged.headers = Object.assign({}, defaults.headers, options.headers);
    }

    return fetch(url, merged)
        .then(function (res) {
            return res.json().then(function (data) {
                if (!res.ok) {
                    const err  = new Error(data.message || 'HTTP ' + res.status);
                    err.status = res.status;
                    err.data   = data;
                    throw err;
                }
                return data;
            });
        });
}

/* ============================================================
   UTILS
============================================================ */
function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
}

function setHTML(id, val) {
    const el = document.getElementById(id);
    if (el) el.innerHTML = val;
}

/* ============================================================
   FILTER TABEL
============================================================ */
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.querySelector('.table-search input');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            filterTable(this.value);
        });
    }
});

function filterTable(val) {
    const q    = (val || '').toLowerCase();
    const rows = document.querySelectorAll('#switch-tbody tr');
    let count  = 0;

    rows.forEach(function (row) {
        const match = row.textContent.toLowerCase().includes(q);
        row.style.display = match ? '' : 'none';
        if (match) count++;
    });

    const label = document.getElementById('count-label');
    if (label) label.textContent = count;
}

/* ============================================================
   MODAL LOKASI — SIMPAN VIA AJAX
============================================================ */
function simpanLokasi() {
    const building = (document.getElementById('loc-gedung')?.value  || '').trim();
    const floor    = (document.getElementById('loc-lantai')?.value  || '').trim();
    const room     = (document.getElementById('loc-ruangan')?.value || '').trim();

    if (!building || !room) {
        showToast('error', 'Form tidak lengkap', 'Nama gedung dan ruangan wajib diisi.');
        return;
    }

    fetchJSON(NetWatch.routes.locationStore, {
        method : 'POST',
        headers: {
            'Content-Type'              : 'application/json',
            'X-CSRF-TOKEN'              : NetWatch.csrfToken,
            'Accept'                    : 'application/json',
            'ngrok-skip-browser-warning': 'true',
        },
        body: JSON.stringify({ building, floor, room }),
    })
    .then(function (res) {
        const label = res.label
            || [res.building, res.floor, res.room].filter(Boolean).join(' — ');

        // Tambah ke semua select lokasi di halaman
        document.querySelectorAll('select[name="location_id"], #edit-lokasi').forEach(function (sel) {
            const opt       = document.createElement('option');
            opt.value       = res.id;
            opt.textContent = label;
            opt.selected    = true;
            // Deselect yang lain dulu
            Array.from(sel.options).forEach(o => o.selected = false);
            sel.appendChild(opt);
            sel.value = res.id;
        });

        document.getElementById('loc-gedung').value  = '';
        document.getElementById('loc-lantai').value  = '';
        document.getElementById('loc-ruangan').value = '';
        closeModal('modal-location');
        showToast('success', 'Lokasi berhasil disimpan', label);
    })
    .catch(function (err) {
        if (err.status === 409 && err.data?.location) {
            const loc   = err.data.location;
            const label = loc.label || [loc.building, loc.floor, loc.room].filter(Boolean).join(' — ');
            document.querySelectorAll('select[name="location_id"]').forEach(s => s.value = loc.id);
            closeModal('modal-location');
            showToast('success', 'Lokasi sudah ada', label + ' dipilih otomatis.');
        } else {
            showToast('error', 'Gagal menyimpan lokasi', err.message || 'Terjadi kesalahan server.');
        }
    });
}

/* ============================================================
   MODAL EDIT — BUKA & ISI DATA
============================================================ */
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-edit');
    if (!btn) return;

    const id    = btn.dataset.id;
    const name  = btn.dataset.name;
    const ip    = btn.dataset.ip;
    const locId = btn.dataset.location;

    setText('edit-subtitle', 'Mengubah data switch #' + id);

    const editIdx  = document.getElementById('edit-idx');
    const editNama = document.getElementById('edit-nama');
    const editIp   = document.getElementById('edit-ip');
    const editLok  = document.getElementById('edit-lokasi');

    if (editIdx)  editIdx.value  = id;
    if (editNama) editNama.value = name;
    if (editIp)   editIp.value   = ip;

    // Salin options dari select utama ke edit-lokasi
    if (editLok) {
        const mainSel = document.querySelector('select[name="location_id"]');
        if (mainSel) {
            editLok.innerHTML = mainSel.innerHTML;
            // Hapus placeholder selected
            const placeholder = editLok.querySelector('option[value=""]');
            if (placeholder) placeholder.selected = false;
        }
        editLok.value = locId;
    }

    openModal('modal-edit');
});

/* ============================================================
   MODAL EDIT — SIMPAN VIA AJAX (POST + _method=PUT)
============================================================ */
function simpanEdit() {
    const id    = document.getElementById('edit-idx')?.value;
    const name  = (document.getElementById('edit-nama')?.value  || '').trim();
    const ip    = (document.getElementById('edit-ip')?.value    || '').trim();
    const locId = document.getElementById('edit-lokasi')?.value;

    if (!name || !ip || !locId) {
        showToast('error', 'Form tidak lengkap', 'Semua field wajib diisi.');
        return;
    }

    const url = NetWatch.routes.switchUpdate.replace(':id', id);

    fetchJSON(url, {
        method : 'POST',
        headers: {
            'Content-Type'              : 'application/json',
            'X-CSRF-TOKEN'              : NetWatch.csrfToken,
            'Accept'                    : 'application/json',
            'ngrok-skip-browser-warning': 'true',
        },
        body: JSON.stringify({
            _method     : 'PUT',
            name        : name,
            ip_address  : ip,
            location_id : locId,
        }),
    })
    .then(function (res) {
        closeModal('modal-edit');
        showToast('success', 'Switch berhasil diperbarui', res.message || '');
        setTimeout(() => location.reload(), 900);
    })
    .catch(function (err) {
        const errors = err.data?.errors;
        const msg    = errors
            ? Object.values(errors).flat().join(', ')
            : (err.message || 'Terjadi kesalahan.');
        showToast('error', 'Gagal menyimpan perubahan', msg);
    });
}

/* ============================================================
   MODAL DETAIL — BUKA & LOAD AJAX
============================================================ */
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-detail');
    if (!btn) return;

    const id  = btn.dataset.id;
    const url = NetWatch.routes.switchDetail.replace(':id', id);

    openModal('modal-detail');

    setText('detail-nama',  'Memuat...');
    setText('detail-ip',    '—');
    setText('d-ip',         '—');
    setText('d-lokasi',     '—');
    setText('d-lastcheck',  '—');
    setHTML('d-status',     '—');
    setHTML('detail-tbody', `
        <tr>
            <td colspan="4" style="text-align:center;padding:24px;color:var(--gray-400)">
                <div style="display:inline-flex;align-items:center;gap:8px;">
                    <div class="loading-spinner" style="width:16px;height:16px;border-width:2px;"></div>
                    Memuat data...
                </div>
            </td>
        </tr>
    `);

    fetchJSON(url, {
        headers: {
            'Accept'                    : 'application/json',
            'ngrok-skip-browser-warning': 'true',
        }
    })
    .then(function (res) {
        const sw = res.switch;

        // Lokasi
        const lokasi = sw.location
            ? [sw.location.building, sw.location.floor, sw.location.room].filter(Boolean).join(' — ')
            : '—';

        // Last check
        const lastCheck = sw.last_check
            ? String(sw.last_check).substring(0, 16).replace('T', ' ')
            : '—';

        setText('detail-nama',  sw.name        || '—');
        setText('detail-ip',    sw.ip || sw.ip_address || '—');
        setText('d-ip',         sw.ip || sw.ip_address || '—');
        setText('d-lokasi',     lokasi);
        setText('d-lastcheck',  lastCheck);
        setHTML('d-status',     statusBadge(sw.status || 'unknown'));

        // Rows log
        let rows = '';
        if (res.logs && res.logs.length > 0) {
            res.logs.forEach(function (log, i) {
                const time = log.checked_at
                    ? String(log.checked_at).substring(0, 16).replace('T', ' ')
                    : '—';
                const lat = (log.latency !== null && log.latency !== undefined)
                    ? log.latency + ' ms'
                    : '—';
                rows += `
                    <tr>
                        <td>${i + 1}</td>
                        <td class="td-time">${time}</td>
                        <td>${statusBadge(log.status)}</td>
                        <td class="td-lat">${lat}</td>
                    </tr>
                `;
            });
        } else {
            rows = `
                <tr>
                    <td colspan="4" style="text-align:center;color:var(--gray-400);padding:24px;">
                        Belum ada data riwayat hari ini.
                    </td>
                </tr>
            `;
        }
        setHTML('detail-tbody', rows);
    })
    .catch(function (err) {
        setHTML('detail-tbody', `
            <tr>
                <td colspan="4" style="text-align:center;color:var(--red-600);padding:24px;">
                    Gagal memuat data (HTTP ${err.status || '?'}). ${err.message || ''}
                </td>
            </tr>
        `);
        console.error('Detail AJAX error:', err);
    });

    
});
