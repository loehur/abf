<link rel="stylesheet" href="<?= PV::ASSETS_URL ?>css/selectize.bootstrap3.min.css" rel="stylesheet" />
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<meta name="viewport" content="width=490, user-scalable=no">
	<meta name="description" content="" />
	<meta name="author" content="" />
	<title>Orins | <?= $data['title'] ?></title>
	<link href="<?= PV::ASSETS_URL ?>css/styles.css" rel="stylesheet" />
	<link rel="stylesheet" href="<?= PV::ASSETS_URL ?>plugins/bootstrap-5.1/bootstrap.min.css" rel="stylesheet" />
	<link rel="icon" type="image/x-icon" href="<?= PV::ASSETS_URL ?>assets/img/favicon.png" />
	<script src="<?= PV::ASSETS_URL ?>js/feather.min.js" crossorigin="anonymous"></script>

	<link rel="stylesheet" href="<?= PV::ASSETS_URL ?>plugins/fontawesome-free-6.4.0-web/css/all.css" rel="stylesheet">
	<link href="<?= PV::ASSETS_URL ?>plugins/toggle/css/bootstrap-toggle.min.css" rel="stylesheet">

	<?php $fontStyle = "system-ui, -apple-system, \"Segoe UI\", Roboto, Arial, sans-serif;" ?>

	<style>
		html {
			height: 100%;
		}

		html .table {
			font-family: <?= $fontStyle ?>;
		}

		html .content {
			font-family: <?= $fontStyle ?>;
		}

		html body {
			font-family: <?= $fontStyle ?>;
		}

		.selectize-control {
			padding: 0px;
		}

		.selectize-input {
			border: none;
		}

		.selectize-input::after {
			visibility: hidden;
		}

		main {
			margin-bottom: 20px;
		}

		.col-t {
			line-height: 100%;
		}

		.selectize-dropdown .option,
		.selectize-dropdown [data-selectable],
		.selectize-dropdown .optgroup-header {
			padding: 6px 15px !important;
		}

		input:focus,
		.form-select:focus,
		.btn:focus,
		select:focus,
		textarea,
		input.form-control:focus {
			outline: none !important;
			outline-width: 0 !important;
			box-shadow: none;
			-moz-box-shadow: none;
			-webkit-box-shadow: none;
		}

		input::-webkit-outer-spin-button,
		input::-webkit-inner-spin-button {
			display: none;
		}
	</style>
</head>

<?php
$t = $data['title'];
$openPrioritasMenu = str_contains($t, "SPK - Lanjutan");
?>

<body class="nav-fixed">
	<?php include_once('topnav.php'); ?>
	<?php include_once('menu.php'); ?>
	<?php include_once('notifikasi_offcanvas.php'); ?>
	<script src="<?= PV::ASSETS_URL ?>js/jquery-3.7.0.min.js"></script>
	<script src="<?= PV::ASSETS_URL ?>js/selectize.min.js"></script>
	<script src="<?= PV::ASSETS_URL ?>plugins/bootstrap-5.1/bootstrap.bundle.min.js"></script>
	<script>
	(function() {
		function removeOrphanBackdrops() {
			document.querySelectorAll('.modal-backdrop').forEach(function(b) {
				b.remove();
			});
			if (!document.querySelector('.modal.show')) {
				document.body.classList.remove('modal-open');
				document.body.style.removeProperty('overflow');
				document.body.style.removeProperty('padding-right');
			}
		}

		/**
		 * Bersihkan modal Bootstrap yang sangkut (backdrop / body.modal-open).
		 * Dipakai sebelum AJAX ganti #content, dan sebagai safety net global.
		 */
		window.cleanupBootstrapModals = function() {
			if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
				document.querySelectorAll('.modal').forEach(function(el) {
					var inst = bootstrap.Modal.getInstance(el);
					if (inst) {
						try {
							inst.hide();
						} catch (e) {}
						try {
							inst.dispose();
						} catch (e) {}
					}
					el.classList.remove('show');
					el.style.display = 'none';
					el.setAttribute('aria-hidden', 'true');
					el.removeAttribute('aria-modal');
					el.removeAttribute('role');
				});
			}
			removeOrphanBackdrops();
		};

		// Setelah modal tutup normal: pastikan tidak ada backdrop sisa
		document.addEventListener('hidden.bs.modal', function() {
			setTimeout(removeOrphanBackdrops, 10);
		});

		// Saat modal dibuka lagi, bersihkan aria-hidden yang mungkin tertinggal
		// dari cleanupBootstrapModals() agar tidak bentrok dengan elemen yang fokus.
		document.addEventListener('show.bs.modal', function(e) {
			if (e.target && e.target.removeAttribute) {
				e.target.removeAttribute('aria-hidden');
			}
		});

		// Escape darurat jika overlay sangkut tanpa modal terbuka
		document.addEventListener('keydown', function(e) {
			if (e.key !== 'Escape') {
				return;
			}
			if (!document.querySelector('.modal.show') && (
				document.querySelector('.modal-backdrop') || document.body.classList.contains('modal-open')
			)) {
				removeOrphanBackdrops();
			}
		});

		// Klik backdrop yatim (tanpa .modal.show) → bersihkan
		document.addEventListener('click', function(e) {
			if (!e.target || !e.target.classList || !e.target.classList.contains('modal-backdrop')) {
				return;
			}
			if (!document.querySelector('.modal.show')) {
				removeOrphanBackdrops();
			}
		}, true);
	})();
	</script>
	<script src="<?= PV::ASSETS_URL ?>js/scripts.js"></script>
	<script>
	$("a#sync").click(function(e) {
		e.preventDefault();
		sync();
	});

	function hardReload() {
		var go = function() {
			var url = new URL(window.location.href);
			url.searchParams.set('_r', String(Date.now()));
			window.location.replace(url.toString());
		};
		var clearCaches = Promise.resolve();
		if (window.caches && typeof caches.keys === 'function') {
			clearCaches = caches.keys().then(function(keys) {
				return Promise.all(keys.map(function(k) {
					return caches.delete(k);
				}));
			}).catch(function() {});
		}
		var clearSw = Promise.resolve();
		if (navigator.serviceWorker && typeof navigator.serviceWorker.getRegistrations === 'function') {
			clearSw = navigator.serviceWorker.getRegistrations().then(function(regs) {
				return Promise.all(regs.map(function(r) {
					return r.unregister();
				}));
			}).catch(function() {});
		}
		Promise.all([clearCaches, clearSw]).then(go).catch(go);
	}

	function sync() {
		$.ajax({
			url: $("a#sync").attr('href') + ( ($("a#sync").attr('href') || '').indexOf('?') >= 0 ? '&' : '?' ) + '_r=' + Date.now(),
			type: "GET",
			cache: false,
			success: function() {
				hardReload();
			},
			error: function() {
				hardReload();
			}
		});
	}

	$("a.sync").click(function(e) {
		e.preventDefault();
		$.ajax({
			url: $(this).attr('href'),
			type: "GET",
			cache: false,
			success: function() {
				sync();
			},
		});
	});

	(function() {
		var NOTIF_INTERVAL_MS = 300000; // 5 menit
		var pollUrl = '<?= PV::BASE_URL ?>Notifikasi/poll?t=' + encodeURIComponent(<?= json_encode($t) ?>);
		var $body = $('#notifOffcanvasBody');
		var $badge = $('#notifBadge');
		var $toggle = $('#prioritasToggle');
		var $panel = $('#collapsePrioritas');
		var $submenu = $('#prioritasSubmenu');
		var polling = false;

		function setPrioritasOpen(open) {
			if ($toggle.length === 0 || $panel.length === 0) {
				return;
			}
			$toggle.toggleClass('collapsed', !open);
			$toggle.toggleClass('active', open);
			$toggle.attr('aria-expanded', open ? 'true' : 'false');
			$panel.toggleClass('show', open);
			if (!open) {
				$panel[0].style.height = '';
			}
		}

		function applyPrioritasBadge(count) {
			var $prioBadge = $('#menuPrioritasBadge');
			if ($prioBadge.length === 0) {
				return;
			}
			if (count > 0) {
				$prioBadge.text(count).removeClass('d-none');
			} else {
				$prioBadge.addClass('d-none');
			}
		}

		function applyNotifBadge(count) {
			if (count > 0) {
				$badge.text(count > 99 ? '99+' : count).removeClass('d-none');
			} else {
				$badge.addClass('d-none');
			}
		}

		function applyPollResponse(response) {
			if (!response || String(response).indexOf('pusatNotifikasiPayload') === -1) {
				return false;
			}
			$body.html(response);

			var $payload = $('#pusatNotifikasiPayload');
			var notifCount = parseInt($payload.attr('data-notif-count') || 0, 10);
			applyNotifBadge(notifCount);

			var $prioItems = $payload.find('#menuPrioritasItems');
			if ($prioItems.length && $submenu.length) {
				$submenu.html($prioItems.prop('outerHTML'));
				applyPrioritasBadge(parseInt($prioItems.attr('data-count') || 0, 10));
			}

			if (typeof feather !== 'undefined') {
				feather.replace();
			}
			return true;
		}

		function loadPusatNotifikasi(showLoading) {
			if (polling) {
				return;
			}
			polling = true;
			if (showLoading) {
				$body.html('<div class="text-muted small py-2">Memuat...</div>');
			}
			$.ajax({
				url: pollUrl,
				type: 'GET',
				cache: false,
				success: function(response) {
					if (!applyPollResponse(response)) {
						if (showLoading) {
							$body.html('<div class="text-danger small py-2">Gagal memuat notifikasi</div>');
						}
					}
				},
				error: function() {
					if (showLoading) {
						$body.html('<div class="text-danger small py-2">Gagal memuat notifikasi</div>');
					}
				},
				complete: function() {
					polling = false;
				}
			});
		}

		// Dipakai script Cloud Hosting untuk menyegarkan badge lonceng setelah status berubah.
		window.refreshPusatNotifikasi = loadPusatNotifikasi;

		if ($toggle.length && $panel.length) {
			$toggle.on('click', function(e) {
				e.preventDefault();
				var opening = !$panel.hasClass('show');
				setPrioritasOpen(opening);
				if (opening && $submenu.children().length === 0) {
					$submenu.html('<span class="nav-link py-1 text-muted ps-3">Memuat...</span>');
					loadPusatNotifikasi(false);
				}
			});
		}

		$('#offcanvasNotifikasi').on('show.bs.offcanvas', function() {
			loadPusatNotifikasi(true);
		});

		$(function() {
			loadPusatNotifikasi(<?= !empty($openPrioritasMenu) ? 'true' : 'false' ?>);
			setInterval(function() {
				loadPusatNotifikasi(false);
			}, NOTIF_INTERVAL_MS);
		});
	})();

	(function() {
		var base = '<?= PV::BASE_URL ?>';

		function closeMobileSidenav() {
			if (window.innerWidth < 992 && document.body.classList.contains('sidenav-toggled')) {
				document.body.classList.remove('sidenav-toggled');
				localStorage.setItem('sb|sidebar-toggle', 'false');
			}
		}

		function closeNotifOffcanvas() {
			var oc = document.getElementById('offcanvasNotifikasi');
			if (oc && typeof bootstrap !== 'undefined') {
				var inst = bootstrap.Offcanvas.getInstance(oc);
				if (inst) {
					inst.hide();
				}
			}
		}

		$(document).on('click', '#layoutSidenav a.nav-link[href^="' + base + '"], #offcanvasNotifikasi a[href^="' + base + '"]', function(e) {
			var href = $(this).attr('href');
			if (!href || href.indexOf('javascript') === 0) {
				return;
			}

			// Tutup menu overlay (mobile) saat pilih halaman — dulu otomatis karena full reload
			closeMobileSidenav();
			closeNotifOffcanvas();

			if (typeof appNavigateFromHref === 'function' && appNavigateFromHref(href)) {
				e.preventDefault();
				$('#layoutSidenav a.nav-link.active').removeClass('active');
				$(this).addClass('active');
			}
		});
		window.addEventListener('popstate', function(ev) {
			if (ev.state && ev.state.href && typeof appNavigateFromHref === 'function') {
				appNavigateFromHref(ev.state.href);
			}
		});
	})();
	</script>
	<?php if (isset($this->userData['user_tipe']) && in_array($this->userData['user_tipe'], PV::PRIV[0])) { ?>
	<script>
	(function() {
		var waStatusUrl = '<?= PV::BASE_URL ?>Orins_Waserver/refresh';
		var waStatusInterval = 60000;
		var waStatusTimer = null;
		var waStatusBusy = false;
		var waStatusTouchAt = 0;

		function waStatusSchedule() {
			if (waStatusTimer) {
				clearTimeout(waStatusTimer);
			}
			waStatusTimer = setTimeout(waStatusPoll, waStatusInterval);
		}

		function waStatusActivity() {
			var now = Date.now();
			if (now - waStatusTouchAt < 1000) {
				return;
			}
			waStatusTouchAt = now;
			waStatusSchedule();
		}

		['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(function(evt) {
			document.addEventListener(evt, waStatusActivity, { passive: true });
		});

		function waStatusEscape(s) {
			return String(s === null || s === undefined ? '' : s)
				.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
		}

		function waStatusApply(rows) {
			var map = {};
			(rows || []).forEach(function(r) {
				map[String(r.session || '')] = r;
			});
			document.querySelectorAll('tr[data-wa-session]').forEach(function(tr) {
				var r = map[tr.getAttribute('data-wa-session')];
				if (!r) {
					return;
				}
				var connected = Number(r.connected) === 1;
				var status = String(r.status || '');
				var cls = connected ? 'success' : (status === 'NOT_SYNCED' ? 'secondary' : 'danger');
				var txt = connected ? 'terhubung' : (status ? status.toLowerCase() : 'terputus');
				var badge = tr.querySelector('.wa-status .badge');
				if (badge) {
					badge.className = 'badge bg-' + cls;
					badge.textContent = txt;
				}
				var dev = tr.querySelector('.wa-device');
				if (dev) {
					dev.innerHTML = r.device ? waStatusEscape(r.device) : '<span class="text-muted">-</span>';
				}
			});
		}

		function waStatusPoll() {
			waStatusTimer = null;
			if (document.hidden || waStatusBusy) {
				waStatusSchedule();
				return;
			}
			waStatusBusy = true;
			fetch(waStatusUrl, {
				cache: 'no-store',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function(r) {
				return r.json();
			}).then(function(res) {
				if (res && res.ok && res.rows) {
					if (window.requestIdleCallback) {
						window.requestIdleCallback(function() {
							waStatusApply(res.rows);
						}, { timeout: 2000 });
					} else {
						waStatusApply(res.rows);
					}
				}
			}).catch(function() {}).then(function() {
				waStatusBusy = false;
			});
		}

		waStatusSchedule();
	})();
	</script>
	<?php } ?>
	<?php
	$cloudAccess = [];
	if (defined('PV::PRIV')) {
		foreach ([0, 5] as $cloudGroup) {
			if (isset(PV::PRIV[$cloudGroup]) && is_array(PV::PRIV[$cloudGroup])) {
				$cloudAccess = array_merge($cloudAccess, PV::PRIV[$cloudGroup]);
			}
		}
	}
	?>
	<?php if (isset($this->userData['user_tipe']) && in_array($this->userData['user_tipe'], $cloudAccess)) { ?>
	<script>
	(function() {
		var cloudUrl = '<?= PV::BASE_URL ?>Cloud_Hosting/poll';
		var cloudBaseMs = 65000;
		var cloudJitterMs = 15000;
		var cloudTimer = null;
		var cloudBusy = false;
		var cloudTouchAt = 0;

		function cloudSchedule() {
			if (cloudTimer) {
				clearTimeout(cloudTimer);
			}
			// Sengaja tidak tepat 60 detik agar tidak bentrok dengan poll lain.
			cloudTimer = setTimeout(cloudPoll, cloudBaseMs + Math.floor(Math.random() * cloudJitterMs));
		}

		function cloudActivity() {
			var now = Date.now();
			if (now - cloudTouchAt < 1000) {
				return;
			}
			cloudTouchAt = now;
			cloudSchedule();
		}

		function setCloudDot(row, today) {
			var dot = document.getElementById('cloudHostingMenuDot');
			var link = document.getElementById('menuCloudHosting');
			if (!dot || !link) {
				return;
			}

			var paid = row && String(row.payment_status || '') === 'paid';
			var overdue = row && !paid && (String(row.status || '') === 'overdue' || (row.invoice_due_date && row.invoice_due_date < today));
			var unpaid = row && !paid && row.payment_status && row.payment_status !== 'paid' && row.invoice_issue_date && row.invoice_issue_date <= today;
			var show = overdue || unpaid;

			if (show) {
				dot.classList.remove('d-none');
				dot.className = 'badge rounded-pill ms-1 ' + (overdue ? 'bg-danger' : 'bg-warning text-dark');
				dot.textContent = '!';
			} else {
				dot.classList.add('d-none');
			}
			link.classList.toggle('text-danger', !!overdue);
			link.classList.toggle('fw-bold', !!overdue);
		}

		window.setCloudHostingDot = setCloudDot;

		function applyCloudResult(res) {
			if (!res || !res.ok) {
				return;
			}

			setCloudDot(res.row || null, res.today || '');

			try {
				window.dispatchEvent(new CustomEvent('cloudhosting:update', { detail: res }));
			} catch (e) {}

			if (res.changed && typeof window.refreshPusatNotifikasi === 'function') {
				window.refreshPusatNotifikasi(false);
			}
		}

		function cloudPoll() {
			cloudTimer = null;
			if (document.hidden || cloudBusy) {
				cloudSchedule();
				return;
			}

			cloudBusy = true;
			fetch(cloudUrl, {
				cache: 'no-store',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			}).then(function(r) {
				return r.json();
			}).then(function(res) {
				applyCloudResult(res);
			}).catch(function() {}).then(function() {
				cloudBusy = false;
				cloudSchedule();
			});
		}

		['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(function(evt) {
			document.addEventListener(evt, cloudActivity, { passive: true });
		});
		document.addEventListener('visibilitychange', function() {
			if (!document.hidden) {
				cloudSchedule();
			}
		});

		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', cloudSchedule);
		} else {
			cloudSchedule();
		}
	})();
	</script>
	<?php } ?>
	<?php if (isset($_SESSION['flash_modal'])) {
		$flash_modal = $_SESSION['flash_modal'];
		unset($_SESSION['flash_modal']); ?>
		<div id="flashModalOverlay" style="position:fixed;inset:0;z-index:1090;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;padding:1rem;">
			<div class="card shadow" style="max-width:420px;width:100%;border-radius:.5rem;">
				<div class="card-header py-2 fw-bold">Informasi</div>
				<div class="card-body"><?= htmlspecialchars($flash_modal) ?></div>
				<div class="card-footer text-end py-2">
					<button type="button" class="btn btn-primary btn-sm" onclick="var el=document.getElementById('flashModalOverlay'); if(el){el.parentNode.removeChild(el);}">OK</button>
				</div>
			</div>
		</div>
	<?php } ?>
</body>

</html>