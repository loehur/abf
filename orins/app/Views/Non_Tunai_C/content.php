<style>
    .cell_edit_note {
        cursor: text;
        border-bottom: 1px dashed #9bb8d4;
        min-width: 32px;
        display: inline-block;
        text-align: right;
    }
</style>

<main>
    <?php $date_choose = $data['date'] == "" ? date('Y-m-d', strtotime("-1 days")) : $data['date'] ?>
    <div class="row mx-0 mb-2 px-0">
        <div class="col">
            <div class="input-group">
                <span class="input-group-text text-primary">Tanggal</span>
                <input id="inDate" name="month" type="date" min="2023-07-01" max="<?= date('Y-m-d') ?>" value="<?= $date_choose ?>" placeholder="YYYY-MM-DD" class="form-control" required>
                <button id="cek" class="btn btn-primary">Cek</button>
            </div>
        </div>
    </div>

    <?php if (count($data['kas']) > 0) {
        $rekap = [];
        foreach ($data['kas'] as $a) {
            $client = $a['id_client'];
            $jumlah = $a['jumlah'];
            if (isset($rekap[$client])) {
                $rekap[$client]["c"] += 1;
                $rekap[$client]["t"] += $jumlah;
            } else {
                $rekap[$client]["c"] = 1;
                $rekap[$client]["t"] = $jumlah;
            }
        } ?>

        <div class="row mx-0">
            <div class="col">
                <small>
                    <table class="text-sm table-hover table table-sm">
                        <?php
                        $no = 0;
                        $id_multi = "";
                        foreach ($data['kas'] as $a) {
                            $no += 1;
                            $id =  $a['id_kas'];

                            $client = $a['id_client'];
                            $jumlah = $a['jumlah'];
                            $count = $rekap[$client]["c"];
                            $total = $rekap[$client]['t'];

                            if ($no == $count) {
                                $id_multi .= $id;
                            } else {
                                $id_multi .= $id . "_";
                            }

                            if (isset($data['payment_account'][$a['pa']]['payment_account'])) {
                                $payment_account = $data['payment_account'][$a['pa']]['payment_account'] . " ";
                            } else {
                                $payment_account = "";
                            }

                            $pelanggan = "Non";
                            foreach ($data['pelanggan'] as $dp) {
                                if ($dp['id_pelanggan'] == $client) {
                                    $pelanggan = $dp['nama'];
                                }
                            } ?>
                            <tr>
                                <td>
                                    <?php if ($a['jenis_transaksi'] == 2) { ?>
                                        <small>Deposit</small>
                                    <?php } else { ?>
                                        <small>NonTunai</small>
                                    <?php } ?>
                                    <small><?= date('H:i', strtotime($a['insertTime'])) ?></small> <small>#<?= $a['ref_transaksi'] ?></small>
                                    <br><a href="<?= PV::BASE_URL ?>Cek/order/<?= $a['ref_transaksi'] ?>/<?= $a['id_client'] ?>" target="_blank">#<?= $a['id_kas'] ?></a> <?= strtoupper($pelanggan) ?>
                                </td>
                                <td align="right">Rp<?= number_format($jumlah) ?><br><span class="text-success"><?= strtoupper($payment_account) ?></span><span class="cell_edit_note" data-id="<?= $id ?>" title="Double-click untuk edit catatan"><?= htmlspecialchars($a['note']) ?></span></td>
                                <td align="right" class="align-top">
                                    <button data-id="<?= $id ?>" data-val="2" class="action btn btn-sm btn-outline-danger border-0">Cancel</button>
                                </td>
                            </tr>
                            <?php
                            if (($no == $count)) {
                                $no = 0; ?>
                                <?php
                                if ($count > 1) {
                                ?>
                                    <tr>
                                        <td></td>
                                        <td class="" align="right"><b>Rp<?= number_format($total) ?></b></td>
                                        <td></td>
                                    </tr>
                                <?php
                                }
                                ?>
                                <tr>
                                    <td colspan="10" class="bg-light"></td>
                                </tr>
                        <?php
                                $id_multi = "";
                            }
                        } ?>
                    </table>
                </small>
            </div>
        </div>
    <?php } ?>
    <div class="row mx-0">
        <div class="col">
            <small>
                <table class="table table-sm text-sm table-hover mt-2">
                    <?php
                    $no = 0;
                    foreach ($data['kas_done'] as $a) {
                        $no += 1;
                        $id =  $a['id_kas'];

                        $client = $a['id_client'];
                        $jumlah = $a['jumlah'];

                        $pelanggan = "Non";
                        foreach ($data['pelanggan'] as $dp) {
                            if ($dp['id_pelanggan'] == $client) {
                                $pelanggan = $dp['nama'];
                            }
                        }

                        if (isset($data['payment_account'][$a['pa']]['payment_account'])) {
                            $payment_account = $data['payment_account'][$a['pa']]['payment_account'] . " ";
                        } else {
                            $payment_account = "";
                        } ?>

                        <tr>
                            <td>
                                <?php if ($a['jenis_transaksi'] == 2) { ?>
                                    <small>Topup Deposit</small>
                                <?php } else { ?>
                                    <small>Non Tunai</small>
                                <?php } ?>
                                <small><?= date('H:i', strtotime($a['insertTime'])) ?></small> <small>#<?= $a['ref_transaksi'] ?></small>
                                <br><a href="<?= PV::BASE_URL ?>Cek/order/<?= $a['ref_transaksi'] ?>/<?= $a['id_client'] ?>" target="_blank">#<?= $a['id_kas'] ?></a> <?= strtoupper($pelanggan) ?>
                            </td>
                            <td align="right" class="pe-2">Rp<?= number_format($jumlah) ?><br><span class="text-success"><?= strtoupper($payment_account) ?></span><span class="cell_edit_note" data-id="<?= $id ?>" title="Double-click untuk edit catatan"><?= htmlspecialchars($a['note']) ?></span></td>
                            <td class="text-end">
                                <?php
                                switch ($a['status_mutasi']) {
                                    case 1:
                                        echo '<span class="text-success"><i class="fa-solid fa-check-to-slot"></i> Verified</span>';
                                        break;
                                    default:
                                        echo '<span><i class="fa-solid fa-xmark"></i> Rejected</span>';
                                        break;
                                }
                                ?>
                                <br>
                                <?= $a['updateTime'] ?>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
            </small>
        </div>
    </div>
</main>

<div class="modal" id="modalCek" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" id="cekOrder"></div>
    </div>
</div>


<script>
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

    $('span.cekTrx').click(function() {
        var ref = $(this).attr("data-ref");
        $("div#cekOrder").load('<?= PV::BASE_URL . $data['c_'] ?>/cekOrder/' + ref);
    });

    $("button#cek").click(function() {
        var date = $('#inDate').val();
        location.href = "<?= PV::BASE_URL ?>Non_Tunai_C/index/" + date;
    });

    $("button.action").click(function() {
        var id_ = $(this).attr("data-id");
        var value = $(this).attr("data-val");
        var note = "";

        if (value == 2) {
            var note = prompt("Catatan", "");
            if (note === null) {
                return;
            }
        }

        $.ajax({
            url: "<?= PV::BASE_URL ?>Non_Tunai_C/action",
            data: {
                id: id_,
                val: value,
                note: note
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

    $(document).off("dblclick.ntcNote", ".cell_edit_note").on("dblclick.ntcNote", ".cell_edit_note", function() {
        var el = $(this);
        var id = el.attr("data-id");
        var value_before = el.text();
        var width = Math.max(el.width(), 80);

        el.html("<input type='text' id='ntcVal' value='" + value_before.replace(/'/g, "&#39;") + "' style='outline:none;border:none;width:" + width + "px;text-align:right'>");
        var inp = $("#ntcVal");
        inp.focus();
        inp.on("keypress", function(e) {
            if (e.which == 13) $(this).blur();
        });
        inp.on("focusout", function() {
            var value_after = $(this).val();
            if (value_after === value_before) {
                el.html(value_before);
                return;
            }
            $.ajax({
                url: "<?= PV::BASE_URL ?>Non_Tunai_C/updateNote",
                data: {
                    id: id,
                    val: value_after
                },
                type: "POST",
                success: function(res) {
                    if (res == 0) {
                        el.html(value_after);
                    } else {
                        el.html(value_before);
                        showToast(res, 'danger');
                    }
                },
                error: function() {
                    el.html(value_before);
                    showToast('Gagal menyimpan catatan', 'danger');
                }
            });
        });
    });
</script>