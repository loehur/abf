<?php
$bulan_id = [
   1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
   'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

function ps_pl_label($bln, $bulan_id)
{
   $y = substr($bln, 0, 4);
   $m = (int) substr($bln, 5, 2);
   return $bulan_id[$m] . " " . $y;
}

$byBulan = [];
foreach ($data['rows'] as $r) {
   $byBulan[$r['bln']][(int) $r['id_toko']][] = $r;
}
ksort($byBulan);

$grandOrder = 0;
$grandQty = 0;
$grandTotal = 0;
$tokoSummary = [];
foreach ($data['rows'] as $r) {
   $grandOrder += (int) $r['order'];
   $grandQty += (int) $r['qty'];
   $grandTotal += (float) $r['total'];

   $idt = (int) $r['id_toko'];
   if (!isset($tokoSummary[$idt])) {
      $tokoSummary[$idt] = ['nama' => $r['toko'], 'order' => 0, 'qty' => 0, 'total' => 0.0];
   }
   $tokoSummary[$idt]['order'] += (int) $r['order'];
   $tokoSummary[$idt]['qty'] += (int) $r['qty'];
   $tokoSummary[$idt]['total'] += (float) $r['total'];
}
ksort($tokoSummary);
?>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=500, user-scalable=no">
    <title>Orins | Product Sales - Pelanggan</title>
    <link href="<?= PV::ASSETS_URL ?>css/styles.css" rel="stylesheet" />
    <link rel="stylesheet" href="<?= PV::ASSETS_URL ?>plugins/bootstrap-5.1/bootstrap.min.css" rel="stylesheet" />
    <link rel="icon" type="image/x-icon" href="<?= PV::ASSETS_URL ?>assets/img/favicon.png" />

    <style>
        html {
            height: 100%;
        }

        html body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        }

        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<main>
    <div style="margin:auto; width: 190mm;">
        <div class="text-center mb-2">
            <h5 class="mb-0 fw-bold">LAPORAN PRODUCT SALES — PER PELANGGAN</h5>
            <small>Semua Toko</small>
        </div>

        <div class="d-flex justify-content-between mb-1">
            <small><b>PRODUK :</b> <?= strtoupper($data['produk']) ?></small>
            <small><b>PERIODE :</b> <?= htmlspecialchars($data['range']['from']) ?> s/d <?= htmlspecialchars($data['range']['to']) ?></small>
        </div>

        <?php if ($data['error'] !== "") { ?>
            <div class="alert alert-warning"><?= htmlspecialchars($data['error']) ?></div>
        <?php } elseif (count($data['rows']) == 0) { ?>
            <div class="text-muted small py-3">Tidak ada data pada periode ini.</div>
        <?php } else { ?>
            <table class="table table-sm table-bordered text-sm mb-0">
                <thead>
                    <tr class="table-light">
                        <th style="width: 45%;">Pelanggan</th>
                        <th class="text-end">Order</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($byBulan as $bln => $tokos) {
                        $blnOrder = 0;
                        $blnQty = 0;
                        $blnTotal = 0; ?>
                        <tr class="table-primary">
                            <td colspan="4" class="fw-bold"><?= ps_pl_label($bln, $bulan_id) ?></td>
                        </tr>
                        <?php foreach ($tokos as $idt => $rows) {
                            $tokoOrder = 0;
                            $tokoQty = 0;
                            $tokoTotal = 0; ?>
                            <tr class="table-secondary">
                                <td colspan="4" class="fw-bold"><?= htmlspecialchars($rows[0]['toko']) ?></td>
                            </tr>
                            <?php foreach ($rows as $r) {
                                $tokoOrder += (int) $r['order'];
                                $tokoQty += (int) $r['qty'];
                                $tokoTotal += (float) $r['total']; ?>
                                <tr>
                                    <td class="ps-3"><?= htmlspecialchars($r['pelanggan']) ?></td>
                                    <td class="text-end"><?= number_format((int) $r['order'], 0, ',', '.') ?>x</td>
                                    <td class="text-end"><?= number_format((int) $r['qty'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((float) $r['total'], 0, ',', '.') ?></td>
                                </tr>
                            <?php } ?>
                            <tr class="fw-bold">
                                <td class="text-end">Subtotal <?= htmlspecialchars($rows[0]['toko']) ?></td>
                                <td class="text-end"><?= number_format($tokoOrder, 0, ',', '.') ?>x</td>
                                <td class="text-end"><?= number_format($tokoQty, 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format($tokoTotal, 0, ',', '.') ?></td>
                            </tr>
                            <?php $blnOrder += $tokoOrder;
                            $blnQty += $tokoQty;
                            $blnTotal += $tokoTotal; ?>
                        <?php } ?>
                        <tr class="fw-bold table-warning">
                            <td class="text-end">Subtotal <?= ps_pl_label($bln, $bulan_id) ?></td>
                            <td class="text-end"><?= number_format($blnOrder, 0, ',', '.') ?>x</td>
                            <td class="text-end"><?= number_format($blnQty, 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format($blnTotal, 0, ',', '.') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td class="text-end">TOTAL SEMUA</td>
                        <td class="text-end"><?= number_format($grandOrder, 0, ',', '.') ?>x</td>
                        <td class="text-end"><?= number_format($grandQty, 0, ',', '.') ?></td>
                        <td class="text-end"><?= number_format($grandTotal, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>

            <div class="fw-bold mt-3 mb-1">Total per Toko</div>
            <table class="table table-sm table-bordered text-sm mb-0">
                <thead>
                    <tr class="table-light">
                        <th>Toko</th>
                        <th class="text-end">Order</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tokoSummary as $s) { ?>
                        <tr>
                            <td><?= htmlspecialchars($s['nama']) ?></td>
                            <td class="text-end"><?= number_format($s['order'], 0, ',', '.') ?>x</td>
                            <td class="text-end"><?= number_format($s['qty'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format($s['total'], 0, ',', '.') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td class="text-end">TOTAL SEMUA</td>
                        <td class="text-end"><?= number_format($grandOrder, 0, ',', '.') ?>x</td>
                        <td class="text-end"><?= number_format($grandQty, 0, ',', '.') ?></td>
                        <td class="text-end"><?= number_format($grandTotal, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        <?php } ?>

        <div class="text-center mt-3 no-print">
            <button onclick="window.print()" class="btn btn-sm btn-primary">Print</button>
        </div>
    </div>
</main>

<script>
    window.onload = function() {
        window.print();
    };
</script>
