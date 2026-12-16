<?php
$rupiah = fn($n) => number_format((float) $n, 0, ',', '.');
$gt = ['total' => 0, 'paid' => 0, 'sisa' => 0];
foreach ($data['pairs'] as $p) {
    $gt['total'] += $p['total'];
    $gt['paid'] += $p['paid'];
    $gt['sisa'] += $p['sisa'];
}
?>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=500, user-scalable=no">
    <title>Orins | Tagihan Afiliasi</title>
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
    <div style="margin:auto; width: 200mm;">
        <div class="text-center mb-2">
            <h5 class="mb-0 fw-bold">LAPORAN TAGIHAN AFILIASI</h5>
            <small>Antar Toko</small>
        </div>

        <div class="d-flex justify-content-between mb-1">
            <small><b>PERIODE :</b> <?= htmlspecialchars($data['range']['from']) ?> s/d <?= htmlspecialchars($data['range']['to']) ?></small>
            <small><b>DICETAK :</b> <?= date('d/m/Y H:i') ?></small>
        </div>

        <?php if ($data['error'] !== "") { ?>
            <div class="alert alert-warning"><?= htmlspecialchars($data['error']) ?></div>
        <?php } elseif (count($data['pairs']) == 0) { ?>
            <div class="text-muted small py-3">Tidak ada tagihan pada periode ini.</div>
        <?php } else { ?>
            <table class="table table-sm table-bordered text-sm mb-0">
                <thead>
                    <tr class="table-light">
                        <th>Toko Afiliasi</th>
                        <th>Toko Asal</th>
                        <th class="text-end">Ref</th>
                        <th class="text-end">Total Tagihan</th>
                        <th class="text-end">Dibayar</th>
                        <th class="text-end">Sisa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['pairs'] as $p) { ?>
                        <tr>
                            <td class="fw-bold"><?= strtoupper(htmlspecialchars($this->model('Arr')->get($this->dToko, 'id_toko', 'nama_toko', $p['id_afiliasi']))) ?></td>
                            <td><?= strtoupper(htmlspecialchars($this->model('Arr')->get($this->dToko, 'id_toko', 'nama_toko', $p['id_toko']))) ?></td>
                            <td class="text-end"><?= number_format(count($p['refs']), 0, ',', '.') ?></td>
                            <td class="text-end"><?= $rupiah($p['total']) ?></td>
                            <td class="text-end"><?= $rupiah($p['paid']) ?></td>
                            <td class="text-end"><?= $rupiah($p['sisa']) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="3" class="text-end">TOTAL</td>
                        <td class="text-end"><?= $rupiah($gt['total']) ?></td>
                        <td class="text-end"><?= $rupiah($gt['paid']) ?></td>
                        <td class="text-end"><?= $rupiah($gt['sisa']) ?></td>
                    </tr>
                </tfoot>
            </table>

            <?php foreach ($data['pairs'] as $p) { ?>
                <div class="mt-3">
                    <small class="fw-bold">
                        <?= strtoupper(htmlspecialchars($this->model('Arr')->get($this->dToko, 'id_toko', 'nama_toko', $p['id_afiliasi']))) ?>
                        &rarr; <?= strtoupper(htmlspecialchars($this->model('Arr')->get($this->dToko, 'id_toko', 'nama_toko', $p['id_toko']))) ?>
                    </small>
                    <table class="table table-sm table-bordered text-sm mb-0">
                        <thead>
                            <tr class="table-light">
                                <th>Ref</th>
                                <th>Tanggal</th>
                                <th class="text-end">Nilai</th>
                                <th class="text-end">Dibayar</th>
                                <th class="text-end">Sisa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($p['refs'] as $r) { ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['ref']) ?></td>
                                    <td><?= htmlspecialchars($r['tgl']) ?></td>
                                    <td class="text-end"><?= $rupiah($r['bill']) ?></td>
                                    <td class="text-end"><?= $rupiah($r['paid']) ?></td>
                                    <td class="text-end"><?= $rupiah($r['sisa']) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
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
