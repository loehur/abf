<main>
    <header class="page-header page-header-dark bg-gradient-primary-to-secondary pb-10">
        <div class="container-xl px-4">
            <div class="page-header-content pt-4">
                <div class="row align-items-center justify-content-between">
                    <div class="col-auto mt-4">
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- Main page content-->
    <div class="container-xl px-4">
        <div class="card mt-n10" style="max-width: 900px;">
            <div class="card-header">Daftar Toko</div>
            <div class="card-body">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Toko</th>
                            <th class="text-center">Aktif</th>
                            <th class="text-center">Tagihan Afiliasi</th>
                            <th class="text-center">Produksi</th>
                            <th>Created</th>
                            <th>Syncthing</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <?php
                    foreach ($data['toko'] as $a) {
                        $cfg = $data['drive'][$a['id_toko']] ?? null;
                        $url = $cfg['syncthing_url'] ?? '';
                        $key = $cfg['syncthing_api_key'] ?? ''; ?>
                        <tr>
                            <td>
                                <?= $a['id_toko'] ?>
                            </td>
                            <td>
                                <?= $a['nama_toko'] ?>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block m-0">
                                    <input class="form-check-input enToggle" type="checkbox" role="switch" data-id="<?= $a['id_toko'] ?>" <?= ((int) ($a['en'] ?? 0)) === 1 ? 'checked' : '' ?>>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block m-0">
                                    <input class="form-check-input tagihanToggle" type="checkbox" role="switch" data-id="<?= $a['id_toko'] ?>" <?= ((int) ($a['tagihan_afiliasi'] ?? 0)) === 1 ? 'checked' : '' ?>>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block m-0">
                                    <input class="form-check-input produksiToggle" type="checkbox" role="switch" data-id="<?= $a['id_toko'] ?>" <?= ((int) ($a['produksi'] ?? 0)) === 1 ? 'checked' : '' ?>>
                                </div>
                            </td>
                            <td>
                                <?= substr($a['insertTime'], 0, 10) ?>
                            </td>
                            <td>
                                <?php if ($url <> '') { ?>
                                    <span class="text-success"><i class="fa-solid fa-circle-check"></i></span>
                                    <small class="text-muted"><?= htmlspecialchars($url) ?></small>
                                <?php } else { ?>
                                    <span class="badge bg-secondary-soft text-secondary">Belum diatur</span>
                                <?php } ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary btnDrive" data-id="<?= $a['id_toko'] ?>" data-nama="<?= htmlspecialchars($a['nama_toko']) ?>" data-url="<?= htmlspecialchars($url) ?>" data-key="<?= htmlspecialchars($key) ?>" data-bs-toggle="modal" data-bs-target="#modalDrive">
                                    <i class="fa-solid fa-gear"></i> Atur
                                </button>
                            </td>
                        </tr>
                    <?php }
                    ?>
                </table>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="modalDrive" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Pengaturan Syncthing</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formDrive">
                <div class="modal-body">
                    <input type="hidden" name="id_toko" id="driveIdToko">
                    <div class="mb-2">
                        <label class="form-label small">Toko</label>
                        <input type="text" class="form-control form-control-sm" id="driveNama" readonly>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">URL Syncthing</label>
                        <input type="text" class="form-control form-control-sm" name="syncthing_url" id="driveUrl" placeholder="http://192.168.1.10:8384">
                        <div class="form-text">Alamat web GUI Syncthing, tanpa trailing slash.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">API Key</label>
                        <input type="text" class="form-control form-control-sm" name="syncthing_api_key" id="driveKey" placeholder="API key Syncthing">
                        <div class="form-text">Syncthing &rarr; Actions &rarr; Settings &rarr; API Key.</div>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="driveTest"><i class="fa-solid fa-plug"></i> Tes Koneksi</button>
                        <small id="driveTestResult"></small>
                    </div>
                    <div>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(".enToggle").on("change", function() {
        var el = $(this);
        var id = el.data('id');
        var en = el.is(':checked') ? 1 : 0;
        el.prop('disabled', true);
        $.ajax({
            url: '<?= PV::BASE_URL ?>Toko_Daftar/toggle_en',
            data: { id_toko: id, en: en },
            type: "POST",
            success: function(res) {
                el.prop('disabled', false);
                if (res != 0) {
                    alert(res);
                    el.prop('checked', !en);
                }
            },
            error: function() {
                el.prop('disabled', false);
                el.prop('checked', !en);
            }
        });
    });

    $(".tagihanToggle").on("change", function() {
        var el = $(this);
        var id = el.data('id');
        var val = el.is(':checked') ? 1 : 0;
        el.prop('disabled', true);
        $.ajax({
            url: '<?= PV::BASE_URL ?>Toko_Daftar/toggle_tagihan_afiliasi',
            data: { id_toko: id, tagihan_afiliasi: val },
            type: "POST",
            success: function(res) {
                el.prop('disabled', false);
                if (res != 0) {
                    alert(res);
                    el.prop('checked', !val);
                }
            },
            error: function() {
                el.prop('disabled', false);
                el.prop('checked', !val);
            }
        });
    });

    $(".produksiToggle").on("change", function() {
        var el = $(this);
        var id = el.data('id');
        var val = el.is(':checked') ? 1 : 0;
        el.prop('disabled', true);
        $.ajax({
            url: '<?= PV::BASE_URL ?>Toko_Daftar/toggle_produksi',
            data: { id_toko: id, produksi: val },
            type: "POST",
            success: function(res) {
                el.prop('disabled', false);
                if (res != 0) {
                    alert(res);
                    el.prop('checked', !val);
                }
            },
            error: function() {
                el.prop('disabled', false);
                el.prop('checked', !val);
            }
        });
    });

    $(".btnDrive").click(function() {
        $("#driveIdToko").val($(this).attr("data-id"));
        $("#driveNama").val($(this).attr("data-nama"));
        $("#driveUrl").val($(this).attr("data-url"));
        $("#driveKey").val($(this).attr("data-key"));
        $("#driveTestResult").removeClass().text("");
    });

    $("#driveTest").click(function() {
        var $r = $("#driveTestResult");
        $r.removeClass("text-success text-danger").addClass("text-muted").text("Menguji…");
        $.ajax({
            url: '<?= PV::BASE_URL ?>Toko_Daftar/test_drive',
            data: {
                syncthing_url: $("#driveUrl").val(),
                syncthing_api_key: $("#driveKey").val()
            },
            type: "POST",
            dataType: "json",
            success: function(res) {
                if (res && res.ok) {
                    $r.removeClass().addClass("text-success").text("OK • " + (res.version || '') + " • " + ((res.myID || '').substring(0, 7)));
                } else {
                    $r.removeClass().addClass("text-danger").text((res && res.message) ? res.message : 'Gagal terhubung');
                }
            },
            error: function() {
                $r.removeClass().addClass("text-danger").text("Gagal menghubungi server Orins");
            }
        });
    });

    $("#formDrive").on("submit", function(e) {
        e.preventDefault();
        $.ajax({
            url: '<?= PV::BASE_URL ?>Toko_Daftar/save_drive',
            data: $(this).serialize(),
            type: "POST",
            success: function(res) {
                if (res == 0) {
                    var modal = document.getElementById('modalDrive');
                    if (modal && typeof bootstrap !== 'undefined') {
                        var inst = bootstrap.Modal.getInstance(modal);
                        if (inst) {
                            inst.hide();
                        }
                    }
                    content();
                } else {
                    alert(res);
                }
            }
        });
    });
</script>
