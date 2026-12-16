<?php
$notif_c = (int) ($data['notif_c'] ?? 0);
$cashier_c = (int) ($data['notif_cashier_c'] ?? 0);
$cs_c = (int) ($data['notif_cs_c'] ?? 0);
$driver_c = (int) ($data['notif_driver_c'] ?? 0);
$cloud_c = (int) ($data['notif_cloud_c'] ?? 0);
$can_prioritas = !empty($data['can_prioritas']);
$can_cloud = !empty($data['can_cloud']);
$notifs_cashier = $data['notifs_cashier'] ?? [];
$notifs_cs = $data['notifs_cs'] ?? [];
$notifs_driver = $data['notifs_driver'] ?? [];
$notifs_cloud = $data['notifs_cloud'] ?? [];

$renderNotifList = function (array $items, int $count, string $emptyLabel) {
	if ($count > 0 && count($items) > 0) {
		foreach ($items as $n) {
			$canOpen = !isset($n['can_open']) || !empty($n['can_open']);
			$title = htmlspecialchars($n['title'] ?? '');
			$body = htmlspecialchars($n['body'] ?? '');
			$link = htmlspecialchars($n['link'] ?? '#');
			$level = (string) ($n['level'] ?? '');
			$linkClass = $level === 'danger' ? 'text-danger' : 'text-dark';
			if ($canOpen) { ?>
			<a class="d-block text-decoration-none border-bottom py-2 px-1 <?= $linkClass ?>" href="<?= $link ?>">
				<div class="fw-semibold" style="font-size: .9rem;"><?= $title ?></div>
				<?php if ($body !== '') { ?>
					<div class="text-muted small"><?= $body ?></div>
				<?php } ?>
			</a>
			<?php } else { ?>
			<div class="border-bottom py-2 px-1 text-muted" title="Privilege kasir diperlukan untuk membuka" style="cursor: not-allowed; opacity: .75;">
				<div class="fw-semibold" style="font-size: .9rem;"><?= $title ?></div>
				<?php if ($body !== '') { ?>
					<div class="small"><?= $body ?></div>
				<?php } ?>
				<div class="small"><i class="fa-solid fa-lock me-1"></i>Hanya kasir yang dapat membuka</div>
			</div>
			<?php }
		}
	} else { ?>
		<div class="text-muted small py-2 px-1"><?= htmlspecialchars($emptyLabel) ?></div>
	<?php }
};
?>
<div id="pusatNotifikasiPayload" data-notif-count="<?= $notif_c ?>">
	<?php if ($can_cloud) { ?>
	<section class="mb-3">
		<div class="d-flex align-items-center justify-content-between mb-2">
			<span class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: .04em;">
				<i class="fa-solid fa-cloud me-1"></i>Cloud Hosting
			</span>
			<?php if ($cloud_c > 0) { ?>
				<span class="badge bg-danger rounded-pill"><?= $cloud_c ?></span>
			<?php } ?>
		</div>
		<div id="notifCloudList">
			<?php $renderNotifList($notifs_cloud, $cloud_c, 'Tidak ada tagihan Cloud Hosting'); ?>
		</div>
	</section>

	<hr class="my-3">
	<?php } ?>

	<section class="mb-3">
		<div class="d-flex align-items-center justify-content-between mb-2">
			<span class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: .04em;">Cashier</span>
			<?php if ($cashier_c > 0) { ?>
				<span class="badge bg-danger rounded-pill"><?= $cashier_c ?></span>
			<?php } ?>
		</div>
		<div id="notifCashierList">
			<?php $renderNotifList($notifs_cashier, $cashier_c, 'Belum ada notifikasi cashier'); ?>
		</div>
	</section>

	<hr class="my-3">

	<section class="mb-3">
		<div class="d-flex align-items-center justify-content-between mb-2">
			<span class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: .04em;">Customer Service</span>
			<?php if ($cs_c > 0) { ?>
				<span class="badge bg-danger rounded-pill"><?= $cs_c ?></span>
			<?php } ?>
		</div>
		<div id="notifCsList">
			<?php $renderNotifList($notifs_cs, $cs_c, 'Belum ada notifikasi CS'); ?>
		</div>
	</section>

	<hr class="my-3">

	<section>
		<div class="d-flex align-items-center justify-content-between mb-2">
			<span class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: .04em;">Driver</span>
			<?php if ($driver_c > 0) { ?>
				<span class="badge bg-danger rounded-pill"><?= $driver_c ?></span>
			<?php } ?>
		</div>
		<div id="notifDriverList">
			<?php $renderNotifList($notifs_driver, $driver_c, 'Belum ada notifikasi driver'); ?>
		</div>
	</section>

	<?php if ($can_prioritas) { ?>
		<div id="notifPrioritasSync" class="d-none" aria-hidden="true">
			<?php include __DIR__ . '/prioritas.php'; ?>
		</div>
	<?php } ?>
</div>
