<main>
    <div class="container-xl px-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center my-2 gap-2">
            <div>
                <h5 class="mb-0"><i class="fa-solid fa-hard-drive text-primary"></i> Orins Drive</h5>
                <small class="text-muted">Monitoring Syncthing per toko (langsung dari browser)</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted" id="driveUpdated"></small>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="driveLoadAll()">
                    <i class="fa-solid fa-rotate"></i> Refresh
                </button>
            </div>
        </div>

        <?php
        $configured = 0;
        foreach ($data['toko'] as $id => $tk) {
            $cfg = $data['drive'][$id] ?? null;
            if ($cfg && trim((string)($cfg['syncthing_url'] ?? '')) !== '') {
                $configured++;
            }
        }
        ?>

        <?php if ($configured == 0) { ?>
            <div class="alert alert-warning">
                Belum ada toko yang dikonfigurasi Syncthing.
                <a href="<?= PV::BASE_URL ?>Toko_Daftar" class="alert-link">Atur di Data Toko</a>.
            </div>
        <?php } ?>

        <div class="row g-3">
            <?php foreach ($data['toko'] as $id => $tk) {
                $cfg = $data['drive'][$id] ?? null;
                $url = trim((string)($cfg['syncthing_url'] ?? ''));
                if ($url === '') {
                    continue;
                } ?>
                <div class="col-12 col-xl-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-truncate">
                                <?= strtoupper(htmlspecialchars($tk['nama_toko'])) ?>
                                <small class="text-muted">#<?= $id ?></small>
                            </span>
                            <span class="badge bg-secondary" data-drive-badge="<?= $id ?>">memuat…</span>
                        </div>
                        <div class="card-body" data-drive-body="<?= $id ?>">
                            <div class="text-muted small">Menghubungi <?= htmlspecialchars($url) ?>…</div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</main>

<script>
    var driveBase = '<?= PV::BASE_URL ?>';
    var driveConfig = {};
    <?php foreach ($data['toko'] as $id => $tk) {
        $cfg = $data['drive'][$id] ?? null;
        $url = trim((string)($cfg['syncthing_url'] ?? ''));
        if ($url === '') {
            continue;
        }
        echo "driveConfig['" . (int)$id . "'] = " . json_encode([
            'id' => (int)$id,
            'nama' => $tk['nama_toko'],
            'url' => $url,
        ]) . ";\n";
    } ?>

    function driveEsc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function driveUptime(sec) {
        sec = parseInt(sec || 0, 10);
        var d = Math.floor(sec / 86400);
        var h = Math.floor((sec % 86400) / 3600);
        var m = Math.floor((sec % 3600) / 60);
        if (d > 0) return d + 'h ' + h + 'j';
        if (h > 0) return h + 'j ' + m + 'm';
        return m + 'm';
    }

    function driveBytes(b) {
        b = parseFloat(b || 0);
        if (b <= 0) return '0 B';
        var u = ['B', 'KB', 'MB', 'GB', 'TB'];
        var i = Math.floor(Math.log(b) / Math.log(1024));
        i = Math.min(i, u.length - 1);
        return (b / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1) + ' ' + u[i];
    }

    function driveStateBadge(state) {
        var map = {
            idle: 'success',
            syncing: 'primary',
            scanning: 'info',
            'sync-preparing': 'info',
            'scan-waiting': 'secondary',
            'sync-waiting': 'secondary',
            error: 'danger',
            paused: 'secondary'
        };
        var color = map[state] || 'secondary';
        return '<span class="badge bg-' + color + '-soft text-' + color + '">' + driveEsc(state || 'unknown') + '</span>';
    }

    function driveFolderHtml(f) {
        var color = f.state === 'idle' ? 'success' : (f.state === 'error' ? 'danger' : 'primary');
        return '<div class="mb-2">' +
            '<div class="d-flex justify-content-between align-items-center small">' +
            '<span class="text-truncate"><i class="fa-solid fa-folder text-warning"></i> ' + driveEsc(f.label || f.id) + '</span>' +
            driveStateBadge(f.state) +
            '</div>' +
            '<div class="progress" style="height:6px;"><div class="progress-bar bg-' + color + '" style="width:' + (f.percent || 0) + '%"></div></div>' +
            '<div class="d-flex justify-content-between text-muted" style="font-size:11px;">' +
            '<span>' + driveEsc(f.type || '') + '</span>' +
            '<span>' + (f.percent || 0) + '% &middot; sisa ' + driveBytes(f.needBytes) + (f.errors > 0 ? ' &middot; <span class="text-danger">' + f.errors + ' err</span>' : '') + '</span>' +
            '</div>' +
            '</div>';
    }

    function driveRender(id, res) {
        var body = document.querySelector('[data-drive-body="' + id + '"]');
        var badge = document.querySelector('[data-drive-badge="' + id + '"]');
        if (!body) return;

        if (!res.ok) {
            badge.className = 'badge bg-danger';
            badge.textContent = 'offline';
            body.innerHTML = '<div class="text-danger small"><i class="fa-solid fa-triangle-exclamation"></i> ' + driveEsc(res.error || 'Gagal terhubung') + '</div>';
            return;
        }

        badge.className = 'badge bg-success';
        badge.textContent = 'online';

        var html = '' +
            '<div class="row g-2 mb-2 text-sm">' +
            '<div class="col-6"><div class="text-muted" style="font-size:11px">Versi</div><div class="fw-bold">' + driveEsc(res.version || '-') + '</div></div>' +
            '<div class="col-6"><div class="text-muted" style="font-size:11px">Uptime</div><div class="fw-bold">' + driveUptime(res.uptime) + '</div></div>' +
            '<div class="col-6"><div class="text-muted" style="font-size:11px">Device terkoneksi</div><div class="fw-bold">' + res.connected + '</div></div>' +
            '<div class="col-6"><div class="text-muted" style="font-size:11px">Device ID</div><div class="fw-bold text-truncate" title="' + driveEsc(res.myID) + '" style="font-size:11px">' + driveEsc((res.myID || '').substring(0, 7)) + '…</div></div>' +
            '</div>';

        if (!res.folders || res.folders.length === 0) {
            html += '<div class="text-muted small">Tidak ada folder.</div>';
        } else {
            html += '<hr class="my-2">';
            res.folders.forEach(function(f) {
                html += driveFolderHtml(f);
            });
        }

        html += '<div class="text-muted" style="font-size:10px">via ' + driveEsc(res.source || 'browser') + '</div>';
        body.innerHTML = html;
    }

    // Semua request ke Syncthing dilakukan dari server Orins (mis. VPS via Tailscale).
    function driveProxy(id) {
        return fetch(driveBase + 'Orins_Drive/status/' + id, {
            cache: 'no-store'
        }).then(function(r) {
            return r.json();
        }).then(function(res) {
            if (res && res.ok) {
                res.source = 'server → ' + (res.url || '');
            }
            return res;
        });
    }

    function driveLoad(id) {
        var cfg = driveConfig[id];
        var badge = document.querySelector('[data-drive-badge="' + id + '"]');
        if (badge) {
            badge.className = 'badge bg-secondary';
            badge.textContent = 'memuat…';
        }

        if (!cfg || !cfg.url) {
            driveRender(id, {
                ok: false,
                error: 'URL Syncthing belum diatur'
            });
            return;
        }

        // Server yang menjangkau Syncthing (mis. VPS via Tailscale).
        driveProxy(id)
            .then(function(res) {
                if (res && res.ok) {
                    driveRender(id, res);
                    return;
                }
                driveRender(id, {
                    ok: false,
                    error: (res && res.error) ? res.error : 'Server tidak bisa menjangkau Syncthing'
                });
            })
            .catch(function() {
                driveRender(id, {
                    ok: false,
                    error: 'Gagal menghubungi server Orins'
                });
            });
    }

    function driveLoadAll() {
        document.querySelectorAll('[data-drive-body]').forEach(function(el) {
            driveLoad(el.getAttribute('data-drive-body'));
        });
        var up = document.getElementById('driveUpdated');
        if (up) {
            up.textContent = 'Diperbarui ' + new Date().toLocaleTimeString();
        }
    }

    driveLoadAll();

    if (window.__driveInterval) {
        clearInterval(window.__driveInterval);
    }
    window.__driveInterval = setInterval(driveLoadAll, 30000);
</script>
