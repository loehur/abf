<?php
$waBase = PV::BASE_URL;
$byJenis = $data['by_jenis'] ?? [];
$jenisList = $data['jenis_list'] ?? [1 => 'Umum', 2 => 'Rekanan', 3 => 'Online'];
?>
<main>
    <div class="container-xl px-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center my-2 gap-2">
            <div>
                <h5 class="mb-0"><i class="fa-brands fa-whatsapp text-success"></i> Whatsapp Toko</h5>
                <small class="text-muted"><?= htmlspecialchars($data['toko_nama'] ?: 'Toko') ?> &middot; satu nomor per jenis pelanggan</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="kwRefresh()">
                    <i class="fa-solid fa-rotate"></i> Refresh
                </button>
            </div>
        </div>

        <?php if (empty($data['has_token'])) { ?>
            <div class="alert alert-warning py-2 small mb-2">Token WhatsApp server belum diatur. Hubungi admin.</div>
        <?php } ?>

        <div id="kwAlert"></div>

        <div class="row g-3">
            <?php foreach ($jenisList as $j => $label) {
                $row = $byJenis[$j] ?? null;
                $connected = $row && (int) ($row['connected'] ?? 0) === 1;
                $status = $row ? (string) ($row['status'] ?? '') : '';
                $badgeCls = !$row ? 'secondary' : ($connected ? 'success' : ($status === 'LOGGED_OUT' || $status === 'NEW' ? 'secondary' : 'danger'));
                $badgeTxt = !$row ? 'belum diatur' : ($connected ? 'terhubung' : ($status !== '' ? strtolower($status) : 'terputus'));
            ?>
                <div class="col-12 col-xl-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-header py-2 d-flex justify-content-between align-items-center">
                            <span class="fw-bold"><i class="fa-solid fa-users text-secondary"></i> Jenis: <?= htmlspecialchars($label) ?> <?= ($row && (int) ($row['is_primary'] ?? 0) === 1) ? '<span class="badge bg-warning text-dark">Utama</span>' : '' ?></span>
                            <span class="badge bg-<?= $badgeCls ?>"><?= htmlspecialchars($badgeTxt) ?></span>
                        </div>
                        <div class="card-body py-3">
                            <?php if ($row) { ?>
                                <div class="row g-3 mb-3">
                                    <div class="col-6">
                                        <div class="text-muted" style="font-size:11px">ID Sesi</div>
                                        <div class="fw-bold text-truncate"><?= htmlspecialchars($row['session']) ?></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted" style="font-size:11px">Nomor / Perangkat</div>
                                        <div class="fw-bold"><?= (!empty($row['device']) ? htmlspecialchars($row['device']) : '<span class="text-muted">-</span>') ?></div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <button type="button" class="btn btn-sm btn-success" onclick="kwOpenQr(<?= (int) $j ?>)"><i class="fa-solid fa-qrcode"></i> <?= $connected ? 'QR Baru' : 'Scan QR' ?></button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="kwSync(<?= (int) $j ?>)"><i class="fa-solid fa-arrows-rotate"></i> Sync</button>
                                    <?php if ((int) ($row['is_primary'] ?? 0) !== 1) { ?>
                                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="kwSetPrimary(<?= (int) $j ?>)" title="Jadikan nomor utama toko"><i class="fa-solid fa-star"></i> Utama</button>
                                    <?php } ?>
                                    <button type="button" class="btn btn-sm btn-outline-warning" onclick="kwLogout(<?= (int) $j ?>)"><i class="fa-solid fa-power-off"></i> Logout</button>
                                </div>
                            <?php } ?>

                            <div class="row g-2">
                                <div class="col-12 col-md-5">
                                    <label class="form-label small mb-1">Nama</label>
                                    <input type="text" id="kwNama<?= (int) $j ?>" class="form-control form-control-sm" placeholder="mis: CS <?= htmlspecialchars($label) ?>" value="<?= $row ? htmlspecialchars($row['nama'] ?? '') : '' ?>">
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label small mb-1">ID Sesi <?= $row ? '<span class="text-muted">(tidak bisa diubah)</span>' : '' ?></label>
                                    <input type="text" id="kwSession<?= (int) $j ?>" class="form-control form-control-sm<?= $row ? ' bg-light' : '' ?>" placeholder="mis: toko<?= (int) ($this->userData['id_toko'] ?? 0) ?>-<?= strtolower($label) ?>" maxlength="64" value="<?= $row ? htmlspecialchars($row['session'] ?? '') : '' ?>" <?= $row ? 'readonly' : '' ?>>
                                </div>
                                <div class="col-12 col-md-2 d-flex align-items-end">
                                    <button type="button" class="btn btn-sm btn-success w-100" id="kwSaveBtn<?= (int) $j ?>" onclick="kwSave(<?= (int) $j ?>)"><i class="fa-solid fa-floppy-disk"></i></button>
                                </div>
                            </div>
                            <small class="text-muted">ID sesi: huruf kecil, angka, <code>_</code> atau <code>-</code>. Simpan lalu scan QR.</small>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</main>

<!-- Modal QR -->
<div class="modal fade" id="kwQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0"><i class="fa-solid fa-qrcode me-1"></i> Scan QR &middot; <span id="kwQrJenis"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <div id="kwQrBox" class="d-inline-block p-2 bg-white border rounded"></div>
                <div class="mt-3 small" id="kwQrStatus">Memuat QR&hellip;</div>
                <div class="text-muted" style="font-size:11px">WhatsApp &rarr; Perangkat tertaut &rarr; Tautkan perangkat</div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    var kwBase = '<?= $waBase ?>';
    var kwJenisLabel = <?= json_encode($jenisList) ?>;
    var kwQrTimer = null;
    var kwQrJenis = 0;
    var kwQrLast = '';
    var kwQrStartedAt = 0;
    var kwQrLastReason = '';
    var kwResetShown = false;

    function kwEsc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function kwAlert(msg, type) {
        var cls = type === 'danger' ? 'alert-danger' : (type === 'warning' ? 'alert-warning' : 'alert-success');
        $('#kwAlert').html('<div class="alert ' + cls + ' py-2 small mb-2">' + kwEsc(msg) + '</div>');
        setTimeout(function() { $('#kwAlert').empty(); }, 6000);
    }

    function kwNotify(msg, type) {
        window.__kwFlash = { msg: msg, type: type || 'success' };
        kwAlert(msg, type);
    }

    function kwApi(path, opts) {
        opts = opts || {};
        opts.cache = 'no-store';
        return fetch(kwBase + 'Kasir_Wa/' + path, opts).then(function(r) {
            return r.json().catch(function() { return { ok: false, reason: 'Respons tidak valid' }; });
        });
    }

    function kwPost(path, data) {
        var body = new URLSearchParams(data || {});
        return kwApi(path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        });
    }

    function kwReload() {
        if (typeof content === 'function') { content(); } else { location.reload(); }
    }

    function kwSave(jenis) {
        var session = ($('#kwSession' + jenis).val() || '').trim().toLowerCase();
        var nama = ($('#kwNama' + jenis).val() || '').trim();
        if (!session) { kwAlert('ID sesi wajib diisi', 'warning'); return; }
        if (!/^[a-z0-9_-]{1,64}$/.test(session)) { kwAlert('ID sesi hanya huruf kecil, angka, _ atau - (maks 64)', 'warning'); return; }
        var btn = document.getElementById('kwSaveBtn' + jenis);
        btn.disabled = true;
        kwPost('save', { nama: nama, session: session, jenis: jenis }).then(function(res) {
            btn.disabled = false;
            if (res && res.ok) {
                if (res.sync && res.sync.ok === false) {
                    kwNotify((res.message || 'Sesi disimpan') + '. Sinkron gagal: ' + (res.sync.reason || ''), 'warning');
                } else {
                    kwNotify(res.message || 'Sesi disimpan', 'success');
                }
                kwReload();
            } else {
                kwAlert((res && (res.reason || res.error)) || 'Gagal menyimpan', 'danger');
            }
        }).catch(function() {
            btn.disabled = false;
            kwAlert('Gagal menghubungi server', 'danger');
        });
    }

    function kwSync(jenis) {
        kwPost('sync', { jenis: jenis }).then(function(res) {
            if (res && res.ok) { kwNotify('Sesi disinkronkan.', 'success'); }
            else { kwNotify((res && (res.reason || res.error)) || 'Gagal sync', 'danger'); }
            kwReload();
        });
    }

    function kwSetPrimary(jenis) {
        kwPost('set_primary', { jenis: jenis }).then(function(res) {
            if (res && res.ok) { kwNotify('Nomor utama toko diset.', 'success'); }
            else { kwNotify((res && (res.reason || res.error)) || 'Gagal set nomor utama', 'danger'); }
            kwReload();
        });
    }

    function kwRefresh() {
        kwApi('refresh').then(function(res) {
            if (res && res.ok) { kwNotify('Status diperbarui.', 'success'); }
            kwReload();
        }).catch(function() { kwReload(); });
    }

    function kwLogout(jenis) {
        if (!confirm('Logout nomor WhatsApp jenis "' + (kwJenisLabel[jenis] || jenis) + '"?')) { return; }
        kwPost('logout_session', { jenis: jenis }).then(function(res) {
            if (res && res.ok) { kwNotify('Sesi logout.', 'success'); }
            else { kwNotify((res && (res.reason || res.error)) || 'Gagal logout', 'danger'); }
            kwReload();
        });
    }

    function kwStopPoll() {
        if (kwQrTimer) { clearInterval(kwQrTimer); kwQrTimer = null; }
    }

    function kwRenderQr(text) {
        var box = document.getElementById('kwQrBox');
        if (!box || kwQrLast === text) { return; }
        kwQrLast = text;
        box.innerHTML = '';
        if (typeof QRCode === 'undefined') { $('#kwQrStatus').html('Library QR gagal dimuat.'); return; }
        new QRCode(box, { text: text, width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M });
    }

    function kwConnected(device) {
        kwStopPoll();
        $('#kwQrStatus').html('<span class="text-success fw-bold">Terhubung</span>' + (device ? ' &middot; ' + kwEsc(device) : ''));
    }

    function kwPollQr() {
        kwApi('qr/' + kwQrJenis).then(function(res) {
            if (res && res.ok && res.qr) {
                kwRenderQr(res.qr);
                $('#kwQrStatus').html('<span class="text-primary">QR siap. Scan dengan WhatsApp.</span>');
            } else if (res && res.connected) {
                kwConnected(res.device);
                kwReload();
            } else {
                var code = (res && res.http_code) ? res.http_code : 0;
                var reason = (res && (res.reason || res.message)) || '';
                if (reason) { kwQrLastReason = reason; }
                if (code && code !== 404) {
                    // Error yang tidak akan sembuh hanya dengan menunggu.
                    $('#kwQrStatus').html('<span class="text-danger">' + kwEsc(reason || ('Gagal (' + code + ')')) + '</span>');
                } else {
                    var secs = Math.round((Date.now() - kwQrStartedAt) / 1000);
                    var hint = '';
                    if (secs >= 45 && kwQrLastReason) {
                        hint = '<div class="text-muted mt-1" style="font-size:11px">' + kwEsc(kwQrLastReason) +
                            ' &middot; bila tetap tidak muncul, klik Reset sesi.</div>';
                    }
                    if (secs >= 25 && !kwResetShown) {
                        kwResetShown = true;
                        hint += '<div class="mt-2"><button type="button" class="btn btn-sm btn-outline-danger" onclick="kwResetQr()">' +
                            '<i class="fa-solid fa-rotate-left"></i> Reset sesi &amp; minta QR baru</button></div>';
                    }
                    $('#kwQrStatus').html('<span class="text-muted">Menunggu QR tersedia&hellip;</span> (' + secs + 's)' + hint);
                }
            }
        });
    }

    function kwOpenQr(jenis) {
        kwQrJenis = jenis;
        kwQrLast = '';
        kwQrLastReason = '';
        kwResetShown = false;
        kwQrStartedAt = Date.now();
        $('#kwQrJenis').text(kwJenisLabel[jenis] || jenis);
        $('#kwQrBox').empty();
        $('#kwQrStatus').text('Menyiapkan sesi WhatsApp…');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('kwQrModal')).show();
        kwStopPoll();
        // Kunci: buka/resume socket di server (POST /sessions) agar QR dihasilkan.
        // Tanpa ini, GET /qr hanya 404 selamanya bila sesi belum berjalan.
        kwPost('sync', { jenis: jenis }).then(function(res) {
            if (res && res.ok === false) {
                kwQrLastReason = res.reason || res.error || 'Gagal menyiapkan sesi';
                $('#kwQrStatus').html('<span class="text-danger">' + kwEsc(kwQrLastReason) + '</span>');
                return;
            }
            kwStartQrPoll();
        }).catch(function() {
            kwStartQrPoll();
        });
    }

    // Reset kredensial sesi (logout) lalu buka ulang socket agar WhatsApp
    // menerbitkan QR baru. Dipakai saat QR lama tidak kunjung muncul.
    function kwResetQr() {
        kwStopPoll();
        $('#kwQrStatus').html('<span class="text-muted">Mereset sesi WhatsApp&hellip;</span>');
        kwPost('logout_session', { jenis: kwQrJenis }).then(function() {
            return kwPost('sync', { jenis: kwQrJenis });
        }).then(function(res) {
            kwQrLast = '';
            kwQrLastReason = '';
            kwResetShown = false;
            kwQrStartedAt = Date.now();
            if (res && res.ok === false) {
                $('#kwQrStatus').html('<span class="text-danger">' + kwEsc(res.reason || 'Gagal reset sesi') + '</span>');
                return;
            }
            kwStartQrPoll();
        }).catch(function() {
            kwQrLast = '';
            kwResetShown = false;
            kwQrStartedAt = Date.now();
            kwStartQrPoll();
        });
    }

    function kwStartQrPoll() {
        if (kwQrTimer) { return; }
        kwPollQr();
        kwQrTimer = setInterval(kwPollQr, 2500);
    }

    $('#kwQrModal').on('hidden.bs.modal', function() { kwStopPoll(); });

    if (window.__kwFlash) {
        kwAlert(window.__kwFlash.msg, window.__kwFlash.type);
        window.__kwFlash = null;
    }
</script>
