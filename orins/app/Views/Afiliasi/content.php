<main>
    <?php if (count($data['kas']) > 0) { ?>
        <div class="p-2 ms-3 mt-3 me-3 bg-white">
            <div class="row">
                <div class="col">
                    <div class="row border-bottom">
                        <div class="col">
                            <span><b>Afiliasi (C)</b></span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between py-1" style="position:sticky;top:calc(3.625rem + 0.5rem);z-index:1030;background:#fff;margin-top:0.5rem;">
                        <small class="text-muted">Total terpilih: <b id="afTotal" class="text-success">Rp0</b></small>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" id="afReset" class="btn btn-sm btn-outline-secondary py-0">Reset</button>
                            <button type="button" id="afVerify" class="btn btn-sm btn-success py-0" disabled>
                                <i class="fa-solid fa-check-to-slot"></i> Verify Terpilih
                            </button>
                        </div>
                    </div>
                    <small>
                        <table class="table table-sm table-hover mt-1 align-middle">
                            <thead>
                                <tr class="text-muted">
                                    <th style="width:28px;"><input type="checkbox" id="afCheckAll" class="form-check-input mt-0"></th>
                                    <th>Tanggal</th>
                                    <th>#</th>
                                    <th class="text-end">Jumlah</th>
                                    <th>Catatan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $afGroups = [];
                                $afOrder = [];
                                foreach ($data['kas'] as $a) {
                                    $rt = (string) $a['ref_transaksi'];
                                    if (!isset($afGroups[$rt])) {
                                        $afGroups[$rt] = [];
                                        $afOrder[] = $rt;
                                    }
                                    $afGroups[$rt][] = $a;
                                }

                                $afPalette = ['#eef6ff', '#fff4e6', '#eafaf1', '#fdeefb', '#f2f0ff', '#e9f7f7'];
                                $afColorIdx = 0;

                                foreach ($afOrder as $rt) {
                                    $items = $afGroups[$rt];
                                    $multi = count($items) > 1;
                                    $rowColor = '';
                                    if ($multi) {
                                        $rowColor = $afPalette[$afColorIdx % count($afPalette)];
                                        $afColorIdx++;
                                    }

                                    foreach ($items as $a) {
                                        $id = $a['id_kas'];
                                        $client = $a['id_client'];
                                        $jumlah = $a['jumlah'];

                                        $pelanggan = isset($data['pelanggan'][$client]['nama'])
                                            ? $data['pelanggan'][$client]['nama']
                                            : "Non";
                                ?>
                                    <tr<?= $multi ? ' style="background-color:' . $rowColor . ';"' : '' ?>>
                                        <td class="py-1">
                                            <input type="checkbox" class="form-check-input mt-0 af-chk" value="<?= $id ?>" data-total="<?= (float)$jumlah ?>" data-pelanggan="<?= htmlspecialchars($pelanggan) ?>" data-note="<?= htmlspecialchars($a['note']) ?>">
                                        </td>
                                        <td class="py-1"><?= date('d/m/y', strtotime($a['insertTime'])) ?></td>
                                        <td class="py-1">
                                            <span style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#modalCek" data-pelanggan="<?= $client ?>" class="cekTrx" data-ref="<?= $a['ref_transaksi'] ?>">#<?= $id ?></span>
                                        </td>
                                        <td align="right" class="py-1">Rp<?= number_format($jumlah) ?></td>
                                        <td class="py-1"><?= $a['note'] ?></td>
                                        <td align="right" class="py-1 pe-0">
                                            <button type="button" data-id="<?= $id ?>" data-amount="<?= (float)$jumlah ?>" title="Reject" class="af-reject btn btn-sm btn-outline-danger border-0 py-0"><i class="fa-solid fa-circle-xmark"></i></button>
                                        </td>
                                    </tr>
                                <?php
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </small>
                </div>
            </div>
        </div>
    <?php } ?>

    <div class="p-2 ms-3 mt-3 me-3 bg-white">
        <div class="row">
            <div class="col">
                <div class="row border-bottom">
                    <div class="col ms-2">
                        <span><b>Terkonfirmasi</b></span> <small>(Last 20)</small>
                    </div>
                </div>
                <small>
                    <table class="table table-sm table-hover mt-1 align-middle">
                        <thead>
                            <tr class="text-muted">
                                <th>Tanggal</th>
                                <th>#</th>
                                <th class="text-end">Jumlah</th>
                                <th>Catatan</th>
                                <th class="text-end">Updated</th>
                                <th class="text-end">Re-Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($data['kas_done'] as $a) {
                                $id = $a['id_kas'];
                                $client = $a['id_client'];
                                $jumlah = $a['jumlah'];
                                $ref = $a['ref_transaksi'];
                                $tuntas = (int)($data['ref'][$ref]['tuntas'] ?? 0);
                            ?>
                                <tr>
                                    <td class="py-1"><?= date('d/m/y', strtotime($a['insertTime'])) ?></td>
                                    <td class="py-1">
                                        <span style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#modalCek" data-pelanggan="<?= $client ?>" class="cekTrx" data-ref="<?= $a['ref_transaksi'] ?>">#<?= $id ?></span>
                                    </td>
                                    <td align="right" class="py-1">Rp<?= number_format($jumlah) ?></td>
                                    <td class="py-1"><?= $a['note'] ?></td>
                                    <td class="text-end py-1">
                                        <?php
                                        switch ($a['status_mutasi']) {
                                            case 1:
                                                echo '<span class="text-success"><i class="fa-solid fa-check-to-slot"></i> Verified</span>';
                                                break;
                                            default:
                                                echo '<span class="text-danger"><i class="fa-solid fa-xmark"></i> Rejected</span>';
                                                break;
                                        }
                                        ?>
                                    </td>
                                    <?php if ($tuntas == 0) {
                                        switch ($a['status_mutasi']) {
                                            case 1: ?>
                                                <td align="right" class="py-1 pe-0">
                                                    <button type="button" data-id="<?= $id ?>" data-amount="<?= (float)$jumlah ?>" title="Reject" class="af-reject btn btn-sm btn-outline-secondary px-2 py-0 border-0"><i class="fa-solid fa-circle-xmark"></i></button>
                                                    <br>
                                                    <small><span class="pe-2"><?= $a['note_office'] ?></span></small>
                                                </td>
                                            <?php break;
                                            default: ?>
                                                <td align="right" class="py-1 pe-0">
                                                    <button type="button" data-id="<?= $id ?>" class="af-verify btn btn-sm btn-outline-secondary px-2 py-0 border-0">Verify</button>
                                                    <br>
                                                    <small><span class="pe-2"><?= $a['note_batal'] ?></span></small>
                                                </td>
                                        <?php break;
                                        }
                                    } else {
                                        switch ($a['status_mutasi']) {
                                            case 1: ?>
                                                <td align="right" class="text-secondary py-1 pe-0">
                                                    <small><span class="pe-2">Complete<br><?= $a['note_office'] ?></span></small>
                                                </td>
                                            <?php break;
                                            default: ?>
                                                <td align="right" class="text-secondary py-1 pe-0">
                                                    <small><span class="pe-2">Complete<br><?= $a['note_batal'] ?></span></small>
                                                </td>
                                    <?php break;
                                        }
                                    } ?>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </small>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="afVerifyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title">Konfirmasi Verify</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="max-height:60vh;overflow:auto;">
                <table class="table table-sm text-sm mb-0">
                    <thead>
                        <tr class="text-muted">
                            <th>Pelanggan</th>
                            <th>Catatan</th>
                            <th class="text-end">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody id="afVerifyList"></tbody>
                </table>
            </div>
            <div class="modal-footer justify-content-between py-1">
                <div>Total: <b id="afVerifyTotal" class="text-success">Rp0</b></div>
                <div>
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-sm btn-success" id="afVerifyConfirm">Verify</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="afRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title">Konfirmasi Reject</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">Transaksi <b id="afRjId">#</b> sebesar <b>Rp<span id="afRjAmount">0</span></b></div>
                <label class="form-label mb-1 text-sm">Catatan / Alasan</label>
                <textarea id="afRjNote" class="form-control form-control-sm" rows="2" placeholder="Catatan (opsional)"></textarea>
            </div>
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-sm btn-danger" id="afRjConfirm">Reject</button>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="modalCek" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" id="cekOrder"></div>
    </div>
</div>

<script>
    var afBase = "<?= PV::BASE_URL . $data['_c'] ?>";
    var afRejectId = null;

    function showToast(message, type) {
        type = type || 'danger';
        var bg = {
            success: 'bg-success',
            danger: 'bg-danger',
            warning: 'bg-warning',
            info: 'bg-info'
        }[type] || 'bg-danger';
        var darkText = (type === 'warning' || type === 'info');
        var container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container position-fixed top-0 end-0 p-3';
            container.style.zIndex = 9999;
            document.body.appendChild(container);
        }
        var el = document.createElement('div');
        el.className = 'toast align-items-center border-0 shadow ' + bg + (darkText ? ' text-dark' : ' text-white');
        el.setAttribute('role', 'alert');
        var body = document.createElement('div');
        body.className = 'toast-body';
        body.textContent = message;
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close me-2 m-auto' + (darkText ? '' : ' btn-close-white');
        close.setAttribute('data-bs-dismiss', 'toast');
        var flex = document.createElement('div');
        flex.className = 'd-flex';
        flex.appendChild(body);
        flex.appendChild(close);
        el.appendChild(flex);
        container.appendChild(el);
        var toast = new bootstrap.Toast(el, { delay: 4500 });
        el.addEventListener('hidden.bs.toast', function() {
            el.remove();
        });
        toast.show();
    }

    function afFmt(n) {
        n = parseFloat(n) || 0;
        return n.toLocaleString('id-ID');
    }

    function afRecalc() {
        var total = 0;
        var n = 0;
        $('input.af-chk:checked').each(function() {
            total += parseFloat($(this).attr('data-total')) || 0;
            n += 1;
        });
        $('#afTotal').text('Rp' + afFmt(total));
        $('#afVerify').prop('disabled', n === 0);
    }

    function afEsc(s) {
        return $('<div>').text(s == null ? '' : s).html();
    }

    function afShowReject() {
        var el = document.getElementById('afRejectModal');
        if (!el || typeof bootstrap === 'undefined') {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(el).show();
    }

    function afHideReject() {
        var el = document.getElementById('afRejectModal');
        if (!el || typeof bootstrap === 'undefined') {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(el).hide();
    }

    function afShowVerify() {
        var el = document.getElementById('afVerifyModal');
        if (!el || typeof bootstrap === 'undefined') {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(el).show();
    }

    function afHideVerify() {
        var el = document.getElementById('afVerifyModal');
        if (!el || typeof bootstrap === 'undefined') {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(el).hide();
    }

    $('#afCheckAll').on('change', function() {
        $('input.af-chk').prop('checked', $(this).prop('checked'));
        afRecalc();
    });

    $('input.af-chk').on('change', afRecalc);

    var afVerifyIds = [];

    $('#afReset').on('click', function() {
        $('#afCheckAll').prop('checked', false);
        $('input.af-chk').prop('checked', false);
        afRecalc();
    });

    $('#afVerify').on('click', function() {
        afVerifyIds = [];
        var rows = '';
        var total = 0;

        $('input.af-chk:checked').each(function() {
            var amt = parseFloat($(this).attr('data-total')) || 0;
            afVerifyIds.push(this.value);
            total += amt;
            rows += '<tr>' +
                '<td>' + afEsc($(this).attr('data-pelanggan')) + '</td>' +
                '<td>' + afEsc($(this).attr('data-note')) + '</td>' +
                '<td class="text-end">Rp' + afFmt(amt) + '</td>' +
                '</tr>';
        });

        if (afVerifyIds.length === 0) {
            showToast('Pilih transaksi yang ingin diverifikasi.', 'warning');
            return;
        }

        $('#afVerifyList').html(rows);
        $('#afVerifyTotal').text('Rp' + afFmt(total));
        afShowVerify();
    });

    $('#afVerifyConfirm').on('click', function() {
        if (afVerifyIds.length === 0) {
            return;
        }

        $.ajax({
            url: afBase + '/verifyChecked',
            data: {
                ids: afVerifyIds
            },
            type: "POST",
            success: function(result) {
                if (result == 0) {
                    afHideVerify();
                    if (typeof window.cleanupBootstrapModals === 'function') {
                        window.cleanupBootstrapModals();
                    }
                    content();
                } else {
                    showToast(result, 'danger');
                }
            },
        });
    });

    $('button.af-reject').on('click', function() {
        afRejectId = $(this).attr('data-id');
        $('#afRjId').text('#' + afRejectId);
        $('#afRjAmount').text(afFmt($(this).attr('data-amount')));
        $('#afRjNote').val('');
        afShowReject();
    });

    $('#afRjConfirm').on('click', function() {
        if (afRejectId === null) {
            return;
        }

        var note = $('#afRjNote').val();

        $.ajax({
            url: afBase + '/action',
            data: {
                id: afRejectId,
                val: 2,
                note: note
            },
            type: "POST",
            success: function(result) {
                if (result == 0) {
                    afHideReject();
                    if (typeof window.cleanupBootstrapModals === 'function') {
                        window.cleanupBootstrapModals();
                    }
                    content();
                } else {
                    showToast(result, 'danger');
                }
            },
        });
    });

    $('button.af-verify').on('click', function() {
        var id_ = $(this).attr('data-id');

        $.ajax({
            url: afBase + '/action',
            data: {
                id: id_,
                val: 1,
                note: ""
            },
            type: "POST",
            success: function(result) {
                if (result == 0) {
                    if (typeof window.cleanupBootstrapModals === 'function') {
                        window.cleanupBootstrapModals();
                    }
                    content();
                } else {
                    showToast(result, 'danger');
                }
            },
        });
    });

    $('span.cekTrx').click(function() {
        var ref = $(this).attr("data-ref");
        var id_pelanggan = $(this).attr("data-pelanggan");
        $("div#cekOrder").load(afBase + '/cekOrder/' + ref + '/' + id_pelanggan);
    });

    afRecalc();
</script>
