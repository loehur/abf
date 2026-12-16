<?php
$cloud = isset($data['cloud']) && is_array($data['cloud']) ? $data['cloud'] : [];
$modalId = 'cloudBlockModal' . substr(md5(uniqid('', true)), 0, 6);

$fmtDate = function ($value) {
    if ($value === null || $value === '' || $value === '0000-00-00') {
        return '-';
    }
    $ts = strtotime((string) $value);
    return $ts ? date('d M Y', $ts) : (string) $value;
};

$invoiceNumber = trim((string) ($cloud['invoice_number'] ?? ''));
if ($invoiceNumber === '') {
    $invoiceNumber = '-';
}

$dueDate = $fmtDate($cloud['invoice_due_date'] ?? null);
$total = (isset($cloud['invoice_total']) && $cloud['invoice_total'] !== null && $cloud['invoice_total'] !== '')
    ? 'Rp ' . number_format((float) $cloud['invoice_total'], 0, ',', '.')
    : '-';

$publicUrl = trim((string) ($cloud['public_url'] ?? ''));
if ($publicUrl !== '' && !preg_match('#^https?://#i', $publicUrl)) {
    $publicUrl = '';
}

$cloudUrl = PV::BASE_URL . 'Cloud_Hosting';
$homeUrl = PV::BASE_URL . 'Home';
$canViewCloud = !empty($data['can_view_cloud']);
?>

<style>
    #<?= $modalId ?> .cloud-block-hero {
        background:
            radial-gradient(circle at 85% 0%, rgba(255, 255, 255, .22), transparent 42%),
            linear-gradient(135deg, #b91c1c 0%, #7f1d1d 62%, #450a0a 100%);
    }

    #<?= $modalId ?> .cloud-block-icon {
        width: 68px;
        height: 68px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 1.75rem;
        color: #fff;
        background: rgba(255, 255, 255, .16);
        border: 1px solid rgba(255, 255, 255, .28);
        box-shadow: 0 10px 30px rgba(69, 10, 10, .28);
    }

    #<?= $modalId ?> .cloud-block-detail {
        background: #fff8f8;
        border: 1px solid #fecaca;
    }

    #<?= $modalId ?> .cloud-block-detail .row-line {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding: .35rem 0;
    }

    #<?= $modalId ?> .cloud-block-detail .row-line + .row-line {
        border-top: 1px dashed #fecaca;
    }
</style>

<div class="modal fade cloud-block-modal" id="<?= $modalId ?>" tabindex="-1" aria-labelledby="<?= $modalId ?>Title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 1.1rem;">
            <div class="cloud-block-hero text-white text-center px-4 pt-4 pb-3">
                <div class="cloud-block-icon mx-auto mb-3">
                    <i class="fa-solid fa-cloud"></i>
                </div>
                <h5 class="fw-bold mb-1" id="<?= $modalId ?>Title">Order Diblokir Sementara</h5>
                <div class="small text-white-50">Cloud Hosting &middot; tagihan belum diselesaikan</div>
            </div>

            <div class="modal-body px-4 py-3">
                <p class="text-secondary small mb-3">
                    Tagihan Cloud Hosting sudah melewati jatuh tempo. Untuk sementara,
                    pembuatan order ditahan sampai pembayaran diselesaikan.
                </p>

                <div class="cloud-block-detail rounded-3 p-3 small">
                    <div class="row-line">
                        <span class="text-muted">Invoice</span>
                        <span class="fw-semibold text-end"><?= htmlspecialchars($invoiceNumber) ?></span>
                    </div>
                    <div class="row-line">
                        <span class="text-muted">Jatuh tempo</span>
                        <span class="fw-semibold text-danger"><?= htmlspecialchars($dueDate) ?></span>
                    </div>
                    <div class="row-line">
                        <span class="text-muted">Total tagihan</span>
                        <span class="fw-semibold"><?= htmlspecialchars($total) ?></span>
                    </div>
                    <div class="row-line">
                        <span class="text-muted">Status</span>
                        <span class="badge bg-danger">Overdue</span>
                    </div>
                </div>

                <div class="small text-muted mt-3">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Order akan aktif kembali setelah status pembayaran lunas.
                </div>
                <?php if (!$canViewCloud) { ?>
                    <div class="small text-muted mt-2">
                        <i class="fa-solid fa-headset me-1"></i>
                        Hubungi tim finance untuk menyelesaikan tagihan.
                    </div>
                <?php } elseif ($publicUrl === '') { ?>
                    <div class="small text-muted mt-2">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Link pembayaran belum tersedia. Buka halaman Cloud Hosting untuk detail.
                    </div>
                <?php } ?>
            </div>

            <div class="modal-footer border-0 d-grid gap-2 px-4 pb-4 pt-0">
                <?php if ($canViewCloud) { ?>
                    <?php if ($publicUrl !== '') { ?>
                        <a class="btn btn-danger bg-gradient" href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" rel="noopener">
                            <i class="fa-solid fa-up-right-from-square me-1"></i> Bayar Invoice
                        </a>
                    <?php } ?>
                    <a class="btn btn-outline-primary" href="<?= htmlspecialchars($cloudUrl) ?>">
                        <i class="fa-solid fa-cloud me-1"></i> Lihat Cloud Hosting
                    </a>
                <?php } ?>
                <a class="btn btn-link btn-sm text-muted text-decoration-none" href="<?= htmlspecialchars($homeUrl) ?>">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var id = <?= json_encode($modalId) ?>;
    var el = document.getElementById(id);
    if (!el) {
        return;
    }

    document.querySelectorAll('.cloud-block-modal').forEach(function (old) {
        if (old === el) {
            return;
        }
        try {
            if (window.bootstrap && bootstrap.Modal) {
                var oldModal = bootstrap.Modal.getInstance(old);
                if (oldModal) {
                    oldModal.dispose();
                }
            }
        } catch (e) {}
        old.remove();
    });

    if (el.parentNode !== document.body) {
        document.body.appendChild(el);
    }

    if (!document.querySelector('.modal.show')) {
        document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
            backdrop.remove();
        });
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    }

    if (typeof bootstrap === 'undefined') {
        el.classList.add('show');
        el.style.display = 'block';
        el.style.background = 'rgba(15, 23, 42, .55)';
        return;
    }

    var modal = bootstrap.Modal.getOrCreateInstance(el, {
        backdrop: 'static',
        keyboard: false
    });
    modal.show();
})();
</script>
