<label class="badge bg-success ms-1 mb-0 rounded-0 mt-1">Data Stok</label>
<div class="border pt-2 px-1 mx-1">
    <?php if (count($data['stok']) == 0) { ?>
        <div class="row mb-2 mx-1 text-sm border-bottom">
            <div class="col text-center px-1 mb-2">
                Stok Kosong
            </div>
        </div>
    <?php } else { ?>
        <?php foreach ($data['stok'] as $key => $d) { ?>
            <?php if ($d['qty'] > 0) { ?>
                <form id="<?= $key ?>" action="<?= PV::BASE_URL ?>Stok_Transfer/add_mutasi/<?= $data['ref'] ?>" method="POST">
                    <div class="row mb-2 mx-1 text-sm border-bottom">
                        <div class="col text-center px-1 mb-2 text-end" id="col_qty">
                            <input type="hidden" min="1" value="<?= $d['qty'] ?>" readonly class="text-center border-bottom border-0" name="qty" style="text-transform: uppercase;">
                            <span><?= $d['qty'] ?></span>
                        </div>
                        <div class="col-auto px-1 mb-2 text-center">
                            <input type="hidden" name="sds" value="<?= $d['sds'] ?>">
                            <input type="hidden" name="kode" value="<?= $d['id_barang'] ?>">
                            <input type="hidden" name="sds_" value="<?= $d['sds'] == 1 ? "SDS" : "" ?>" readonly class="border-bottom border-0 text-center">
                            <span><?= $d['sds'] == 1 ? "SDS" : "ABF" ?></span>
                        </div>
                        <div class="col-auto px-1 mb-2">
                            <input type="hidden" name="sn" value="<?= $d['sn'] ?>" readonly class="border-bottom border-0 w-100">
                            <input type="hidden" name="sn_" value="<?= $d['sn'] == "" ? "-" : $d['sn'] ?>" readonly class="border-bottom border-0 w-100">
                            <span><?= $d['sn'] == "" ? "-" : $d['sn'] ?></span>
                        </div>
                        <div class="col-auto text-end px-1 mb-2 text-end" id="col_qty">
                            <input id="qty" required type="float" min="1" value="<?= strlen($d['sn']) > 0 ? 1 : "" ?>" max="<?= $d['qty'] ?>" class="px-2 text-center border-bottom border-0" name="qty" style="text-transform: uppercase;">
                        </div>
                        <div class="col-auto pe-0 text-end mb-2">
                            <button type="submit" class="btn btn-sm btn-outline-success">Add</button>
                        </div>
                    </div>
                </form>
            <?php } else { ?>
                <?php if ($d['sn'] == "") { ?>
                    <div class="row mb-2 mx-1 text-sm border-bottom">
                        <div class="col text-center px-1 mb-2">
                            Stok Kosong
                        </div>
                    </div>
                <?php } ?>
            <?php } ?>
        <?php } ?>
    <?php } ?>
</div>

<script>
    $("form").on("submit", function(e) {
        e.preventDefault();
        var form = $(this);
        if (form.data('submitting')) {
            return;
        }

        form.data('submitting', true);
        form.find('button[type=submit]').prop('disabled', true);
        var id = form.attr('id');
        $.ajax({
            url: form.attr('action'),
            data: form.serialize(),
            type: form.attr("method"),
            success: function(result) {
                if (result == 0) {
                    $("#" + id).remove();
                    $('#list_transfer').load('<?= PV::BASE_URL ?>Stok_Transfer/list_transfer/<?= $data['ref'] ?>');
                } else {
                    alert(result)
                }
            },
            error: function() {
                alert('Jaringan bermasalah atau server tidak merespons. Silakan coba lagi.');
            },
            complete: function() {
                form.data('submitting', false);
                form.find('button[type=submit]').prop('disabled', false);
            },
        });
    });
</script>
