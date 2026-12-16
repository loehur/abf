<?php
$waBase = PV::BASE_URL;
$tokoMap = [];
foreach (($data['toko'] ?? []) as $tid => $tk) {
    $tokoMap[(int) $tid] = $tk['nama_toko'] ?? '';
}
$jenisMap = [0 => '-', 1 => 'Umum', 2 => 'Rekanan', 3 => 'Online'];
?>
<main>
    <div class="container-xl px-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center my-2 gap-2">
            <div>
                <h5 class="mb-0"><i class="fa-brands fa-whatsapp text-success"></i> Orins Whatsapp</h5>
                <small class="text-muted">Sesi WhatsApp ORINS &middot; sinkron ke <?= htmlspecialchars($data['base']) ?></small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary" id="waHealthBadge">memeriksa&hellip;</span>
                <select id="waTestSession" class="form-select form-select-sm" style="width:auto" title="Nomor pengirim untuk test">
                    <?php if (empty($data['rows'])) { ?>
                        <option value="">(belum ada sesi)</option>
                    <?php } ?>
                    <?php foreach (($data['rows'] ?? []) as $r) { ?>
                        <option value="<?= htmlspecialchars((string) $r['session'], ENT_QUOTES) ?>"><?= htmlspecialchars(($r['nama'] ?? $r['session']) . ' · ' . $r['session']) ?></option>
                    <?php } ?>
                </select>
                <button type="button" class="btn btn-sm btn-outline-success" title="Kirim pesan test ke <?= htmlspecialchars($data['test_number']) ?>" onclick="waTestNumber()">
                    <i class="fa-solid fa-vial"></i> Test WA
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="waSyncAll()">
                    <i class="fa-solid fa-arrows-rotate"></i> Sync Semua
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="waRefresh()">
                    <i class="fa-solid fa-rotate"></i> Refresh
                </button>
            </div>
        </div>

        <?php if (empty($data['has_token'])) { ?>
            <div class="alert alert-warning py-2 small mb-2">
                Token WhatsApp server belum diatur. Tambahkan <code>WASERV_TOKEN</code> atau
                <code>PV::API_KEY['waserv']</code> di <code>app/Config/PV.php</code>, lalu deploy ulang.
            </div>
        <?php } ?>

        <div id="waAlert"></div>

        <div class="card shadow-sm mb-3">
            <div class="card-header py-2 fw-bold" id="waFormTitle">Tambah Sesi WhatsApp</div>
            <div class="card-body py-3">
                <input type="hidden" id="waId" value="0">
                <div class="row g-2">
                    <div class="col-12 col-md-3">
                        <label class="form-label small mb-1">Nama</label>
                        <input type="text" id="waNama" class="form-control form-control-sm" placeholder="mis: CS Jakarta">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label small mb-1">ID Sesi</label>
                        <input type="text" id="waSession" class="form-control form-control-sm" placeholder="mis: cs-jakarta" maxlength="64">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-1">Toko <span class="text-muted">(opsional)</span></label>
                        <select id="waToko" class="form-select form-select-sm">
                            <option value="0">- tidak dikaitkan -</option>
                            <?php foreach (($data['toko'] ?? []) as $tid => $tk) { ?>
                                <option value="<?= (int) $tid ?>"><?= htmlspecialchars($tk['nama_toko'] ?? '') ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-1">Jenis <span class="text-muted">(opsional)</span></label>
                        <select id="waJenis" class="form-select form-select-sm">
                            <option value="1">Umum</option>
                            <option value="2">Rekanan</option>
                            <option value="3">Online</option>
                        </select>
                    </div>
                </div>
                <div class="mt-2 d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-success" id="waSaveBtn" onclick="waSave()">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="waCancelBtn" onclick="waResetForm()">Batal</button>
                    <span class="text-muted small align-self-center">ID sesi: huruf kecil, angka, _ atau - (maks 64)</span>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header py-2 fw-bold d-flex justify-content-between align-items-center">
                <span>Daftar Sesi</span>
                <span class="badge bg-light text-dark" id="waCount"><?= count($data['rows']) ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>ID Sesi</th>
                            <th>Toko</th>
                            <th>Jenis</th>
                            <th>Perangkat</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data['rows'])) { ?>
                            <tr><td colspan="7" class="text-muted text-center py-3">Belum ada sesi WhatsApp. Tambahkan di atas.</td></tr>
                        <?php } ?>
                        <?php foreach ($data['rows'] as $rid => $r) {
                            $connected = (int) ($r['connected'] ?? 0) === 1;
                            $status = (string) ($r['status'] ?? '');
                            $badgeCls = $connected ? 'success' : ($status === 'NOT_SYNCED' ? 'secondary' : 'danger');
                            $badgeTxt = $connected ? 'terhubung' : ($status !== '' ? strtolower($status) : 'terputus');
                            $sess = (string) $r['session'];
                        ?>
                            <tr data-wa-session="<?= htmlspecialchars($sess, ENT_QUOTES) ?>">
                                <td class="fw-bold"><?= htmlspecialchars($r['nama'] ?? $sess) ?> <?= ((int) ($r['is_primary'] ?? 0) === 1) ? '<span class="badge bg-warning text-dark">Utama</span>' : '' ?></td>
                                <td><?= htmlspecialchars($sess) ?></td>
                                <td><?= (($t = (int) ($r['id_toko'] ?? 0)) > 0 && isset($tokoMap[$t])) ? htmlspecialchars($tokoMap[$t]) : '<span class="text-muted">-</span>' ?></td>
                                <td><?= htmlspecialchars($jenisMap[(int) ($r['jenis'] ?? 0)] ?? '-') ?></td>
                                <td class="text-truncate wa-device" style="max-width:160px"><?= (!empty($r['device']) ? htmlspecialchars($r['device']) : '<span class="text-muted">-</span>') ?></td>
                                <td class="wa-status"><span class="badge bg-<?= $badgeCls ?>"><?= htmlspecialchars($badgeTxt) ?></span></td>
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-outline-primary" onclick="waOpenQr('<?= htmlspecialchars($sess, ENT_QUOTES) ?>')"><i class="fa-solid fa-qrcode"></i></button>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="waSync(<?= (int) $rid ?>)"><i class="fa-solid fa-arrows-rotate"></i></button>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="waGroups('<?= htmlspecialchars($sess, ENT_QUOTES) ?>')"><i class="fa-solid fa-users"></i></button>
                                    <?php if ((int) ($r['id_toko'] ?? 0) > 0 && (int) ($r['is_primary'] ?? 0) !== 1) { ?>
                                        <button class="btn btn-sm btn-outline-warning" onclick="waSetPrimary(<?= (int) $rid ?>)" title="Jadikan nomor utama toko"><i class="fa-solid fa-star"></i></button>
                                    <?php } ?>
                                    <button class="btn btn-sm btn-outline-dark" onclick="waEdit(<?= (int) $rid ?>, '<?= htmlspecialchars(addslashes($r['nama'] ?? ''), ENT_QUOTES) ?>', '<?= htmlspecialchars($sess, ENT_QUOTES) ?>', <?= (int) ($r['id_toko'] ?? 0) ?>, <?= (int) ($r['jenis'] ?? 0) ?>)"><i class="fa-solid fa-pen"></i></button>
                                    <button class="btn btn-sm btn-outline-warning" onclick="waLogout('<?= htmlspecialchars($sess, ENT_QUOTES) ?>')"><i class="fa-solid fa-power-off"></i></button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="waRemove(<?= (int) $rid ?>, '<?= htmlspecialchars($sess, ENT_QUOTES) ?>')"><i class="fa-solid fa-trash"></i></button>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal QR -->
<div class="modal fade" id="waQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0"><i class="fa-solid fa-qrcode me-1"></i> Scan QR &middot; <span id="waQrSession"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <div id="waQrBox" class="d-inline-block p-2 bg-white border rounded"></div>
                <div class="mt-3 small" id="waQrStatus">Memuat QR&hellip;</div>
                <div class="text-muted" style="font-size:11px">WhatsApp &rarr; Perangkat tertaut &rarr; Tautkan perangkat</div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Grup -->
<div class="modal fade" id="waGroupsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0"><i class="fa-solid fa-users me-1"></i> Grup &middot; <span id="waGroupsSession"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="waGroupsBody"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    var waBase = '<?= $waBase ?>';
    var waTestTo = '<?= htmlspecialchars($data['test_number'], ENT_QUOTES) ?>';
    var waQrTimer = null;
    var waQrSession = '';
    var waQrLast = '';

    function waEsc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function waAlert(msg, type) {
        var cls = type === 'danger' ? 'alert-danger' : (type === 'warning' ? 'alert-warning' : 'alert-success');
        $('#waAlert').html('<div class="alert ' + cls + ' py-2 small mb-2">' + waEsc(msg) + '</div>');
        setTimeout(function() { $('#waAlert').empty(); }, 6000);
    }

    // Pesan yang bertahan setelah reload konten (#content di-render ulang).
    function waNotify(msg, type) {
        window.__waFlash = { msg: msg, type: type || 'success' };
        waAlert(msg, type);
    }

    function waApi(path, opts) {
        opts = opts || {};
        opts.cache = 'no-store';
        return fetch(waBase + 'Orins_Waserver/' + path, opts).then(function(r) {
            return r.json().catch(function() { return { ok: false, reason: 'Respons tidak valid' }; });
        });
    }

    function waPost(path, data) {
        var body = new URLSearchParams(data || {});
        return waApi(path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        });
    }

    // Muat ulang konten halaman (server-render tabel terbaru).
    function waReload() {
        if (typeof content === 'function') {
            content();
        } else {
            location.reload();
        }
    }

    // Tarik status/device terbaru dari service lalu render ulang.
    function waRefresh() {
        waApi('refresh').then(function(res) {
            if (res && res.ok) {
                waNotify('Status diperbarui.', 'success');
            }
            waReload();
        }).catch(function() {
            waReload();
        });
    }

    function waResetForm() {
        $('#waId').val('0');
        $('#waNama').val('');
        $('#waSession').val('').prop('readonly', false).removeClass('bg-light');
        $('#waToko').val('0');
        $('#waJenis').val('0');
        $('#waFormTitle').text('Tambah Sesi WhatsApp');
        $('#waCancelBtn').addClass('d-none');
    }

    function waEdit(id, nama, session, idToko, jenis) {
        $('#waId').val(id);
        $('#waNama').val(nama);
        $('#waSession').val(session).prop('readonly', true).addClass('bg-light');
        $('#waToko').val(String(idToko || 0));
        $('#waJenis').val(String(jenis || 0));
        $('#waFormTitle').text('Edit Sesi WhatsApp');
        $('#waCancelBtn').removeClass('d-none');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function waSave() {
        var session = ($('#waSession').val() || '').trim().toLowerCase();
        var nama = ($('#waNama').val() || '').trim();
        if (!session) {
            waAlert('ID sesi wajib diisi', 'warning');
            return;
        }
        if (!/^[a-z0-9_-]{1,64}$/.test(session)) {
            waAlert('ID sesi hanya huruf kecil, angka, _ atau - (maks 64)', 'warning');
            return;
        }
        var btn = document.getElementById('waSaveBtn');
        btn.disabled = true;
        waPost('save', {
            id: $('#waId').val(),
            nama: nama,
            session: session,
            id_toko: $('#waToko').val(),
            jenis: $('#waJenis').val()
        }).then(function(res) {
            btn.disabled = false;
            if (res && res.ok) {
                waResetForm();
                if (res.sync && res.sync.ok === false) {
                    waNotify((res.message || 'Sesi disimpan') + '. Sinkron gagal: ' + (res.sync.reason || ''), 'warning');
                } else {
                    waNotify(res.message || 'Sesi disimpan', 'success');
                }
                waReload();
            } else {
                waAlert((res && (res.reason || res.error)) || 'Gagal menyimpan sesi', 'danger');
            }
        }).catch(function() {
            btn.disabled = false;
            waAlert('Gagal menghubungi server', 'danger');
        });
    }

    function waSync(id) {
        waPost('sync', { id: id }).then(function(res) {
            if (res && res.ok) {
                waNotify('Sesi disinkronkan.', 'success');
            } else {
                waNotify((res && (res.reason || res.error)) || 'Gagal sync sesi', 'danger');
            }
            waReload();
        });
    }

    function waSetPrimary(id) {
        waPost('set_primary', { id: id }).then(function(res) {
            if (res && res.ok) {
                waNotify('Nomor utama toko diset.', 'success');
            } else {
                waNotify((res && (res.reason || res.error)) || 'Gagal set nomor utama', 'danger');
            }
            waReload();
        });
    }

    function waSyncAll() {
        waPost('sync', {}).then(function(res) {
            if (res && res.ok) {
                waNotify('Sync selesai. ' + ((res.result && res.result.matched) || 0) + ' sesi terhubung.', 'success');
            } else {
                waNotify((res && (res.reason || res.error)) || 'Gagal sync', 'danger');
            }
            waReload();
        }).catch(function() {
            waAlert('Gagal menghubungi server', 'danger');
        });
    }

    function waRemove(id, session) {
        if (!confirm('Hapus sesi "' + session + '"? Sesi akan diputus di server WhatsApp.')) {
            return;
        }
        waPost('remove', { id: id }).then(function(res) {
            if (res && res.ok) {
                if (res.remote && res.remote.ok === false) {
                    waNotify('Sesi "' + session + '" dihapus di ORINS, tapi gagal di server: ' + (res.remote.reason || ''), 'warning');
                } else {
                    waNotify('Sesi "' + session + '" dihapus.', 'success');
                }
            } else {
                waNotify((res && (res.reason || res.error)) || 'Gagal menghapus sesi', 'danger');
            }
            waReload();
        });
    }

    function waLogout(session) {
        if (!confirm('Logout sesi "' + session + '"? Nomor akan terputus dan perlu scan QR ulang.')) {
            return;
        }
        waPost('logout_session', { session: session }).then(function(res) {
            if (res && res.ok) {
                waNotify('Sesi "' + session + '" logout.', 'success');
            } else {
                waNotify((res && (res.reason || res.error)) || 'Gagal logout sesi', 'danger');
            }
            waReload();
        });
    }

    // ------------------------------------------------------------- QR

    function waStopQrPoll() {
        if (waQrTimer) {
            clearInterval(waQrTimer);
            waQrTimer = null;
        }
        if (window.__waHealthTimer) {
            clearInterval(window.__waHealthTimer);
            window.__waHealthTimer = null;
        }
    }

    function waRenderQr(text) {
        var box = document.getElementById('waQrBox');
        if (!box || waQrLast === text) {
            return;
        }
        waQrLast = text;
        box.innerHTML = '';
        if (typeof QRCode === 'undefined') {
            $('#waQrStatus').html('Library QR gagal dimuat.');
            return;
        }
        new QRCode(box, { text: text, width: 240, height: 240, correctLevel: QRCode.CorrectLevel.M });
    }

    function waQrConnected(device) {
        waStopQrPoll();
        $('#waQrStatus').html('<span class="text-success fw-bold">Terhubung</span>' + (device ? ' &middot; ' + waEsc(device) : ''));
    }

    function waPollQr() {
        if (!waQrSession) { return; }
        waApi('qr/' + encodeURIComponent(waQrSession)).then(function(res) {
            if (res && res.ok && res.qr) {
                waRenderQr(res.qr);
                $('#waQrStatus').html('<span class="text-primary">QR siap. Scan dengan WhatsApp.</span>');
            } else if (res && res.connected) {
                waQrConnected(res.device);
            } else {
                $('#waQrStatus').html('<span class="text-muted">Menunggu QR tersedia&hellip;</span>');
            }
        });
    }

    function waOpenQr(session) {
        waQrSession = session;
        waQrLast = '';
        $('#waQrSession').text(session);
        $('#waQrBox').empty();
        $('#waQrStatus').text('Memuat QR…');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('waQrModal')).show();

        waStopQrPoll();
        waPollQr();
        waQrTimer = setInterval(waPollQr, 2500);

        window.__waHealthTimer = setInterval(function() {
            waApi('health/' + encodeURIComponent(waQrSession)).then(function(res) {
                var wa = res && res.whatsapp;
                if (wa && wa.connected) {
                    waQrConnected(res.device);
                    waReload();
                }
            });
        }, 3000);
    }

    function waGroups(session) {
        $('#waGroupsSession').text(session);
        $('#waGroupsBody').html('<div class="text-muted small">Memuat grup&hellip;</div>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('waGroupsModal')).show();
        waApi('groups/' + encodeURIComponent(session)).then(function(res) {
            if (!res || !res.ok) {
                $('#waGroupsBody').html('<div class="text-danger small">' + waEsc((res && (res.reason || res.error)) || 'Gagal memuat grup') + '</div>');
                return;
            }
            var groups = res.groups || [];
            if (!groups.length) {
                $('#waGroupsBody').html('<div class="text-muted small">Tidak ada grup.</div>');
                return;
            }
            var html = '<div class="list-group list-group-flush">';
            groups.forEach(function(g) {
                var name = g.name || g.subject || g.id || '';
                var jid = g.id || g.jid || '';
                html += '<div class="list-group-item px-0 small d-flex align-items-center gap-2">' +
                    '<span class="text-truncate flex-grow-1" title="' + waEsc(name) + '">' + waEsc(name) + '</span>' +
                    '<span class="text-muted d-none d-md-inline" style="font-size:11px">' + waEsc(jid) + '</span>' +
                    '<span class="wa-test-status" style="font-size:11px"></span>' +
                    '<button type="button" class="btn btn-sm btn-outline-success text-nowrap" onclick="waTestGroup(this, \'' + waEsc(session) + '\', \'' + waEsc(jid) + '\')"><i class="fa-solid fa-paper-plane"></i> Test</button>' +
                    '</div>';
            });
            html += '</div>';
            $('#waGroupsBody').html(html);
        });
    }

    // Kirim pesan test ke grup memakai jalur yang sama dengan pengiriman real.
    function waTestGroup(btn, session, jid) {
        var msg = prompt('Pesan test ke grup ini:', 'Tes koneksi WhatsApp ORINS.');
        if (msg === null) {
            return;
        }
        msg = String(msg).trim();
        if (msg === '') {
            return;
        }

        var row = btn.closest('.list-group-item');
        var status = row ? row.querySelector('.wa-test-status') : null;
        btn.disabled = true;
        if (status) {
            status.innerHTML = '<span class="text-muted">mengirim…</span>';
        }

        waPost('send_message', { session: session, target: jid, message: msg }).then(function(res) {
            btn.disabled = false;
            if (res && res.ok) {
                if (status) { status.innerHTML = '<span class="text-success">terkirim \u2713</span>'; }
            } else {
                if (status) { status.innerHTML = '<span class="text-danger">gagal: ' + waEsc((res && (res.reason || res.error)) || 'error') + '</span>'; }
            }
        }).catch(function() {
            btn.disabled = false;
            if (status) { status.innerHTML = '<span class="text-danger">gagal menghubungi server</span>'; }
        });
    }

    // Kirim pesan test ke nomor tetap (PV::WASERV_TEST_NUMBER) dari sesi yang dipilih
    function waTestNumber() {
        var session = ($('#waTestSession').val() || '').trim();
        if (!session) {
            waAlert('Belum ada sesi pengirim. Tambahkan sesi dulu.', 'warning');
            return;
        }
        if (!confirm('Kirim pesan test ke nomor ' + waTestTo + ' dari sesi "' + session + '"?')) {
            return;
        }
        waAlert('Mengirim pesan test…', 'success');
        waPost('send_test', { session: session }).then(function(res) {
            if (res && res.ok) {
                waAlert('Test terkirim ke ' + (res.number || waTestTo) + ' (sesi ' + (res.session || session) + ').', 'success');
            } else {
                waAlert('Gagal test: ' + ((res && (res.reason || res.error)) || 'error'), 'danger');
            }
        }).catch(function() {
            waAlert('Gagal menghubungi server', 'danger');
        });
    }

    $('#waQrModal').on('hidden.bs.modal', function() {
        waStopQrPoll();
        waQrSession = '';
    });

    $('#waSession, #waNama').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            waSave();
        }
    });

    // Tampilkan pesan yang tersimpan sebelum reload konten
    if (window.__waFlash) {
        waAlert(window.__waFlash.msg, window.__waFlash.type);
        window.__waFlash = null;
    }

    // Badge kesehatan service
    waApi('health').then(function(res) {
        var badge = document.getElementById('waHealthBadge');
        if (res && res.ok) {
            badge.className = 'badge bg-success';
            badge.textContent = 'online';
        } else {
            badge.className = 'badge bg-danger';
            badge.textContent = 'offline';
        }
    });
</script>
