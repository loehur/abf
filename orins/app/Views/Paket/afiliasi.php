<form class="aff_form" action="<?= PV::BASE_URL ?>Paket/add/<?= $data['id_toko'] ?>/0/<?= $data['ref'] ?>" method="POST">
    <div class="modal-body px-2 bg-warning-soft">
        <div class="mb-3">
            <select class="tize loadDetail" name="id_produk" required>
                <option></option>
                <?php foreach ($data['produk'] as $dp) { ?>
                    <option value="<?= $dp['id_produk'] ?>"><?= $dp['produk'] ?></option>
                <?php } ?>
            </select>
        </div>
        <div id="detail_aff"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary" data-bs-dismiss="modal">Tambah</button>
    </div>
</form>

<script>
    $(document).ready(function() {
        $('select.tize').selectize();
    });

    $('select.loadDetail').on('change', function() {
        var produk = this.value;
        $("div#detail_aff").load('<?= PV::BASE_URL ?>Buka_Order/load_detail/' + produk);
    });

    $("form.aff_form").on("submit", function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        var $form = $(this);
        if ($form.data('submitting')) {
            return;
        }
        $form.data('submitting', true);
        var $submit = $form.find(':submit');
        $submit.prop('disabled', true);
        var idempotencyKey = Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
        var postData = $form.serialize() + '&idempotency_key=' + encodeURIComponent(idempotencyKey);

        $.ajax({
            url: $form.attr('action'),
            data: postData,
            type: $form.attr("method"),
            success: function(res) {
                if (res == 0) {
                    parent.content(<?= $data['id_pelanggan_jenis'] ?>, '<?= $data['ref'] ?>');
                } else if (res == 1) {
                    var parse = $("select[name=id_pelanggan]").val();
                    location.href = "<?= PV::BASE_URL ?>Data_Operasi/index/" + parse;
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
