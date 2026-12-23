<div class="mb-1">
    <div class="row px-2">
        <div class="col">
            <table class="table table-sm m-0 p-0">
                <?php if (count($data['stok']) == 0) { ?>
                    <tr>
                        <td><span class="text-danger">Stok Kosong</span></td>
                    </tr>
                <?php } ?>
                <?php foreach ($data['stok'] as $ds) { ?>
                    <tr>
                        <td class="text-end">
                            <?= $ds['sds'] == 1 ? "SDS" : "ABF" ?>
                        </td>
                        <td class="text-end">
                            <form action="<?= PV::BASE_URL ?>Paket/add_barang/<?= $data['ref'] ?>" class="mb-0" method="POST">
                                <input type="hidden" name="kode" value="<?= $ds['id_barang'] ?>">
                                <input type="hidden" name="sds" value="<?= $ds['sds'] ?>">
                                <input type="number" style="width: 50px;" value="1" name="qty" class="border-0 h-100 rounded text-center"> <button data-bs-dismiss="modal" type="submit" class="btn btn-sm btn-primary">Tambah</button>
                            </form>
                        </td>
                    </tr>
                <?php
                } ?>
            </table>
        </div>
        <div class="ok"></div>
    </div>
</div>
<?php foreach ($data as $key => $d) { ?>
    <div class="row mx-0">
        <div class="col px-0 mb-2" style="min-width: 200px;">

        </div>
    </div>
<?php  } ?>

<script>
    $("form").on("submit", function(e) {
        $(".modal").hide();
        e.preventDefault();
        e.stopImmediatePropagation();
        var $form = $(this);
        if ($form.data('submitting')) {
            return;
        }
        $form.data('submitting', true);
        var $submit = $form.find(':submit');
        $submit.prop('disabled', true);
        $.ajax({
            url: $form.attr('action'),
            data: $form.serialize(),
            type: $form.attr("method"),
            success: function(res) {
                if (res == 0) {
                    content(<?= $data['id_pelanggan_jenis'] ?>, <?= json_encode((string) $data['ref']) ?>);
                } else {
                    alert(res);
                    $form.data('submitting', false);
                    $submit.prop('disabled', false);
                }
            },
            error: function() {
                $form.data('submitting', false);
                $submit.prop('disabled', false);
                alert('Gagal mengirim data. Silakan coba lagi.');
            }
        });
    });
</script>
