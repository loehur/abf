<style>
	.topnav {
		display: flex;
		align-items: center;
		flex-wrap: nowrap;
		gap: .5rem;
		padding-left: 0;
		padding-right: .5rem;
	}

	.topnav .topnav-col {
		display: flex;
		align-items: center;
		height: 100%;
	}

	/* Kolom 1: selebar sidebar (15rem) */
	.topnav .topnav-col-left {
		flex: 0 0 15rem;
		width: 15rem;
		padding-left: .5rem;
	}

	/* Tombol Tanya AI di samping tulisan Menu */
	.topnav .tanya-ai-btn {
		display: inline-flex;
		align-items: center;
		gap: .35rem;
		margin-left: .45rem;
		padding: .28rem .62rem .28rem .55rem;
		border-radius: 999px;
		font-size: .74rem;
		font-weight: 600;
		line-height: 1;
		white-space: nowrap;
		color: #fff;
		background: linear-gradient(135deg, #0b1f3a 0%, #1d4ed8 60%, #0ea5e9 100%);
		box-shadow: 0 .15rem .45rem rgba(29, 78, 216, .35);
		text-decoration: none;
		transition: transform .12s ease, box-shadow .12s ease;
	}

	.topnav .tanya-ai-btn:hover {
		color: #fff;
		transform: translateY(-1px);
		box-shadow: 0 .25rem .6rem rgba(29, 78, 216, .45);
	}

	.topnav .tanya-ai-btn i {
		font-size: .78rem;
		color: #7dd3fc;
	}

	@media (max-width: 991.98px) {
		.topnav .tanya-ai-btn span {
			display: none;
		}

		.topnav .tanya-ai-btn {
			padding: .34rem .5rem;
		}
	}

	/* Kolom 2: sisanya */
	.topnav .topnav-col-right {
		flex: 1 1 auto;
		min-width: 0;
	}

	@media (max-width: 991.98px) {
		.topnav .topnav-col-left {
			flex: 0 1 auto;
			width: auto;
		}
	}
</style>

<nav class="topnav navbar navbar-expand shadow-sm border-1 border-bottom border-light bg-light bg-gradient pb-1" id="sidenavAccordion">
	<div class="topnav-col topnav-col-left">
		<button class="border-0 bg-transparent text-dark" id="sidebarToggle"><i class="fa-solid fa-bars"></i> Menu #<?= $this->userData['id_user'] ?></button>
		<?php if (isset($this->userData['user_tipe']) && in_array((int) $this->userData['user_tipe'], PV::TANYA_AI_PRIV)) { ?>
			<a class="tanya-ai-btn" href="<?= PV::BASE_URL ?>Tanya_AI" title="Tanya AI — tanya data &amp; cara pakai ORINS">
				<i class="fa-solid fa-wand-magic-sparkles"></i><span>Tanya AI</span>
			</a>
		<?php } ?>
	</div>
	<div class="topnav-col topnav-col-right">
		<div class="ms-auto d-flex align-items-center">
			<button type="button" class="btn btn-link text-dark text-decoration-none me-1" id="btnPusatNotifikasi" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNotifikasi" aria-controls="offcanvasNotifikasi" title="Pusat Notifikasi">
				<i class="fa-solid fa-bell"></i>
				<span class="badge rounded-pill bg-danger d-none" id="notifBadge">0</span>
			</button>
			<?php if ($this->userData['user_tipe'] <> 9) { ?>
				<a class="ps-lg-2 text-end me-2 fw-bold text-success py-2 ps-2 pe-0 rounded text-decoration-none" id="sync" href="<?= PV::BASE_URL ?>Log/sync" title="Sync + muat ulang keras (bypass cache)"><?= strtoupper($this->dToko[$this->userData['id_toko']]['inisial']) ?></a>
			<?php } else { ?>
				<a class="ps-lg-2 text-end me-2 fw-bold text-success py-2 ps-2 pe-0 rounded text-decoration-none" id="sync" href="<?= PV::BASE_URL ?>Log/sync" title="Sync + muat ulang keras (bypass cache)">SYNC</a>
			<?php } ?>
			<ul class="navbar-nav align-items-center">
			<!-- User Dropdown-->
			<?php if (in_array($this->userData['user_tipe'], PV::PRIV[100])) { ?>
				<li class="nav-item dropdown no-caret dropdown-user me-2">
					<a class="rounded bg-transparent text-decoration-none py-2 pe-3 bg-white" id="navbarDropdownUserImage" href="javascript:void(0);" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
						<b><i class="fa-solid fa-repeat"></i></b>
					</a>
					<div class="dropdown-menu dropdown-menu-end border-0 shadow animated--fade-in-up" aria-labelledby="navbarDropdownUserImage">
						<?php
						foreach ($this->dToko as $dt) {
							if ($dt['en'] == 0) {
								continue;
							} ?>
							<a class="dropdown-item sync" href="<?= PV::BASE_URL ?>Log/change_toko/<?= $dt['id_toko'] ?>"><?= $dt['nama_toko'] ?></a>
						<?php } ?>
					</div>
				</li>
			<?php } ?>
			<li class="nav-item dropdown no-caret dropdown-user me-3">
				<a class="rounded bg-transparent text-decoration-none p-2 dropdown-toggle bg-white" id="navbarDropdownUserImage" href="javascript:void(0);" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
					<b><?= strtoupper($this->userData['nama']) ?></b>
				</a>
				<div class="dropdown-menu dropdown-menu-end border-0 shadow animated--fade-in-up" aria-labelledby="navbarDropdownUserImage">
					<h6 class="dropdown-header d-flex align-items-center">
						<div class="dropdown-user-details">
							<div class="dropdown-user-details-name"><?= $this->userData['nama'] ?> #<?= $this->userData['user_tipe'] ?></div>
						</div>
					</h6>
					<div class="dropdown-divider"></div>
					<a class="dropdown-item" href="<?= PV::BASE_URL ?>Akun">
						<div class="dropdown-item-icon"><i data-feather="settings"></i></div>
						Account
					</a>
					<a class="dropdown-item" href="<?= PV::BASE_URL ?>Login_99/logout">
						<div class="dropdown-item-icon"><i data-feather="log-out"></i></div>
						Logout
					</a>
				</div>
			</li>
			</ul>
		</div>
	</div>
</nav>
