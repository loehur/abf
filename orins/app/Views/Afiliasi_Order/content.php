<main>
    <div class="container px-2">
        <?php $inisial = !empty($data['id_toko']) ? strtoupper($this->dToko[$data['id_toko']]['inisial'] ?? $data['id_toko']) : ''; ?>
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb mb-0" style="font-size: .85rem;">
                <li class="breadcrumb-item active" aria-current="page"><?= $inisial !== '' ? $inisial : 'Afiliasi Order' ?></li>
            </ol>
        </nav>
        <div class="card shadow-none mb-1">
            <div class="card-body pt-2 pb-1">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: .04em;">
                        Afiliasi Order<?= $inisial !== '' ? ' - ' . $inisial : '' ?>
                    </span>
                    <span class="badge bg-secondary-soft text-secondary"><?= count($data['aff']) ?></span>
                </div>
                <?php if (empty($data['aff'])) { ?>
                    <div class="text-muted small py-2">Belum ada order afiliasi</div>
                <?php } else { ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($data['aff'] as $af) {
                            if (!isset($af['id_toko'], $af['ref'])) {
                                continue;
                            }
                            $toko = $this->dToko[$af['id_toko']]['inisial'] ?? $af['id_toko'];
                            if (isset($this->dPelangganAll[$af['id_pelanggan']])) {
                                $pelanggan = $this->dPelangganAll[$af['id_pelanggan']]['nama'];
                            } else {
                                $pelanggan = $af['id_pelanggan'];
                            } ?>
                            <a class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center" href="<?= PV::BASE_URL ?>Buka_Order_Aff/index/<?= $af['ref'] ?>">
                                <span class="fw-semibold"><?= $toko ?> #<?= strtoupper($pelanggan) ?></span>
                                <span class="text-muted small"><?= htmlspecialchars($af['ref']) ?></span>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</main>
