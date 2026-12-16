<main>
    <div class="px-2 ms-3 me-3 bg-white">
        <div class="row">
            <div class="col">
                <div class="row border-bottom">
                    <div class="col">
                        <span>Non Tunai (C)</span>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between py-1" style="position:sticky;top:calc(3.625rem + 0.5rem);z-index:1030;background:#fff;margin-top:0.5rem;">
                    <small class="text-muted">Total terpilih: <b id="ntTotal" class="text-success">Rp0</b></small>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="ntReset" class="btn btn-sm btn-outline-secondary py-0">Reset</button>
                        <button type="button" id="ntVerify" class="btn btn-sm btn-success py-0" disabled>
                            <i class="fa-solid fa-check-to-slot"></i> Verify Terpilih
                        </button>
                    </div>
                </div>
                <small>
                    <table class="table table-sm table-hover mt-1 text-sm align-middle">
                        <?php if (count($data['kas']) > 0) { ?>
                            <thead>
                                <tr class="text-muted">
                                    <th style="width:28px;"><input type="checkbox" id="ntCheckAll" class="form-check-input mt-0"></th>
                                    <th>Tanggal</th>
                                    <th>#</th>
                                    <th>Pelanggan</th>
                                    <th class="text-end">Jumlah</th>
                                    <th>Catatan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $ntRows = [];
                                foreach ($data['kas'] as $rb => $ref_bayar) {
                                    foreach ($ref_bayar as $a) {
                                        $ntRows[] = $a;
                                    }
                                }

                                $ntGroups = [];
                                $ntOrder = [];
                                foreach ($ntRows as $a) {
                                    $rt = (string) $a['ref_transaksi'];
                                    if (!isset($ntGroups[$rt])) {
                                        $ntGroups[$rt] = [];
                                        $ntOrder[] = $rt;
                                    }
                                    $ntGroups[$rt][] = $a;
                                }

                                $ntPalette = ['#eef6ff', '#fff4e6', '#eafaf1', '#fdeefb', '#f2f0ff', '#e9f7f7'];
                                $ntColorIdx = 0;

                                foreach ($ntOrder as $rt) {
                                    $items = $ntGroups[$rt];
                                    $multi = count($items) > 1;
                                    $rowColor = '';
                                    if ($multi) {
                                        $rowColor = $ntPalette[$ntColorIdx % count($ntPalette)];
                                        $ntColorIdx++;
                                    }

                                    foreach ($items as $a) {
                                        $id = $a['id_kas'];
                                        $client = $a['id_client'];
                                        $jumlah = $a['jumlah'];

                                        $payment_account = isset($data['payment_account'][$a['pa']]['payment_account'])
                                            ? $data['payment_account'][$a['pa']]['payment_account'] . " "
                                            : "";

                                        $is_refund = (int) ($a['jenis_transaksi'] ?? 0) === 4;
                                        $charge = $is_refund ? 0 : ((float) ($a['charge'] ?? 0) / 100) * $jumlah;
                                        $row_total = $jumlah + $charge;

                                        $pelanggan = isset($data['pelanggan'][$client]['nama']) ? $data['pelanggan'][$client]['nama'] : "Non";
                                ?>
                                        <tr<?= $multi ? ' style="background-color:' . $rowColor . ';"' : '' ?>>
                                            <td class="py-1">
                                                <input type="checkbox" class="form-check-input mt-0 nt-chk" value="<?= $id ?>" data-total="<?= (float)$row_total ?>" data-pelanggan="<?= htmlspecialchars($pelanggan) ?>" data-note="<?= htmlspecialchars($a['note']) ?>">
                                            </td>
                                            <td class="py-1"><?= date('d/m/y', strtotime($a['insertTime'])) ?></td>
                                            <td class="py-1"><a href="<?= PV::BASE_URL ?>Cek/order/<?= $a['ref_transaksi'] ?>/<?= $a['id_client'] ?>" target="_blank">#<?= $id ?></a></td>
                                            <td class="py-1 fw-semibold text-uppercase"><?= htmlspecialchars(strtoupper($pelanggan)) ?></td>
                                            <td align="right" class="py-1">Rp<?= number_format($jumlah) ?><?= $charge > 0 ? " (+" . number_format($charge) . ")" : "" ?></td>
                                            <td class="py-1"><?php if ($is_refund) { ?><span class="badge bg-danger me-1">REFUND</span><?php } ?><span class="text-primary"><?= $payment_account ?></span><?= $a['note'] ?></td>
                                            <td align="right" class="py-1 pe-0">
                                                <button type="button" class="btn btn-sm btn-outline-danger py-0 border-0 nt-reject" title="Reject" data-id="<?= $id ?>" data-amount="<?= (float)$row_total ?>"><i class="fa-solid fa-circle-xmark"></i></button>
                                            </td>
                                        </tr>
                                <?php
                                    }
                                }
                                ?>
                            </tbody>
                        <?php } else { ?>
                            <tr>
                                <td class="text-muted py-3"><i class="fa-regular fa-circle-check me-1"></i> Tidak ada antrian.</td>
                            </tr>
                        <?php } ?>
                    </table>
                </small>
            </div>
        </div>
    </div>

    <div class="p-2 ms-3 mt-3 me-3 bg-white">
        <div class="row">
            <div class="col">
                <div class="row border-bottom">
                    <div class="col">
                        <span>Terkonfirmasi</span>
                    </div>
                </div>
                <small>
                    <table class="table table-sm text-sm table-hover mt-1 align-middle">
                        <?php
                        $no = 0;
                        foreach ($data['kas_done'] as $rb => $ref_bayar) {
                            foreach ($ref_bayar as $a) {
                                $no += 1;
                                $id = $a['id_kas'];

                                $client = $a['id_client'];
                                $jumlah = $a['jumlah'];
                                $ref = $a['ref_transaksi'];
                                $pelanggan = isset($data['pelanggan'][$client]['nama']) ? $data['pelanggan'][$client]['nama'] : "Non";

                                $payment_account = isset($data['payment_account'][$a['pa']]['payment_account'])
                                    ? $data['payment_account'][$a['pa']]['payment_account'] . " "
                                    : "";

                                $tuntas = $data['ref'][$ref]['tuntas'];
                        ?>
                                <tr>
                                    <td class="py-1"><?= date('d/m/y', strtotime($a['insertTime'])) ?></td>
                                    <td class="py-1"><a href="<?= PV::BASE_URL ?>Cek/order/<?= $a['ref_transaksi'] ?>/<?= $a['id_client'] ?>" target="_blank">#<?= $id ?></a></td>
                                    <td class="py-1 fw-semibold text-uppercase"><?= htmlspecialchars(strtoupper($pelanggan)) ?></td>
                                    <td align="right" class="py-1">Rp<?= number_format($jumlah) ?></td>
                                    <td class="py-1"><span class="text-primary"><?= $payment_account ?></span><?= $a['note'] ?></td>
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

                                    <?php
                                    if ($tuntas == 0) {
                                        switch ($a['status_mutasi']) {
                                            case 1: ?>
                                                <td align="right" class="py-1 pe-0">
                                                    <button type="button" data-id="<?= $id ?>" data-amount="<?= (float)$jumlah ?>" title="Reject" class="nt-reject btn btn-sm btn-outline-secondary px-2 py-0 border-0"><i class="fa-solid fa-circle-xmark"></i></button>
                                                </td>
                                            <?php break;
                                            default: ?>
                                                <td align="right" class="py-1 pe-0">
                                                    <button type="button" data-id="<?= $id ?>" class="nt-verify btn btn-sm btn-outline-secondary px-2 py-0 border-0">Verify</button>
                                                    <br>
                                                    <span class="pe-2"><?= $a['note_batal'] ?></span>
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
                                                <td align="right" class="py-1 pe-0">
                                                    <small><span class="pe-2">Complete<br><?= $a['note_batal'] ?></span></small>
                                                </td>
                                    <?php break;
                                        }
                                    }
                                    ?>
                                </tr>
                        <?php }
                        }
                        ?>
                    </table>
                </small>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="ntVerifyModal" tabindex="-1" aria-hidden="true">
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
                    <tbody id="ntVerifyList"></tbody>
                </table>
            </div>
            <div class="modal-footer justify-content-between py-1">
                <div>Total: <b id="ntVerifyTotal" class="text-success">Rp0</b></div>
                <div>
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-sm btn-success" id="ntVerifyConfirm">Verify</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ntRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title">Konfirmasi Reject</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">Transaksi <b id="ntRjId">#</b> sebesar <b>Rp<span id="ntRjAmount">0</span></b></div>
                <label class="form-label mb-1 text-sm">Catatan / Alasan</label>
                <textarea id="ntRjNote" class="form-control form-control-sm" rows="2" placeholder="Catatan (opsional)"></textarea>
            </div>
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-sm btn-danger" id="ntRjConfirm">Reject</button>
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
    var ntBase = "<?= PV::BASE_URL ?>";
    var ntRejectId = null;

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

    function ntFmt(n) {
        n = parseFloat(n) || 0;
        return n.toLocaleString('id-ID');
    }

    function ntRecalc() {
        var total = 0;
        var n = 0;
        $('input.nt-chk:checked').each(function() {
            total += parseFloat($(this).attr('data-total')) || 0;
            n += 1;
        });
        $('#ntTotal').text('Rp' + ntFmt(total));
        $('#ntVerify').prop('disabled', n === 0);
    }

    function ntEsc(s) {
        return $('<div>').text(s == null ? '' : s).html();
    }

    function ntShowReject() {
        var el = document.getElementById('ntRejectModal');
        if (!el || typeof bootstrap === 'undefined') {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(el).show();
    }

    function ntHideReject() {
        var el = document.getElementById('ntRejectModal');
        if (!el || typeof bootstrap === 'undefined') {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(el).hide();
    }

    function ntShowVerify() {
        var el = document.getElementById('ntVerifyModal');
        if (!el || typeof bootstrap === 'undefined') {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(el).show();
    }

    function ntHideVerify() {
        var el = document.getElementById('ntVerifyModal');
        if (!el || typeof bootstrap === 'undefined') {
            return;
        }
        bootstrap.Modal.getOrCreateInstance(el).hide();
    }

    $('#ntCheckAll').on('change', function() {
        $('input.nt-chk').prop('checked', $(this).prop('checked'));
        ntRecalc();
    });

    $('input.nt-chk').on('change', ntRecalc);

    var ntVerifyIds = [];

    $('#ntReset').on('click', function() {
        $('#ntCheckAll').prop('checked', false);
        $('input.nt-chk').prop('checked', false);
        ntRecalc();
    });

    $('#ntVerify').on('click', function() {
        ntVerifyIds = [];
        var rows = '';
        var total = 0;

        $('input.nt-chk:checked').each(function() {
            var amt = parseFloat($(this).attr('data-total')) || 0;
            ntVerifyIds.push(this.value);
            total += amt;
            rows += '<tr>' +
                '<td>' + ntEsc(String($(this).attr('data-pelanggan') || '').toUpperCase()) + '</td>' +
                '<td>' + ntEsc($(this).attr('data-note')) + '</td>' +
                '<td class="text-end">Rp' + ntFmt(amt) + '</td>' +
                '</tr>';
        });

        if (ntVerifyIds.length === 0) {
            showToast('Pilih transaksi yang ingin diverifikasi.', 'warning');
            return;
        }

        $('#ntVerifyList').html(rows);
        $('#ntVerifyTotal').text('Rp' + ntFmt(total));
        ntShowVerify();
    });

    $('#ntVerifyConfirm').on('click', function() {
        if (ntVerifyIds.length === 0) {
            return;
        }

        $.ajax({
            url: ntBase + 'Non_Tunai/verifyChecked',
            data: {
                ids: ntVerifyIds
            },
            type: "POST",
            success: function(result) {
                if (result == 0) {
                    ntHideVerify();
                    content();
                } else {
                    showToast(result, 'danger');
                }
            },
        });
    });

    $('button.nt-reject').on('click', function() {
        ntRejectId = $(this).attr('data-id');
        $('#ntRjId').text('#' + ntRejectId);
        $('#ntRjAmount').text(ntFmt($(this).attr('data-amount')));
        $('#ntRjNote').val('');
        ntShowReject();
    });

    $('#ntRjConfirm').on('click', function() {
        if (ntRejectId === null) {
            return;
        }

        var note = $('#ntRjNote').val();

        $.ajax({
            url: ntBase + 'Non_Tunai/action',
            data: {
                id: ntRejectId,
                val: 2,
                note: note
            },
            type: "POST",
            success: function(result) {
                if (result == 0) {
                    ntHideReject();
                    content();
                } else {
                    showToast(result, 'danger');
                }
            },
        });
    });

    $('button.nt-verify').on('click', function() {
        var id_ = $(this).attr('data-id');

        $.ajax({
            url: ntBase + 'Non_Tunai/action',
            data: {
                id: id_,
                val: 1,
                note: ""
            },
            type: "POST",
            success: function(result) {
                if (result == 0) {
                    content();
                } else {
                    showToast(result, 'danger');
                }
            },
        });
    });

    ntRecalc();
</script>
