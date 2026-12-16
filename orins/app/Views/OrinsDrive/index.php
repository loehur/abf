<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Orins | Orins Drive</title>
    <link rel="icon" type="image/x-icon" href="<?= PV::ASSETS_URL ?>assets/img/favicon.png">
    <link href="<?= PV::ASSETS_URL ?>plugins/bootstrap-5.1/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= PV::ASSETS_URL ?>plugins/fontawesome-free-6.4.0-web/css/all.css">
    <style>
        body { background: #f5f7fb; color: #1e293b; }
        .navbar-brand { font-weight: 700; }
        .card { border: 0; border-radius: .8rem; }
        .progress { height: 6px; }
        .status-dot { width: .55rem; height: .55rem; display: inline-block; border-radius: 50%; margin-right: .3rem; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container-xl px-3">
            <span class="navbar-brand mb-0"><i class="fa-solid fa-hard-drive"></i> Orins Drive</span>
            <button type="button" class="btn btn-sm btn-outline-light" onclick="driveLoadAll()"><i class="fa-solid fa-rotate"></i> Refresh</button>
        </div>
    </nav>
    <main class="container-xl px-3 py-4">
        <div class="d-flex justify-content-between align-items-end mb-3">
            <div><h1 class="h4 mb-1">Status sinkronisasi toko</h1><p class="text-muted small mb-0">Diperbarui otomatis setiap 30 detik.</p></div>
            <small id="driveUpdated" class="text-muted"></small>
        </div>
        <div class="row g-3">
            <?php foreach ($data['toko'] as $id => $toko) {
                $config = $data['drive'][$id] ?? null;
                if (!$config || trim((string)($config['syncthing_url'] ?? '')) === '') continue; ?>
                <div class="col-12 col-lg-6"><section class="card shadow-sm h-100">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                        <span class="fw-bold text-truncate"><?= htmlspecialchars(strtoupper($toko['nama_toko'])) ?></span>
                        <span class="badge bg-secondary" data-drive-badge="<?= (int)$id ?>">memuat…</span>
                    </div>
                    <div class="card-body" data-drive-body="<?= (int)$id ?>"><span class="text-muted small">Memuat status…</span></div>
                </section></div>
            <?php } ?>
        </div>
    </main>
<script>
const driveBase = <?= json_encode(PV::BASE_URL . 'OrinsDrive/status/') ?>;
const driveIds = [<?= implode(',', array_map('intval', array_keys(array_filter($data['drive'], fn($config) => trim((string)($config['syncthing_url'] ?? '')) !== '')))) ?>];
const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const bytes = value => { value = Number(value || 0); if (!value) return '0 B'; const u=['B','KB','MB','GB','TB'], i=Math.min(Math.floor(Math.log(value)/Math.log(1024)),4); return (value/Math.pow(1024,i)).toFixed(i ? 1 : 0)+' '+u[i]; };
const uptime = value => { const s=Number(value||0), d=Math.floor(s/86400), h=Math.floor(s%86400/3600), m=Math.floor(s%3600/60); return d ? `${d}h ${h}j` : h ? `${h}j ${m}m` : `${m}m`; };
function render(id, result) {
    const body=document.querySelector(`[data-drive-body="${id}"]`), badge=document.querySelector(`[data-drive-badge="${id}"]`); if (!body || !badge) return;
    if (!result.ok) { badge.className='badge bg-danger'; badge.textContent='offline'; body.innerHTML=`<div class="text-danger small"><i class="fa-solid fa-triangle-exclamation"></i> ${esc(result.error || 'Gagal terhubung')}</div>`; return; }
    badge.className='badge bg-success'; badge.textContent='online';
    let html=`<div class="row g-2 small mb-3"><div class="col-4"><div class="text-muted">Versi</div><b>${esc(result.version||'-')}</b></div><div class="col-4"><div class="text-muted">Uptime</div><b>${uptime(result.uptime)}</b></div><div class="col-4"><div class="text-muted">Device online</div><b>${Number(result.connected||0)}</b></div></div>`;
    html += result.folders?.length ? result.folders.map(f => { const color=f.state==='idle'?'success':f.state==='error'?'danger':'primary'; return `<div class="mb-3"><div class="d-flex justify-content-between small mb-1"><span class="text-truncate"><i class="fa-solid fa-folder text-warning"></i> ${esc(f.label||f.id)}</span><span class="text-${color}">${esc(f.state)}</span></div><div class="progress"><div class="progress-bar bg-${color}" style="width:${Math.max(0,Math.min(100,Number(f.percent)||0))}%"></div></div><div class="d-flex justify-content-between text-muted small mt-1"><span>${esc(f.type)}</span><span>${Number(f.percent||0)}% · sisa ${bytes(f.needBytes)}${f.errors ? ` · ${f.errors} error` : ''}</span></div></div>`; }).join('') : '<span class="text-muted small">Tidak ada folder.</span>';
    body.innerHTML=html;
}
function driveLoad(id) { const badge=document.querySelector(`[data-drive-badge="${id}"]`); if(badge) { badge.className='badge bg-secondary'; badge.textContent='memuat…'; } fetch(driveBase+id,{cache:'no-store'}).then(r=>r.json()).then(r=>render(id,r)).catch(()=>render(id,{ok:false,error:'Gagal menghubungi server Orins'})); }
function driveLoadAll() { driveIds.forEach(driveLoad); document.getElementById('driveUpdated').textContent='Diperbarui '+new Date().toLocaleTimeString('id-ID'); }
driveLoadAll(); setInterval(driveLoadAll,30000);
</script>
</body>
</html>
