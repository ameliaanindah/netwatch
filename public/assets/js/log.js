/**
 * NetWatch — Log Riwayat Ping
 * File: public/js/log.js
 *
 * Requires:
 *   - window.NetWatch.routes.logDelete
 *   - window.NetWatch.routes.logDeleteOld
 *   - window.NetWatch.csrfToken
 * (semua di-inject via blade sebelum file ini di-load)
 */

var _deleteCustomData = {};
var _deleteOldData    = {};

/* ============================================================
   HAPUS LOG LAMA
============================================================ */

function confirmDeleteOld() {
    document.querySelectorAll('.old-switch-cb').forEach(function(cb) { cb.checked = true; });
    document.getElementById('old-check-all').checked = true;
    updateOldCount();
    openModal('modal-delete-old');
}

function toggleOldAll(masterCb) {
    document.querySelectorAll('.old-switch-cb').forEach(function(cb) { cb.checked = masterCb.checked; });
    updateOldCount();
}

function updateOldCount() {
    var checked  = document.querySelectorAll('.old-switch-cb:checked').length;
    var total    = document.querySelectorAll('.old-switch-cb').length;
    var masterCb = document.getElementById('old-check-all');

    masterCb.checked       = (checked === total);
    masterCb.indeterminate = (checked > 0 && checked < total);

    var el = document.getElementById('old-selected-count');
    if (el) el.textContent = (checked === total) ? '' : checked + ' dari ' + total + ' dipilih';
}

function submitDeleteOld() {
    var checked = Array.from(document.querySelectorAll('.old-switch-cb:checked'));
    var total   = document.querySelectorAll('.old-switch-cb').length;

    if (checked.length === 0) {
        showToast('error', 'Tidak ada switch dipilih', 'Pilih minimal satu switch.');
        return;
    }

    var isAll       = (checked.length === total);
    var switchIds   = checked.map(function(cb) { return cb.value; });
    var switchNames = checked.map(function(cb) { return cb.dataset.name; });

    _deleteOldData = { switchIds: isAll ? [] : switchIds };

    document.getElementById('confirm-old-info').innerHTML =
        '<div>🗓 <strong>Rentang:</strong> Semua log sebelum hari ini</div>' +
        '<div>🔌 <strong>Switch:</strong> ' + (isAll ? 'Semua Switch' : switchNames.join(', ')) + '</div>';

    closeModal('modal-delete-old');
    setTimeout(function() { openModal('modal-confirm-old'); }, 200);
}

function backToDeleteOld() {
    closeModal('modal-confirm-old');
    setTimeout(function() { openModal('modal-delete-old'); }, 200);
}

function doDeleteOld() {
    closeModal('modal-confirm-old');

    fetch(window.NetWatch.routes.logDeleteOld, {
        method  : 'DELETE',
        headers : {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : window.NetWatch.csrfToken,
            'Accept'       : 'application/json',
        },
        body: JSON.stringify({ switch_ids: _deleteOldData.switchIds }),
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            showToast('success', 'Log lama dihapus', data.message);
            setTimeout(function() { location.reload(); }, 1200);
        } else {
            showToast('error', 'Gagal menghapus', data.message || 'Terjadi kesalahan.');
        }
    })
    .catch(function(err) {
        showToast('error', 'Gagal menghapus', err.message || 'Terjadi kesalahan server.');
    });
}

/* ============================================================
   HAPUS LOG CUSTOM
============================================================ */

function openDeleteModal() {
    openModal('modal-delete-custom');

    setTimeout(function() {
        var today     = new Date();
        var yesterday = new Date(today); yesterday.setDate(today.getDate() - 1);
        var firstDay  = new Date(today.getFullYear(), today.getMonth(), 1);

        var delFrom = document.getElementById('del-from');
        var delTo   = document.getElementById('del-to');
        if (delFrom) delFrom.value = firstDay.toISOString().split('T')[0];
        if (delTo)   delTo.value   = yesterday.toISOString().split('T')[0];

        document.querySelectorAll('.custom-switch-cb').forEach(function(cb) { cb.checked = true; });

        var masterCb = document.getElementById('custom-check-all');
        if (masterCb) masterCb.checked = true;

        updateCustomCount();
    }, 50);
}

function toggleCustomAll(masterCb) {
    document.querySelectorAll('.custom-switch-cb').forEach(function(cb) { cb.checked = masterCb.checked; });
    updateCustomCount();
}

function updateCustomCount() {
    var checked  = document.querySelectorAll('.custom-switch-cb:checked').length;
    var total    = document.querySelectorAll('.custom-switch-cb').length;
    var masterCb = document.getElementById('custom-check-all');

    masterCb.checked       = (checked === total);
    masterCb.indeterminate = (checked > 0 && checked < total);

    var el = document.getElementById('custom-selected-count');
    if (el) el.textContent = (checked === total) ? '' : checked + ' dari ' + total + ' dipilih';
}

function submitDeleteCustom() {
    var from    = document.getElementById('del-from').value;
    var to      = document.getElementById('del-to').value;
    var checked = Array.from(document.querySelectorAll('.custom-switch-cb:checked'));
    var total   = document.querySelectorAll('.custom-switch-cb').length;

    if (!from || !to) {
        showToast('error', 'Form tidak lengkap', 'Tanggal dari dan sampai wajib diisi.');
        return;
    }
    if (new Date(from) > new Date(to)) {
        showToast('error', 'Tanggal tidak valid', 'Tanggal dari tidak boleh lebih besar dari tanggal sampai.');
        return;
    }
    if (checked.length === 0) {
        showToast('error', 'Tidak ada switch dipilih', 'Pilih minimal satu switch.');
        return;
    }

    var isAll       = (checked.length === total);
    var switchIds   = checked.map(function(cb) { return cb.value; });
    var switchNames = checked.map(function(cb) { return cb.dataset.name; });

    _deleteCustomData = { from: from, to: to, switchIds: isAll ? [] : switchIds };

    document.getElementById('confirm-custom-info').innerHTML =
        '<div>🗓 <strong>Dari:</strong> '    + from + '</div>' +
        '<div>🗓 <strong>Sampai:</strong> '  + to   + '</div>' +
        '<div>🔌 <strong>Switch:</strong> '  + (isAll ? 'Semua Switch' : switchNames.join(', ')) + '</div>';

    closeModal('modal-delete-custom');
    setTimeout(function() { openModal('modal-confirm-custom'); }, 200);
}

function backToDeleteCustom() {
    closeModal('modal-confirm-custom');
    setTimeout(function() { openModal('modal-delete-custom'); }, 200);
}

function doDeleteCustom() {
    closeModal('modal-confirm-custom');

    fetch(window.NetWatch.routes.logDelete, {
        method  : 'DELETE',
        headers : {
            'Content-Type' : 'application/json',
            'X-CSRF-TOKEN' : window.NetWatch.csrfToken,
            'Accept'       : 'application/json',
        },
        body: JSON.stringify({
            date_from  : _deleteCustomData.from,
            date_to    : _deleteCustomData.to,
            switch_ids : _deleteCustomData.switchIds,
        }),
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            showToast('success', 'Log berhasil dihapus', data.message);
            setTimeout(function() { location.reload(); }, 1200);
        } else {
            showToast('error', 'Gagal menghapus', data.message || 'Terjadi kesalahan.');
        }
    })
    .catch(function(err) {
        showToast('error', 'Gagal menghapus', err.message || 'Terjadi kesalahan server.');
    });
}
