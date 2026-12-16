<?php
$bulan_id = [
   1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
   'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

function ps_print_label($bln, $bulan_id)
{
   $y = substr($bln, 0, 4);
   $m = (int) substr($bln, 5, 2);
   return $bulan_id[$m] . " " . $y;
}

$tokoNama = fn($idt) => isset($this->dToko[$idt]['nama_toko']) ? $this->dToko[$idt]['nama_toko'] : ('Toko ' . $idt);

$byToko = [];
foreach ($data['rows'] as $r) {
   $byToko[(int) $r['id_toko']][$r['bln']][] = $r;
}
ksort($byToko);

$tokoSummary = [];

$grandQty = 0;
$grandTotal = 0;
foreach ($data['rows'] as $r) {
   $grandQty += (int) $r['qty'];
   $grandTotal += (float) $r['total'];
}
?>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=500, user-scalable=no">
    <title>Orins | Product Sales</title>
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
            <h5 class="mb-0 fw-bold">LAPORAN PRODUCT SALES</h5>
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
                        <th style="width: 40%;">Harga</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($byToko as $idt => $months) {
                        $tokoQty = 0;
                        $tokoTotal = 0;
                        foreach ($months as $rows) {
                            foreach ($rows as $r) {
                                $tokoQty += (int) $r['qty'];
                                $tokoTotal += (float) $r['total'];
                            }
                        }
                        $tokoSummary[$idt] = ['nama' => $tokoNama($idt), 'qty' => $tokoQty, 'total' => $tokoTotal]; ?>
                        <tr class="table-primary">
                            <td colspan="3" class="fw-bold"><?= htmlspecialchars($tokoNama($idt)) ?></td>
                        </tr>
                        <?php foreach ($months as $bln => $rows) {
                            $subQty = 0;
                            $subTotal = 0; ?>
                            <tr class="table-secondary">
                                <td colspan="3" class="fw-bold"><?= ps_print_label($bln, $bulan_id) ?></td>
                            </tr>
                            <?php foreach ($rows as $r) {
                                $subQty += (int) $r['qty'];
                                $subTotal += (float) $r['total'];
                                $harga = (float) $r['harga']; ?>
                                <tr>
                                    <td>
                                        <?= number_format($harga, 0, ',', '.') ?>
                                        <?= $harga == 0 ? ' (GRATIS)' : '' ?>
                                    </td>
                                    <td class="text-end"><?= number_format((int) $r['qty'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((float) $r['total'], 0, ',', '.') ?></td>
                                </tr>
                            <?php } ?>
                            <tr class="fw-bold">
                                <td class="text-end">Subtotal <?= ps_print_label($bln, $bulan_id) ?></td>
                                <td class="text-end"><?= number_format($subQty, 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format($subTotal, 0, ',', '.') ?></td>
                            </tr>
                        <?php } ?>
                        <tr class="fw-bold table-warning">
                            <td class="text-end">Subtotal <?= htmlspecialchars($tokoNama($idt)) ?></td>
                            <td class="text-end"><?= number_format($tokoQty, 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format($tokoTotal, 0, ',', '.') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td class="text-end">TOTAL SEMUA TOKO</td>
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
                        <th class="text-end">Qty</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tokoSummary as $s) { ?>
                        <tr>
                            <td><?= htmlspecialchars($s['nama']) ?></td>
                            <td class="text-end"><?= number_format($s['qty'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format($s['total'], 0, ',', '.') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td class="text-end">TOTAL SEMUA</td>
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
