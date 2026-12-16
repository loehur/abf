<?php
$row = isset($data['row']) && is_array($data['row']) ? $data['row'] : null;
$configured = !empty($data['configured']);
$apiKeySet = !empty($data['api_key_set']);
$error = trim((string) ($data['error'] ?? ''));
$today = date('Y-m-d');

$fmtDate = function ($value) {
    if ($value === null || $value === '' || $value === '0000-00-00') {
        return '-';
    }
    $ts = strtotime((string) $value);
    return $ts ? date('d M Y', $ts) : (string) $value;
};

$fmtMoney = function ($value) {
    if ($value === null || $value === '') {
        return '-';
    }
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
};

$status = $row ? strtolower((string) ($row['status'] ?? 'unknown')) : 'unknown';
$pay = $row ? strtolower((string) ($row['payment_status'] ?? '')) : '';
$dueDate = $row && !empty($row['invoice_due_date']) ? (string) $row['invoice_due_date'] : null;

// Invoice yang sudah lunas tidak boleh tampil overdue, meskipun tanggal
// jatuh temponya sudah lewat atau status lama masih tersimpan sebagai overdue.
if ($pay === 'paid' && in_array($status, ['overdue', 'grace'], true)) {
    $status = 'active';
}

$overdue = $row && $pay !== 'paid' && ($status === 'overdue' || ($dueDate !== null && $dueDate < $today));
$unpaid = $row && $pay !== '' && $pay !== 'paid';

$statusMap = [
    'active' => ['Aktif', 'success'],
    'grace' => ['Belum dibayar', 'warning'],
    'overdue' => ['Overdue', 'danger'],
    'inactive' => ['Nonaktif', 'secondary'],
    'not_found' => ['Tidak ditemukan', 'dark'],
    'error' => ['Error', 'danger'],
    'pending' => ['Memeriksa…', 'secondary'],
    'unknown' => ['Belum ada data', 'secondary'],
];
$statusInfo = $statusMap[$status] ?? [ucfirst($status), 'secondary'];
$statusLabel = $overdue ? 'Overdue' : $statusInfo[0];
$statusColor = $overdue ? 'danger' : $statusInfo[1];

$payMap = [
    'paid' => ['Lunas', 'success'],
    'unpaid' => ['Belum dibayar', 'warning'],
    'pending' => ['Menunggu pembayaran', 'warning'],
    'expired' => ['Kedaluwarsa', 'danger'],
];
$payInfo = $payMap[$pay] ?? [($pay !== '' ? ucfirst($pay) : '-'), 'secondary'];

$serviceAllowed = $row ? ((int) ($row['service_allowed'] ?? 0) === 1) : false;
$recurringActive = $row ? ((int) ($row['recurring_active'] ?? 0) === 1) : false;
$publicUrl = $row && !empty($row['public_url']) ? (string) $row['public_url'] : '';
if ($publicUrl !== '' && !preg_match('#^https?://#i', $publicUrl)) {
    $publicUrl = '';
}
$lastChecked = $row && !empty($row['last_checked_at']) ? (string) $row['last_checked_at'] : '';
$lastError = $row && !empty($row['last_error']) ? (string) $row['last_error'] : '';
$nextIssueDate = $row && !empty($row['next_issue_date']) ? (string) $row['next_issue_date'] : null;
$nextDueDate = $row && !empty($row['next_due_date']) ? (string) $row['next_due_date'] : null;
$dueDays = ($row && isset($row['due_days']) && $row['due_days'] !== null && $row['due_days'] !== '') ? (int) $row['due_days'] : null;

$cardBorder = $overdue ? 'border-danger' : ($unpaid ? 'border-warning' : '');
?>

<main>
    <div class="container-xl px-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center my-2 gap-2">
            <div>
                <h5 class="mb-0"><i class="fa-solid fa-cloud text-primary"></i> Cloud Hosting</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-<?= $statusColor ?>" id="chStatusBadge"><?= htmlspecialchars($statusLabel) ?></span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="chRefreshBtn" onclick="cloudHostingRefresh(this)">
                    <i class="fa-solid fa-rotate"></i> Cek Sekarang
                </button>
            </div>
        </div>

        <?php if (!$configured) { ?>
            <div class="alert alert-warning py-2 small mb-2">
                Integrasi invoice belum lengkap. Isi
                <code>INVOICE_API_KEY</code><?= !$apiKeySet ? ' <span class="badge bg-danger">kosong</span>' : '' ?>
                dan <code>INVOICE_SUBSCRIPTION_ID</code> di <code>app/Config/PV.php</code>, lalu deploy ulang.
            </div>
        <?php } ?>

        <?php if ($error !== '') { ?>
            <div class="alert alert-danger py-2 small mb-2" id="chErrorBox">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                <?= htmlspecialchars($error) ?>
                <?php if ($lastChecked !== '') { ?>
                    <span class="text-muted">&middot; data terakhir <?= htmlspecialchars($fmtDate($lastChecked)) ?></span>
                <?php } ?>
            </div>
        <?php } ?>

        <?php if ($status === 'not_found') { ?>
            <div class="alert alert-secondary py-2 small mb-2">
                <i class="fa-solid fa-magnifying-glass me-1"></i>
                Subscription ID tidak ditemukan pada recurring bill invoice.
                Periksa <code>INVOICE_SUBSCRIPTION_ID</code> di <code>app/Config/PV.php</code>.
            </div>
        <?php } ?>

        <?php if ($overdue) { ?>
            <div class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 mb-3" id="chOverdueBanner">
                <div class="small fw-semibold">
                    <i class="fa-solid fa-circle-exclamation me-1"></i>
                    Tagihan Cloud Hosting sudah melewati jatuh tempo.
                    <?php if ($dueDate !== null) { ?>
                        Jatuh tempo <?= htmlspecialchars($fmtDate($dueDate)) ?>.
                    <?php } ?>
                </div>
                <?php if ($publicUrl !== '') { ?>
                    <a class="btn btn-sm btn-danger" href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" rel="noopener">
                        Bayar Invoice
                    </a>
                <?php } ?>
            </div>
        <?php } elseif ($unpaid) { ?>
            <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 mb-3" id="chUnpaidBanner">
                <div class="small fw-semibold">
                    <i class="fa-solid fa-clock me-1"></i>
                    Invoice Cloud Hosting belum dibayar.
                    <?php if ($dueDate !== null) { ?>
                        Jatuh tempo <?= htmlspecialchars($fmtDate($dueDate)) ?>.
                    <?php } ?>
                </div>
                <?php if ($publicUrl !== '') { ?>
                    <a class="btn btn-sm btn-warning" href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" rel="noopener">
                        Bayar Invoice
                    </a>
                <?php } ?>
            </div>
        <?php } ?>

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <div class="card shadow-sm h-100 <?= $cardBorder ?>">
                    <div class="card-header py-2 fw-bold d-flex justify-content-between align-items-center">
                        <span>Langganan</span>
                        <span class="badge bg-<?= $statusColor ?>" id="chStatusBadgeCard"><?= htmlspecialchars($statusLabel) ?></span>
                    </div>
                    <div class="card-body py-3 small">
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Service</span>
                            <span class="fw-semibold <?= $serviceAllowed ? 'text-success' : 'text-danger' ?>" id="chServiceAllowed">
                                <?= $serviceAllowed ? 'Diizinkan' : 'Tidak diizinkan' ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Recurring</span>
                            <span class="fw-semibold" id="chRecurringActive"><?= $recurringActive ? 'Aktif' : 'Nonaktif' ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Periode</span>
                            <span class="fw-semibold"><?= htmlspecialchars(ucfirst((string) ($row['period'] ?? '-'))) ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Terakhir dicek</span>
                            <span class="fw-semibold" id="chLastChecked">
                                <?= $lastChecked !== '' ? htmlspecialchars(date('d M Y H:i', strtotime($lastChecked))) : '-' ?>
                            </span>
                        </div>
                        <?php if ($lastError !== '') { ?>
                            <div class="text-danger small mt-2" id="chLastError">
                                <i class="fa-solid fa-circle-exclamation me-1"></i><?= htmlspecialchars($lastError) ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card shadow-sm h-100 <?= $cardBorder ?>">
                    <div class="card-header py-2 fw-bold d-flex justify-content-between align-items-center">
                        <span>Invoice Terakhir</span>
                        <span class="badge bg-<?= $payInfo[1] ?>" id="chPayBadge"><?= htmlspecialchars($payInfo[0]) ?></span>
                    </div>
                    <div class="card-body py-3 small">
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Nomor</span>
                            <span class="fw-semibold" id="chInvoiceNumber"><?= htmlspecialchars((string) ($row['invoice_number'] ?? '-')) ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Terbit</span>
                            <span class="fw-semibold" id="chInvoiceIssue"><?= htmlspecialchars($fmtDate($row['invoice_issue_date'] ?? null)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Jatuh tempo</span>
                            <span class="fw-semibold <?= $overdue ? 'text-danger' : '' ?>" id="chInvoiceDue"><?= htmlspecialchars($fmtDate($dueDate)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Total</span>
                            <span class="fw-semibold" id="chInvoiceTotal"><?= htmlspecialchars($fmtMoney($row['invoice_total'] ?? null)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Sisa hari</span>
                            <span class="fw-semibold <?= $overdue ? 'text-danger' : '' ?>" id="chDaysUntilDue">
                                <?php
                                $days = ($row && isset($row['days_until_due']) && $row['days_until_due'] !== null && $row['days_until_due'] !== '')
                                    ? (int) $row['days_until_due']
                                    : null;
                                if ($pay === 'paid') {
                                    echo 'Lunas';
                                } elseif ($days === null) {
                                    echo '-';
                                } else {
                                    echo $days < 0 ? ('Lewat ' . abs($days) . ' hari') : ($days . ' hari');
                                }
                                ?>
                            </span>
                        </div>
                        <?php if ($publicUrl !== '') { ?>
                            <div class="mt-2">
                                <a class="btn btn-sm btn-outline-primary w-100" href="<?= htmlspecialchars($publicUrl) ?>" target="_blank" rel="noopener">
                                    <i class="fa-solid fa-up-right-from-square me-1"></i> Lihat / Bayar Invoice
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header py-2 fw-bold">Jadwal Berikutnya</div>
                    <div class="card-body py-3 small">
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Terbit berikutnya</span>
                            <span class="fw-semibold" id="chNextIssue"><?= htmlspecialchars($fmtDate($nextIssueDate)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Tempo (hari)</span>
                            <span class="fw-semibold"><?= $dueDays !== null ? (int) $dueDays : '-' ?></span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span class="text-muted">Jatuh tempo berikutnya</span>
                            <span class="fw-semibold" id="chNextDue"><?= htmlspecialchars($fmtDate($nextDueDate)) ?></span>
                        </div>
                        <div class="text-muted small mt-2">
                            <?php if ($row && $pay === 'paid' && $nextIssueDate !== null && $nextIssueDate > $today) { ?>
                                <i class="fa-solid fa-circle-check text-success me-1"></i>
                                Invoice sudah lunas. Pengecekan endpoint ditunda sampai tanggal terbit berikutnya.
                            <?php } elseif ($row && $nextIssueDate !== null && $nextIssueDate <= $today) { ?>
                                <i class="fa-solid fa-arrows-rotate text-primary me-1"></i>
                                Sudah masuk jadwal terbit. Status akan dicek ulang secara berkala saat idle.
                            <?php } elseif (!$row) { ?>
                                <i class="fa-solid fa-hourglass-half text-muted me-1"></i>
                                Belum ada snapshot. Pengecekan pertama berjalan otomatis saat idle.
                            <?php } else { ?>
                                <i class="fa-solid fa-circle-info text-muted me-1"></i>
                                Status mengikuti invoice terakhir dari server invoice.
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-muted small mt-3">
            Halaman ini hanya membaca status dari api invoice. Perubahan status bayar mengikuti data invoice.
        </div>
    </div>
</main>

<script>
(function () {
    var base = '<?= PV::BASE_URL ?>';
    var contentUrl = base + 'Cloud_Hosting/content';
    var refreshUrl = base + 'Cloud_Hosting/refresh';

    window.cloudHostingRefresh = function (btn) {
        if (btn) {
            btn.disabled = true;
        }
        fetch(refreshUrl + '?t=' + Date.now(), {
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) {
            return r.json();
        }).then(function (res) {
            if (btn) {
                btn.disabled = false;
            }
            if (res && res.ok) {
                reloadCloudContent();
            } else {
                alert('Gagal cek status: ' + ((res && (res.error || res.reason)) || 'error'));
            }
        }).catch(function () {
            if (btn) {
                btn.disabled = false;
            }
            alert('Gagal menghubungi server invoice');
        });
    };

    function reloadCloudContent() {
        if (typeof loadAppContent === 'function') {
            loadAppContent(contentUrl);
        } else {
            window.location.reload();
        }
    }

    if (window.__cloudHostingPageHandler) {
        window.removeEventListener('cloudhosting:update', window.__cloudHostingPageHandler);
    }
    window.__cloudHostingPageHandler = function (e) {
        if (!document.getElementById('chStatusBadgeCard')) {
            return;
        }
        if (e && e.detail && e.detail.changed && !document.hidden) {
            reloadCloudContent();
        }
    };
    window.addEventListener('cloudhosting:update', window.__cloudHostingPageHandler);

    if (typeof window.refreshPusatNotifikasi === 'function') {
        window.refreshPusatNotifikasi(false);
    }

    var dotRow = <?= json_encode($row ? [
        'status' => $row['status'] ?? '',
        'payment_status' => $row['payment_status'] ?? '',
        'invoice_issue_date' => $row['invoice_issue_date'] ?? null,
        'invoice_due_date' => $row['invoice_due_date'] ?? null,
    ] : null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    if (typeof window.setCloudHostingDot === 'function') {
        window.setCloudHostingDot(dotRow, '<?= $today ?>');
    }
})();
</script>
