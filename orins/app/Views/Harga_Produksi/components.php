<?php
$rows = $data['rows'] ?? [];
$total = (int) ($data['total'] ?? 0);
$page = (int) ($data['page'] ?? 1);
$pages = (int) ($data['pages'] ?? 1);
$q = (string) ($data['q'] ?? '');
$jenis = $data['jenis'] ?? [];
$pid = (int) ($data['produk']['id_produk'] ?? 0);
$labelJenis = function ($j) use ($jenis) {
    $n = $jenis[$j]['pelanggan_jenis'] ?? '';
    return ($n !== '' ? $n : 'H' . $j);
};
?>
<?php if ($total === 0) { ?>
    <div class="text-center text-muted py-4">
        <i class="fa-solid fa-circle-info me-1"></i>
        <?= $q !== '' ? 'Komponen tidak ditemukan untuk pencarian ini.' : 'Produk ini belum punya komponen harga.' ?>
    </div>
<?php } else { ?>
    <div class="table-responsive" style="max-height:56vh;">
        <table class="table table-sm align-middle mb-0 hp-pick-table">
            <thead class="table-light">
                <tr>
                    <th style="min-width:230px;">Komponen</th>
                    <th class="text-end" style="width:105px;"><?= htmlspecialchars($labelJenis(1)) ?></th>
                    <th class="text-end" style="width:105px;"><?= htmlspecialchars($labelJenis(2)) ?></th>
                    <th class="text-end" style="width:105px;"><?= htmlspecialchars($labelJenis(3)) ?></th>
                    <th style="width:56px;"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r) { ?>
                    <tr class="<?= $r['empty'] ? 'hp-empty-row' : '' ?>">
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($r['label']) ?></div>
                            <div class="text-muted hp-code"><?= htmlspecialchars($r['c']) ?></div>
                            <div class="mt-1">
                                <?php if ($r['shared'] > 0) { ?>
                                    <a href="#" class="badge bg-light text-dark border hp-usage" data-code="<?= htmlspecialchars($r['c']) ?>" data-label="<?= htmlspecialchars($r['label']) ?>">
                                        <i class="fa-solid fa-link me-1"></i>dipakai <?= $r['shared'] ?> produk
                                    </a>
                                <?php } ?>
                                <?php if (!empty($r['store_override'])) { ?>
                                    <span class="badge bg-info text-dark">KHUSUS TOKO</span>
                                <?php } ?>
                                <?php if ($r['empty']) { ?>
                                    <span class="badge bg-warning text-dark">belum lengkap</span>
                                <?php } ?>
                            </div>
                        </td>
                        <?php foreach ([1, 2, 3] as $j) { ?>
                            <td class="text-end"><?= (int) $r['prices'][$j] === 0 ? '<span class="text-muted">-</span>' : number_format((int) $r['prices'][$j], 0, ',', '.') ?></td>
                        <?php } ?>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 hp-pick-add" data-code="<?= htmlspecialchars($r['c']) ?>">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2">
        <small class="text-muted"><?= count($rows) ?> dari <?= $total ?> komponen</small>
        <?php if ($pages > 1) { ?>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-light border hp-page-pick" data-page="<?= max(1, $page - 1) ?>" <?= $page <= 1 ? 'disabled' : '' ?>>&laquo;</button>
                <button type="button" class="btn btn-light border disabled"><?= $page ?>/<?= $pages ?></button>
                <button type="button" class="btn btn-light border hp-page-pick" data-page="<?= min($pages, $page + 1) ?>" <?= $page >= $pages ? 'disabled' : '' ?>>&raquo;</button>
            </div>
        <?php } ?>
    </div>
<?php } ?>
