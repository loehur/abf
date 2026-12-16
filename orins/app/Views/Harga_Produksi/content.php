<?php
$cart = $data['cart'] ?? [];
$jenis = $data['jenis'] ?? [];
$labelJenis = function ($j) use ($jenis) {
    $n = $jenis[$j]['pelanggan_jenis'] ?? '';
    return ($n !== '' ? $n : 'H' . $j);
};
?>
<style>
    .hp-icon {
        width: 38px; height: 38px; border-radius: 10px;
        background: #eef4ff; color: #0d6efd;
        display: flex; align-items: center; justify-content: center;
        font-size: 17px; flex: 0 0 auto;
    }
    .hp-empty {
        border: 1px dashed #cfd6e4; border-radius: 12px;
        padding: 22px 16px; text-align: center; background: #fbfcff;
    }
    .hp-empty-icon {
        width: 52px; height: 52px; border-radius: 50%;
        background: #eef4ff; color: #0d6efd; margin: 0 auto 10px;
        display: flex; align-items: center; justify-content: center; font-size: 20px;
    }
    .hp-steps .badge { font-weight: 500; }
    .hp-cart td { vertical-align: middle; }
    .hp-cart tr.hp-dirty { background: #fff8e1; }
    .hp-cart thead th { position: sticky; top: 0; z-index: 2; background: #f8f9fa; box-shadow: inset 0 -1px 0 #dee2e6; }
    .hp-cart .form-control { min-width: 96px; }
    .hp-code { font-size: 11px; word-break: break-all; }
    .hp-produk-list { max-height: 55vh; overflow-y: auto; }
    .hp-produk-list button { text-align: left; }
    .hp-sticky {
        position: sticky; bottom: 8px; z-index: 5;
        background: rgba(255, 255, 255, .97);
        border: 1px solid #dee2e6;
        backdrop-filter: blur(4px);
    }
</style>

<div class="card border-0 shadow-sm mb-2">
    <div class="card-body d-flex align-items-center justify-content-between gap-2 py-2">
        <div class="d-flex align-items-center gap-2" style="flex:1 1 0;min-width:0;">
            <div class="hp-icon"><i class="fa-solid fa-tags"></i></div>
            <div style="min-width:0;">
                <div class="fw-semibold text-truncate">Harga Barang Produksi</div>
                <div class="text-muted small text-truncate">Pilih produk, pilih komponennya, lalu ubah harga di daftar.</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <button type="button" class="btn btn-sm btn-primary bg-gradient py-1" data-bs-toggle="modal" data-bs-target="#hpModalProduksi">
                <i class="fa-solid fa-plus me-1"></i>Produksi
            </button>
            <button type="button" class="btn btn-sm btn-dark bg-gradient py-1" data-bs-toggle="modal" data-bs-target="#hpModalJasa">
                <i class="fa-solid fa-plus me-1"></i>Jasa
            </button>
            <?php if (count($cart) > 0) { ?>
                <span class="badge bg-light text-dark border ms-1"><?= count($cart) ?> komponen</span>
                <button type="button" class="btn btn-sm btn-light border py-1" id="hpClear" title="Kosongkan daftar">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            <?php } ?>
        </div>
    </div>

    <?php if (count($cart) === 0) { ?>
        <div class="card-body pt-0">
            <div class="hp-empty">
                <div class="hp-empty-icon"><i class="fa-solid fa-tags"></i></div>
                <div class="fw-semibold mb-1">Belum ada komponen di daftar</div>
                <div class="small text-muted mb-3">Klik <b>+ Produksi</b> atau <b>+ Jasa</b>, pilih produk, lalu pilih komponen harganya.</div>
                <div class="d-flex justify-content-center gap-1">
                    <button type="button" class="btn btn-sm btn-outline-primary py-1" data-bs-toggle="modal" data-bs-target="#hpModalProduksi">
                        <i class="fa-solid fa-plus me-1"></i>Produksi
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark py-1" data-bs-toggle="modal" data-bs-target="#hpModalJasa">
                        <i class="fa-solid fa-plus me-1"></i>Jasa
                    </button>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-2 mt-3 hp-steps small text-muted">
                <span class="badge bg-light text-dark border">1. Pilih produk</span>
                <span class="badge bg-light text-dark border">2. Pilih komponen</span>
                <span class="badge bg-light text-dark border">3. Ubah harga &amp; tekan P</span>
            </div>
        </div>
    <?php } ?>
</div>

<?php if (count($cart) > 0) { ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height:64vh;">
                <table class="table table-sm align-middle mb-0 hp-cart">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width:170px;">Produk</th>
                            <th style="min-width:220px;">Komponen</th>
                            <th class="text-end" style="width:120px;"><?= htmlspecialchars($labelJenis(1)) ?></th>
                            <th class="text-end" style="width:120px;"><?= htmlspecialchars($labelJenis(2)) ?></th>
                            <th class="text-end" style="width:120px;"><?= htmlspecialchars($labelJenis(3)) ?></th>
                            <th class="text-center" style="width:130px;">Berlaku</th>
                            <th style="width:40px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart as $r) {
                            $scope = $r['shared'] > 1 ? 'all' : 'one';
                            $checked = $r['shared'] > 1;
                        ?>
                            <tr class="hp-row <?= $r['empty'] ? 'hp-empty-row' : '' ?>"
                                data-pid="<?= (int) $r['p'] ?>"
                                data-code="<?= htmlspecialchars($r['c']) ?>"
                                data-label="<?= htmlspecialchars($r['label']) ?>"
                                data-produk="<?= htmlspecialchars($r['produk']) ?>"
                                data-generic="<?= $r['generic'] ? 1 : 0 ?>"
                                data-scope="<?= $scope ?>">
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($r['produk']) ?></div>
                                    <span class="badge <?= $r['is_jasa'] ? 'bg-dark' : 'bg-primary' ?>"><?= $r['is_jasa'] ? 'JASA' : 'PRODUKSI' ?></span>
                                    <small class="text-muted ms-1">#<?= (int) $r['p'] ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($r['label']) ?></div>
                                    <div class="text-muted hp-code"><?= htmlspecialchars($r['c']) ?></div>
                                    <div class="mt-1">
                                        <?php if ($r['shared'] > 0) { ?>
                                            <a href="#" class="badge bg-light text-dark border hp-usage" data-code="<?= htmlspecialchars($r['c']) ?>" data-label="<?= htmlspecialchars($r['label']) ?>">
                                                <i class="fa-solid fa-link me-1"></i>dipakai <?= $r['shared'] ?> produk
                                            </a>
                                        <?php } ?>
                                        <?php if ($r['generic']) { ?>
                                            <span class="badge bg-secondary">GENERIK</span>
                                        <?php } ?>
                                        <?php if (!empty($r['store_override'])) { ?>
                                            <span class="badge bg-info text-dark">KHUSUS TOKO</span>
                                        <?php } ?>
                                    </div>
                                </td>
                                <?php foreach ([1, 2, 3] as $j) { ?>
                                    <td class="text-end">
                                        <input type="text" inputmode="numeric" autocomplete="off"
                                            class="form-control form-control-sm text-end hp-price"
                                            data-jenis="<?= $j ?>"
                                            data-old="<?= (int) $r['prices'][$j] ?>"
                                            value="<?= (int) $r['prices'][$j] ?>">
                                    </td>
                                <?php } ?>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex align-items-center gap-1">
                                        <input class="form-check-input hp-all" type="checkbox" <?= $checked ? 'checked' : '' ?>>
                                        <small class="text-muted"><?= $r['shared'] > 1 ? $r['shared'] . ' produk' : 'produk ini' ?></small>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-light border py-0 px-2 hp-remove" title="Hapus">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="hp-sticky px-3 py-2 mt-2 rounded shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small">
            <span class="badge bg-warning text-dark" id="hpCount">0</span> perubahan belum disimpan
            <span class="text-muted ms-2 d-none d-md-inline">Switch <b>Berlaku</b> = ubah juga semua produk dengan komponen yang sama.</span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="hpReset">Reset</button>
            <button type="button" class="btn btn-sm btn-success bg-gradient px-3" id="hpProcess" disabled>
                <b>P</b> — Ubah Harga
            </button>
        </div>
    </div>
<?php } ?>

<!-- Modal pilih produk -->
<?php
$modalList = function ($id, $judul, $list, $warna) {
?>
    <div class="modal fade" id="<?= $id ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title"><i class="fa-solid fa-boxes-stacked me-1"></i>Pilih Produk <?= $judul ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="text" class="form-control form-control-sm mb-2 hp-produk-search" placeholder="Cari produk...">
                    <div class="list-group hp-produk-list">
                        <?php foreach ($list as $pr) { ?>
                            <button type="button" class="list-group-item list-group-item-action hp-add" data-id="<?= (int) $pr['id_produk'] ?>" data-nama="<?= htmlspecialchars($pr['produk']) ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><?= htmlspecialchars($pr['produk']) ?> <small class="text-muted">#<?= (int) $pr['id_produk'] ?></small></span>
                                    <i class="fa-solid fa-chevron-right text-muted small"></i>
                                </div>
                            </button>
                        <?php } ?>
                        <?php if (count($list) === 0) { ?>
                            <div class="text-muted small p-2">Tidak ada produk.</div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php };
$modalList('hpModalProduksi', 'Produksi', $data['produk'], 'bg-primary');
$modalList('hpModalJasa', 'Jasa', $data['produk_jasa'], 'bg-dark');
?>

<!-- Modal pilih komponen -->
<div class="modal fade" id="hpModalPick" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div>
                    <h6 class="modal-title mb-0 hp-pick-title">Pilih Komponen</h6>
                    <small class="text-muted hp-pick-sub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <div class="input-group input-group-sm" style="max-width:280px;">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" class="form-control hp-pick-search" placeholder="Cari komponen / kode...">
                    </div>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input hp-pick-empty" type="checkbox" id="hpPickEmpty">
                        <label class="form-check-label small" for="hpPickEmpty">belum lengkap saja</label>
                    </div>
                </div>
                <div class="hp-pick-body">
                    <div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat komponen...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal konfirmasi -->
<div class="modal fade" id="hpModalConfirm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title"><i class="fa-solid fa-check-double me-1"></i>Konfirmasi Perubahan Harga</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th>Komponen</th>
                                <th>Tier</th>
                                <th class="text-end">Harga</th>
                                <th>Berlaku</th>
                            </tr>
                        </thead>
                        <tbody id="hpConfirmBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <div class="me-auto small text-muted" id="hpConfirmInfo"></div>
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-sm btn-success" id="hpConfirmGo">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pemakaian komponen -->
<div class="modal fade" id="hpModalUsage" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title"><i class="fa-solid fa-link me-1"></i>Produk yang Memakai Komponen</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-2 hp-usage-code"></div>
                <div class="hp-usage-body"></div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__hpApp) { window.__hpApp.reload(); return; }
        const BASE = '<?= PV::BASE_URL ?>Harga_Produksi/';
        const changes = new Map(); // pid|code|jenis -> {p,c,t,h,scope,label,produk,old}
        const pick = { pid: 0, nama: '', page: 1, q: '', empty: 0 };
        let modalConfirm = null;

        function fmt(n) {
            n = String(n === null || n === undefined ? '' : n).replace(/[^0-9]/g, '');
            return n === '' ? '' : String(parseInt(n, 10));
        }

        function toast(msg, cls) {
            const el = document.createElement('div');
            el.className = 'alert ' + (cls || 'alert-success') + ' py-2 px-3 shadow-sm';
            el.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:2000;';
            el.innerHTML = msg;
            document.body.appendChild(el);
            setTimeout(function () { el.remove(); }, 4000);
        }

        function key(e) { return e.p + '|' + e.c + '|' + e.t; }

        function rowInfo(inp) {
            const tr = inp.closest('tr');
            return {
                pid: parseInt(tr.dataset.pid, 10),
                code: tr.dataset.code,
                label: tr.dataset.label || tr.dataset.code,
                produk: tr.dataset.produk || '',
                scope: tr.dataset.scope || 'one'
            };
        }

        function updateRow(tr) {
            let dirty = false;
            tr.querySelectorAll('.hp-price').forEach(function (inp) {
                if (String(inp.value) !== String(inp.dataset.old)) { dirty = true; }
            });
            tr.classList.toggle('hp-dirty', dirty);
        }

        function addChange(inp) {
            const info = rowInfo(inp);
            const t = parseInt(inp.dataset.jenis, 10);
            const v = inp.value === '' ? 0 : parseInt(inp.value, 10);
            const oldV = parseInt(inp.dataset.old, 10);
            const e = { p: info.pid, c: info.code, t: t, h: v, scope: info.scope, label: info.label, produk: info.produk, old: oldV };
            if (v === oldV) {
                changes.delete(key(e));
            } else {
                changes.set(key(e), e);
            }
        }

        function refreshBar() {
            const n = changes.size;
            const el = document.getElementById('hpCount');
            if (el) { el.textContent = n; }
            const btn = document.getElementById('hpProcess');
            if (btn) { btn.disabled = n === 0; }
        }

        function applyState() {
            document.querySelectorAll('tr.hp-row').forEach(function (tr) {
                const pid = tr.dataset.pid, code = tr.dataset.code;
                let scope = tr.dataset.scope;
                tr.querySelectorAll('.hp-price').forEach(function (inp) {
                    const k = pid + '|' + code + '|' + inp.dataset.jenis;
                    if (changes.has(k)) {
                        inp.value = changes.get(k).h;
                        scope = changes.get(k).scope;
                    }
                });
                tr.dataset.scope = scope;
                const cb = tr.querySelector('.hp-all');
                if (cb) { cb.checked = (scope !== 'one'); }
                updateRow(tr);
            });
        }

        function reloadCart() {
            fetch(BASE + 'content', { credentials: 'same-origin' })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    const box = document.getElementById('content');
                    if (!box) { location.reload(); return; }
                    box.innerHTML = html;
                    applyState();
                    refreshBar();
                });
        }

        function post(url, data) {
            const fd = new URLSearchParams();
            Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
            return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' } })
                .then(function (r) { return r.json(); });
        }

        function loadPicker() {
            const body = document.querySelector('.hp-pick-body');
            if (!body || !pick.pid) { return; }
            body.style.opacity = .5;
            fetch(BASE + 'components/' + pick.pid + '?q=' + encodeURIComponent(pick.q) + '&page=' + pick.page + '&empty=' + pick.empty, { credentials: 'same-origin' })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    body.innerHTML = html;
                    body.style.opacity = 1;
                });
        }

        function openPicker(pid, nama) {
            pick.pid = pid;
            pick.nama = nama;
            pick.page = 1;
            pick.q = '';
            pick.empty = 0;
            document.querySelector('.hp-pick-title').textContent = 'Pilih Komponen — ' + nama;
            document.querySelector('.hp-pick-sub').textContent = 'Klik + untuk menambahkan komponen ke daftar.';
            document.querySelector('.hp-pick-search').value = '';
            document.querySelector('.hp-pick-empty').checked = false;
            document.querySelector('.hp-pick-body').innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat komponen...</div>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('hpModalPick')).show();
            loadPicker();
        }

        // ---------- event ----------
        document.addEventListener('input', function (ev) {
            const t = ev.target;
            if (t.classList.contains('hp-price')) {
                t.value = fmt(t.value);
                updateRow(t.closest('tr'));
                addChange(t);
                refreshBar();
            }
        });

        document.addEventListener('change', function (ev) {
            const t = ev.target;
            if (t.classList.contains('hp-all')) {
                const tr = t.closest('tr');
                tr.dataset.scope = t.checked ? 'all' : 'one';
                tr.querySelectorAll('.hp-price').forEach(function (inp) { addChange(inp); });
                refreshBar();
            }
            if (t.classList.contains('hp-pick-empty')) {
                pick.empty = t.checked ? 1 : 0;
                pick.page = 1;
                loadPicker();
            }
        });

        let timer = null;
        document.addEventListener('keyup', function (ev) {
            const t = ev.target;
            if (t.classList.contains('hp-produk-search')) {
                const q = t.value.toLowerCase();
                t.nextElementSibling.querySelectorAll('.hp-add').forEach(function (b) {
                    b.style.display = b.textContent.toLowerCase().indexOf(q) >= 0 ? '' : 'none';
                });
                return;
            }
            if (t.classList.contains('hp-pick-search')) {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    pick.q = t.value;
                    pick.page = 1;
                    loadPicker();
                }, 350);
            }
        });

        document.addEventListener('click', function (ev) {
            if (ev.target.closest('#hpClear')) {
                if (!confirm('Kosongkan daftar komponen?')) { return; }
                post(BASE + 'clear', {}).then(function () { changes.clear(); refreshBar(); reloadCart(); });
                return;
            }

            if (ev.target.closest('#hpReset')) {
                changes.clear();
                refreshBar();
                reloadCart();
                return;
            }

            if (ev.target.closest('#hpProcess')) {
                if (changes.size === 0) { return; }
                const body = document.getElementById('hpConfirmBody');
                body.innerHTML = '';
                let n = 0;
                changes.forEach(function (e) {
                    n++;
                    const scopeText = e.scope === 'one' ? 'produk ini' : (e.scope === 'gen' ? 'generik (semua)' : 'semua produk');
                    body.insertAdjacentHTML('beforeend',
                        '<tr><td class="small">' + e.produk + '</td>' +
                        '<td class="small"><div>' + e.label + '</div><div class="text-muted hp-code">' + e.c + '</div></td>' +
                        '<td>H' + e.t + '</td>' +
                        '<td class="text-end">' + e.old + ' &rarr; <b>' + e.h + '</b></td>' +
                        '<td class="small">' + scopeText + '</td></tr>');
                });
                document.getElementById('hpConfirmInfo').textContent = n + ' perubahan';
                bootstrap.Modal.getOrCreateInstance(document.getElementById('hpModalConfirm')).show();
                return;
            }

            if (ev.target.closest('#hpConfirmGo')) {
                const goBtn = document.getElementById('hpConfirmGo');
                const items = Array.from(changes.values()).map(function (e) {
                    return { p: e.p, c: e.c, t: e.t, h: e.h, scope: e.scope };
                });
                if (items.length === 0) { return; }
                goBtn.disabled = true;
                goBtn.textContent = 'Menyimpan...';
                fetch(BASE + 'save', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ items: items })
                }).then(function (r) { return r.json(); }).then(function (j) {
                    goBtn.disabled = false;
                    goBtn.textContent = 'Simpan';
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('hpModalConfirm')).hide();
                    if (!j.ok) {
                        alert('Gagal: ' + (j.errors && j.errors.length ? j.errors.join('\n') : (j.error || 'unknown')));
                        return;
                    }
                    changes.clear();
                    refreshBar();
                    reloadCart();
                    toast('<i class="fa-solid fa-circle-check me-1"></i> Tersimpan. ' + j.updated + ' perubahan, ' + j.affected + ' baris harga.');
                }).catch(function () {
                    goBtn.disabled = false;
                    goBtn.textContent = 'Simpan';
                    alert('Gagal menghubungi server.');
                });
                return;
            }

            const add = ev.target.closest('.hp-add');
            if (add) {
                const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById(add.closest('.modal').id));
                modal.hide();
                openPicker(parseInt(add.dataset.id, 10), add.dataset.nama || '');
                return;
            }

            const pickAdd = ev.target.closest('.hp-pick-add');
            if (pickAdd) {
                pickAdd.disabled = true;
                post(BASE + 'add', { id_produk: pick.pid, code: pickAdd.dataset.code }).then(function (j) {
                    pickAdd.disabled = false;
                    if (!j.ok) { alert(j.error || 'Gagal menambahkan'); return; }
                    if (j.dupe) { toast('<i class="fa-solid fa-circle-info me-1"></i> Komponen sudah ada di daftar.', 'alert-warning'); return; }
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('hpModalPick')).hide();
                    reloadCart();
                    toast('<i class="fa-solid fa-circle-check me-1"></i> Komponen ditambahkan.');
                });
                return;
            }

            const pg = ev.target.closest('.hp-page-pick');
            if (pg) {
                pick.page = parseInt(pg.dataset.page, 10) || 1;
                loadPicker();
                return;
            }

            const usage = ev.target.closest('.hp-usage');
            if (usage) {
                ev.preventDefault();
                const box = document.querySelector('#hpModalUsage .hp-usage-body');
                document.querySelector('#hpModalUsage .hp-usage-code').textContent = usage.dataset.label + ' — ' + usage.dataset.code;
                box.innerHTML = '<div class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Memuat...</div>';
                bootstrap.Modal.getOrCreateInstance(document.getElementById('hpModalUsage')).show();
                fetch(BASE + 'usage?code=' + encodeURIComponent(usage.dataset.code), { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (!j.ok) { box.innerHTML = '<div class="text-danger small">' + (j.error || 'Gagal memuat') + '</div>'; return; }
                        let html = '<div class="small mb-2">Dipakai <b>' + j.count + '</b> produk' + (j.generic ? ' (+ baris generik)' : '') + '.</div>';
                        html += '<div class="list-group list-group-flush">';
                        j.produk.forEach(function (p) {
                            html += '<div class="list-group-item px-0 py-1 d-flex justify-content-between"><span class="small">' + p.produk + ' <span class="text-muted">#' + p.id_produk + '</span></span><span class="badge ' + (p.pj === 0 ? 'bg-primary' : 'bg-dark') + '">' + (p.pj === 0 ? 'Produksi' : 'Jasa') + '</span></div>';
                        });
                        html += '</div>';
                        box.innerHTML = html;
                    });
                return;
            }

            const rm = ev.target.closest('.hp-remove');
            if (rm) {
                const tr = rm.closest('tr');
                post(BASE + 'remove', { id_produk: tr.dataset.pid, code: tr.dataset.code }).then(function () {
                    [1, 2, 3].forEach(function (t) {
                        changes.delete(tr.dataset.pid + '|' + tr.dataset.code + '|' + t);
                    });
                    refreshBar();
                    reloadCart();
                });
                return;
            }
        });

        window.__hpApp = { reload: function () { applyState(); refreshBar(); } };
        applyState();
        refreshBar();
    })();
</script>
