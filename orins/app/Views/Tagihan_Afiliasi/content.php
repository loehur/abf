<main>
    <div class="container-fluid">
        <div class="row g-2 align-items-end mx-0">
            <div class="col-auto">
                <label class="form-label small mb-0">Dari Bulan</label>
                <input id="from" type="month" min="2023-01" max="<?= date('Y-m') ?>" value="<?= date('Y-m') ?>" class="form-control form-control-sm" required>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-0">Ke Bulan</label>
                <input id="to" type="month" min="2023-01" max="<?= date('Y-m') ?>" value="<?= date('Y-m') ?>" class="form-control form-control-sm" required>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-0">Status</label>
                <select id="status" class="form-select form-select-sm">
                    <option value="unpaid" selected>Belum Lunas</option>
                    <option value="paid">Lunas</option>
                    <option value="all">Semua</option>
                </select>
            </div>
            <?php if ($data['central']) { ?>
                <div class="col-auto">
                    <label class="form-label small mb-0">Toko Asal</label>
                    <select id="id_toko" class="form-select form-select-sm" style="min-width: 200px;">
                        <option value="0">Semua toko asal</option>
                        <?php foreach ($data['affiliates'] as $a) {
                            $idt = (int) $a['id_toko']; ?>
                            <option value="<?= $idt ?>"><?= strtoupper(htmlspecialchars($this->model('Arr')->get($data['tokoList'], 'id_toko', 'nama_toko', $idt))) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-0">Toko Afiliasi</label>
                    <select id="id_afiliasi" class="form-select form-select-sm" style="min-width: 200px;">
                        <option value="0">Semua toko afiliasi</option>
                        <?php foreach ($data['tokoList'] as $t) {
                            $idt = (int) $t['id_toko']; ?>
                            <option value="<?= $idt ?>"><?= strtoupper(htmlspecialchars($t['nama_toko'])) ?></option>
                        <?php } ?>
                    </select>
                </div>
            <?php } ?>
            <div class="col-auto">
                <button onclick="cek()" class="btn btn-sm btn-primary">Cek</button>
            </div>
            <div class="col-auto">
                <button onclick="doExport()" class="btn btn-sm btn-outline-success">Export</button>
            </div>
            <div class="col-auto">
                <button onclick="doCetak()" class="btn btn-sm btn-outline-secondary">Print</button>
            </div>
        </div>
        <div id="data" class="bg-light mx-1 px-2 mt-3">
            <div class="text-muted small p-3">Pilih periode lalu klik <b>Cek</b>. Default menampilkan tagihan yang belum lunas.</div>
        </div>
    </div>
</main>

<script>
    function filterData() {
        return {
            from: $('#from').val(),
            to: $('#to').val(),
            status: $('#status').val(),
            id_toko: $('#id_toko').length ? $('#id_toko').val() : 0,
            id_afiliasi: $('#id_afiliasi').length ? $('#id_afiliasi').val() : 0
        };
    }

    function validateFilter() {
        var d = filterData();
        if (!d.from || !d.to) { alert("Lengkapi periode bulan."); return false; }
        if (d.to < d.from) { alert("Bulan akhir tidak boleh lebih awal dari bulan awal."); return false; }
        var fy = parseInt(d.from.substr(0, 4), 10), fm = parseInt(d.from.substr(5, 2), 10);
        var ty = parseInt(d.to.substr(0, 4), 10), tm = parseInt(d.to.substr(5, 2), 10);
        if ((ty - fy) * 12 + (tm - fm) > 11) { alert("Maksimal rentang 1 tahun (12 bulan)."); return false; }
        return true;
    }

    function cek() {
        if (!validateFilter()) return;
        $.post('<?= PV::BASE_URL ?>Tagihan_Afiliasi/cek_data', filterData(), function(res) {
            $('#data').html(res);
        });
    }

    function submitForm(action) {
        var d = filterData();
        var $f = $('<form>', { action: action, method: 'POST', target: '_blank' });
        $.each(d, function(k, v) { $f.append($('<input>', { type: 'hidden', name: k, value: v })); });
        $('body').append($f); $f.submit(); $f.remove();
    }
    function doExport() { if (validateFilter()) submitForm('<?= PV::BASE_URL ?>Tagihan_Afiliasi/export'); }
    function doCetak() { if (validateFilter()) submitForm('<?= PV::BASE_URL ?>Tagihan_Afiliasi/cetak'); }
</script>
