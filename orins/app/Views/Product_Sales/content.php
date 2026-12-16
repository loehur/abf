<link rel="stylesheet" href="<?= PV::ASSETS_URL ?>css/selectize.bootstrap3.min.css" rel="stylesheet" />

<main>
    <div class="container">
        <div class="row g-2 align-items-end mx-0">
            <div class="col-auto">
                <label class="form-label small mb-0">Produk</label>
                <select id="id_produk" class="tize" style="width: 280px;">
                    <option value=""></option>
                    <?php foreach ($data['produk'] as $p) { ?>
                        <option value="<?= (int) $p['id_produk'] ?>"><?= htmlspecialchars(strtoupper($p['produk'])) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-0">Dari Bulan</label>
                <input id="from" type="month" min="2023-01" max="<?= date('Y-m') ?>" value="<?= date('Y-m') ?>" class="form-control form-control-sm" required>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-0">Ke Bulan</label>
                <input id="to" type="month" min="2023-01" max="<?= date('Y-m') ?>" value="<?= date('Y-m') ?>" class="form-control form-control-sm" required>
            </div>
            <div class="col-auto">
                <button onclick="cek()" class="btn btn-sm btn-primary">Cek</button>
            </div>
            <div class="col-auto">
                <button onclick="doExport()" class="btn btn-sm btn-outline-success">Export</button>
            </div>
            <div class="col-auto">
                <button onclick="doExportPelanggan()" class="btn btn-sm btn-outline-success">Export Pelanggan</button>
            </div>
            <div class="col-auto">
                <button onclick="doPrintPelanggan()" class="btn btn-sm btn-outline-secondary">Print Pelanggan</button>
            </div>
            <div class="col-auto">
                <button onclick="doCetak()" class="btn btn-sm btn-outline-secondary">Print</button>
            </div>
        </div>
        <div id="data" class="bg-light mx-1 px-2 mt-3">
            <div class="text-muted small p-3">Pilih produk dan rentang bulan, lalu klik <b>Cek</b>. Maksimal rentang 1 tahun.</div>
        </div>
    </div>
</main>

<script>
    $(document).ready(function() {
        $('select.tize').selectize();
    });

    function validateFilter() {
        var id = $('#id_produk').val();
        var f = $('#from').val();
        var t = $('#to').val();

        if (!id) {
            alert("Pilih produk terlebih dahulu.");
            return false;
        }
        if (!f || !t) {
            alert("Lengkapi periode bulan.");
            return false;
        }
        if (t < f) {
            alert("Bulan akhir tidak boleh lebih awal dari bulan awal.");
            return false;
        }

        var fy = parseInt(f.substr(0, 4), 10);
        var fm = parseInt(f.substr(5, 2), 10);
        var ty = parseInt(t.substr(0, 4), 10);
        var tm = parseInt(t.substr(5, 2), 10);
        var diff = (ty - fy) * 12 + (tm - fm);
        if (diff > 11) {
            alert("Maksimal rentang 1 tahun (12 bulan).");
            return false;
        }
        return true;
    }

    function cek() {
        if (!validateFilter()) {
            return;
        }
        $.post('<?= PV::BASE_URL ?>Product_Sales/cek_data', {
            id_produk: $('#id_produk').val(),
            from: $('#from').val(),
            to: $('#to').val()
        }, function(res) {
            $('#data').html(res);
        });
    }

    function submitForm(action) {
        var $f = $('<form>', {
            action: action,
            method: 'POST',
            target: '_blank'
        });
        $f.append($('<input>', {
            type: 'hidden',
            name: 'id_produk',
            value: $('#id_produk').val()
        }));
        $f.append($('<input>', {
            type: 'hidden',
            name: 'from',
            value: $('#from').val()
        }));
        $f.append($('<input>', {
            type: 'hidden',
            name: 'to',
            value: $('#to').val()
        }));
        $('body').append($f);
        $f.submit();
        $f.remove();
    }

    function doExport() {
        if (validateFilter()) {
            submitForm('<?= PV::BASE_URL ?>Product_Sales/export');
        }
    }

    function doExportPelanggan() {
        if (validateFilter()) {
            submitForm('<?= PV::BASE_URL ?>Product_Sales/export_pelanggan');
        }
    }

    function doPrintPelanggan() {
        if (validateFilter()) {
            submitForm('<?= PV::BASE_URL ?>Product_Sales/cetak_pelanggan');
        }
    }

    function doCetak() {
        if (validateFilter()) {
            submitForm('<?= PV::BASE_URL ?>Product_Sales/cetak');
        }
    }
</script>
