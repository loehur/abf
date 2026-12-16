<?php
$rupiah = fn($n) => number_format((float) $n, 0, ',', '.');
?>

<?php if ($data['error'] !== "") { ?>
    <div class="alert alert-warning m-2"><?= htmlspecialchars($data['error']) ?></div>
<?php } elseif (count($data['pairs']) == 0) { ?>
    <div class="text-muted small p-3">Tidak ada tagihan pada periode ini.</div>
<?php } else { ?>

    <?php
    $gtTotal = 0;
    $gtPaid = 0;
    $gtSisa = 0;
    foreach ($data['pairs'] as $p) {
        $gtTotal += $p['total'];
        $gtPaid += $p['paid'];
        $gtSisa += $p['sisa'];
    }
    ?>

    <div class="row mb-1 mx-0">
        <div class="col">
            <small class="fw-bold text-primary">Tagihan Afiliasi</small>
            <small class="text-muted">— <?= htmlspecialchars($data['range']['from']) ?> s/d <?= htmlspecialchars($data['range']['to']) ?></small>
            <?php $stLabel = ['unpaid' => 'Belum Lunas', 'paid' => 'Lunas', 'all' => 'Semua'][$data['status'] ?? 'unpaid'] ?? ''; ?>
            <small class="badge bg-warning text-dark ms-1"><?= htmlspecialchars($stLabel) ?></small>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm text-sm mb-0">
            <thead class="table-light">
                <tr>
                    <th>Toko Afiliasi</th>
                    <th>Toko Asal</th>
                    <th class="text-end">Ref</th>
                    <th class="text-end">Total Tagihan</th>
                    <th class="text-end">Dibayar</th>
                    <th class="text-end">Sisa</th>
                    <th class="text-center">Detail</th>
                </tr>
            </thead>
            <tbody>
                <?php $pi = 0;
                foreach ($data['pairs'] as $p) {
                    $pi++;
                    $pid = 'tagh_' . $pi; ?>
                    <tr class="fw-semibold">
                        <td><?= strtoupper(htmlspecialchars($this->model('Arr')->get($this->dToko, 'id_toko', 'nama_toko', $p['id_afiliasi']))) ?></td>
                        <td><?= strtoupper(htmlspecialchars($this->model('Arr')->get($this->dToko, 'id_toko', 'nama_toko', $p['id_toko']))) ?></td>
                        <td class="text-end"><?= number_format(count($p['refs']), 0, ',', '.') ?></td>
                        <td class="text-end"><?= $rupiah($p['total']) ?></td>
                        <td class="text-end text-success"><?= $rupiah($p['paid']) ?></td>
                        <td class="text-end <?= $p['sisa'] > 0 ? 'text-danger' : 'text-muted' ?>"><?= $rupiah($p['sisa']) ?></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#<?= $pid ?>">&plusmn;</button>
                        </td>
                    </tr>
                    <tr class="collapse" id="<?= $pid ?>">
                        <td colspan="7" class="p-0">
                            <div class="p-2 bg-light">
                                <table class="table table-sm table-bordered text-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Ref</th>
                                            <th>Tanggal</th>
                                            <th class="text-end">Nilai</th>
                                            <th class="text-end">Dibayar</th>
                                            <th class="text-end">Sisa</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($p['refs'] as $r) { ?>
                                            <tr>
                                                <td><?= htmlspecialchars($r['ref']) ?></td>
                                                <td><?= htmlspecialchars($r['tgl']) ?></td>
                                                <td class="text-end"><?= $rupiah($r['bill']) ?></td>
                                                <td class="text-end text-success"><?= $rupiah($r['paid']) ?></td>
                                                <td class="text-end <?= $r['sisa'] > 0 ? 'text-danger' : 'text-muted' ?>"><?= $rupiah($r['sisa']) ?></td>
                                                <td class="text-center">
                                                    <?php if ($r['sisa'] > 0) { ?>
                                                        <button type="button" class="btn btn-sm btn-success btnBayar"
                                                            data-ref="<?= htmlspecialchars($r['ref']) ?>"
                                                            data-afiliasi="<?= (int) $p['id_afiliasi'] ?>"
                                                            data-toko="<?= (int) $p['id_toko'] ?>"
                                                            data-sisa="<?= (int) $r['sisa'] ?>"
                                                            data-bs-toggle="modal" data-bs-target="#modalBayarTagihan">Bayar</button>
                                                    <?php } else { ?>
                                                        <span class="badge bg-success">Lunas</span>
                                                    <?php } ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
            <tfoot>
                <tr class="table-primary fw-bold">
                    <td colspan="3" class="text-end">TOTAL</td>
                    <td class="text-end"><?= $rupiah($gtTotal) ?></td>
                    <td class="text-end"><?= $rupiah($gtPaid) ?></td>
                    <td class="text-end"><?= $rupiah($gtSisa) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="modal fade" id="modalBayarTagihan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h6 class="modal-title text-white">Bayar Tagihan Afiliasi</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formBayarTagihan">
                    <div class="modal-body">
                        <input type="hidden" name="ref" id="btRef">
                        <input type="hidden" name="id_afiliasi" id="btAfiliasi">
                        <input type="hidden" name="id_toko" id="btToko">
                        <div class="mb-2">
                            <label class="form-label small mb-0">Ref</label>
                            <input type="text" id="btRefView" class="form-control form-control-sm" readonly>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-0">Jumlah Bayar (Rp)</label>
                            <input type="text" inputmode="numeric" name="jumlah" id="btJumlah" class="form-control form-control-sm text-end" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-0">Catatan (opsional)</label>
                            <input type="text" name="note" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Bayar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function btFormat(n) {
            var v = String(n).replace(/\D/g, '');
            return v === '' ? '' : v.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
        function btUnformat(s) { return parseInt(String(s).replace(/\D/g, ''), 10) || 0; }

        $(document).off('click.taghBayar').on('click.taghBayar', '.btnBayar', function() {
            var el = $(this);
            $('#btRef').val(el.data('ref'));
            $('#btRefView').val(el.data('ref'));
            $('#btAfiliasi').val(el.data('afiliasi'));
            $('#btToko').val(el.data('toko'));
            var sisa = el.data('sisa');
            $('#btJumlah').val(btFormat(sisa)).data('max', sisa);
        });

        $(document).off('input.taghJml').on('input.taghJml', '#btJumlah', function() {
            var raw = $(this).val().replace(/\D/g, '');
            $(this).val(btFormat(raw));
        });

        $(document).off('submit.taghBayar').on('submit.taghBayar', '#formBayarTagihan', function(e) {
            e.preventDefault();
            var $form = $(this);
            var jml = btUnformat($('#btJumlah').val());
            var max = parseInt($('#btJumlah').data('max'), 10) || 0;
            if (jml <= 0) { alert('Jumlah bayar harus > 0'); return; }
            if (jml > max) { alert('Jumlah melebihi sisa tagihan.'); return; }

            $.post('<?= PV::BASE_URL ?>Tagihan_Afiliasi/bayar', {
                ref: $('#btRef').val(),
                id_afiliasi: $('#btAfiliasi').val(),
                id_toko: $('#btToko').val(),
                jumlah: jml,
                note: $('input[name=note]', $form).val()
            }, function(res) {
                if (res == 0) {
                    var modalEl = document.getElementById('modalBayarTagihan');
                    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        var inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) inst.hide();
                    }
                    cek();
                } else {
                    alert(res);
                }
            });
        });
    </script>
<?php } ?>
