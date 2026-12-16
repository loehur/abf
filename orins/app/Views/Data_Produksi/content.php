<style>
    tr:hover {
        background-color: ghostwhite;
    }

    .cs-chip {
        transition: all .12s ease-in-out;
    }

    .cs-chip:hover {
        filter: brightness(0.96);
        transform: translateY(-1px);
        box-shadow: 0 .15rem .4rem rgba(0, 0, 0, .12);
    }
</style>
<main>
    <div class="bg-white w-100">
        <div class="p-2 rounded bg-light ms-2 mb-2 me-1 border pb-0" style="max-width: 1000px;">
            <div class="row mb-1">
                <div class="col-auto pe-0">
                    <input type="text" placeholder="Cari Pelanggan..." id="myInput" class="form-control form-control-sm">
                </div>
            </div>
            <div class="row">
                <div class="col">
                    <form id="main">
                        <div class="d-flex flex-wrap align-items-center gap-1 pt-1">
                            <span class="cs-semua cs-chip badge bg-light text-dark border border-secondary rounded-pill px-2 py-1" style="cursor: pointer;">
                                <i class="fa-solid fa-layer-group me-1"></i>Semua
                            </span>
                            <?php
                            $cs_colors = ['primary', 'success', 'danger', 'cyan', 'secondary', 'purple', 'pink', 'teal', 'indigo', 'blue', 'green', 'orange', 'red'];
                            $cs_ci = 0;
                            foreach ($data['cs'] as $dc) {
                                $cs = $data['karyawan'][$dc]['nama'];
                                $cs_color = $cs_colors[$cs_ci % count($cs_colors)];
                                $cs_ci++; ?>
                                <span class="<?= $dc ?> myInput2 cs-chip badge bg-<?= $cs_color ?>-soft text-<?= $cs_color ?> border border-<?= $cs_color ?>-soft rounded-pill px-2 py-1" data-cs="<?= ucwords($cs) ?>" style="cursor: pointer;">
                                    <i class="fa-solid fa-user me-1"></i><?= ucwords($cs) ?><span class="badge bg-<?= $cs_color ?> rounded-pill ms-1" id="<?= $dc ?>"></span>
                                </span>
                            <?php }
                            ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php $cs_arr = [] ?>
    <?php $cs_arr_data = [] ?>
    <small>
        <div class="mx-2 rounded px-2">
            <div class="row">
                <?php
                $refs_not_ready = [];
                $refs_ready = [];
                foreach ($data['order'] as $ref => $dos) {
                    $is_ready = false;
                    if (isset($data['data_ref'][$ref]['ready_cs']) && (int)$data['data_ref'][$ref]['ready_cs'] !== 0) {
                        $is_ready = true;
                    } else {
                        foreach ($dos as $do) {
                            if ($do['id_afiliasi'] <> 0 && $do['id_afiliasi'] == $this->userData['id_toko'] && $do['ready_aff_cs'] <> 0) {
                                $is_ready = true;
                                break;
                            }
                        }
                    }
                    if ($is_ready) {
                        $refs_ready[$ref] = $dos;
                    } else {
                        $refs_not_ready[$ref] = $dos;
                    }
                }

                $ready_sort = [];
                foreach ($refs_ready as $ref => $dos) {
                    $ready_ts = "";
                    if (isset($data['data_ref'][$ref]['ready_cs']) && (int)$data['data_ref'][$ref]['ready_cs'] !== 0) {
                        $ready_ts = $data['data_ref'][$ref]['ready_date'] ?? '';
                    } else {
                        foreach ($dos as $row) {
                            if (!empty($row['ready_aff_cs']) && ($row['ready_aff_date'] ?? '') > $ready_ts) {
                                $ready_ts = $row['ready_aff_date'];
                            }
                        }
                    }
                    $ready_sort[$ref] = $ready_ts;
                }
                uksort($refs_ready, function ($a, $b) use ($ready_sort) {
                    return strcmp($ready_sort[$b], $ready_sort[$a]);
                });
                $refs_ready = array_slice($refs_ready, 0, 30, true);

                $not_ready_sort = [];
                foreach ($refs_not_ready as $ref => $dos) {
                    $min_insert = "";
                    foreach ($dos as $row) {
                        if ($min_insert === "" || ($row['insertTime'] ?? '') < $min_insert) {
                            $min_insert = $row['insertTime'];
                        }
                    }
                    $not_ready_sort[$ref] = $min_insert;
                }
                uksort($refs_not_ready, function ($a, $b) use ($not_ready_sort) {
                    return strcmp($not_ready_sort[$a], $not_ready_sort[$b]);
                });
                ?>
                <div class="col px-0 overflow-auto mt-2" style="max-width: 500px;height: 700px;">
                    <?php foreach ($refs_not_ready as $ref => $dos) {
                        $count_cs = true;
                        include __DIR__ . '/item.php';
                    } ?>
                </div>
                <div class="col px-0 overflow-auto mt-2" style="max-width: 500px;height: 700px;">
                    <?php foreach ($refs_ready as $ref => $dos) {
                        $count_cs = false;
                        include __DIR__ . '/item.php';
                    } ?>
                </div>
            </div>
        </div>
    </small>
</main>
<?php $cs_json = json_encode($cs_arr) ?>

<form action="<?= PV::BASE_URL; ?>Data_Produksi/ready" method="POST">
    <div class="modal" id="exampleModal4">
        <div class="modal-dialog modal-sm">
            <div class="modal-content" style="height: 450px;">
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col">
                                <label class=" form-label">Karyawan</label>
                                <input type="hidden" id="ref" name="ref">
                                <select class="form-select tize" name="staf_id" required>
                                    <option></option>
                                    <?php foreach ($data['karyawan_toko'] as $k) { ?>
                                        <option value="<?= $k['id_karyawan'] ?>"><?= ucwords($k['nama']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <div class="form-check">
                                    <input class="form-check-input" name="notif" type="checkbox" value="1" id="flexCheckChecked" checked>
                                    <label class="form-check-label" for="flexCheckChecked">
                                        Infokan ke Customer
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class=" form-label">Pengiriman</label>
                                <input type="hidden" id="ref" name="ref">
                                <select class="form-select tize" name="expedisi" required>
                                    <option value="0">-</option>
                                    <?php foreach ($data['ea'] as $ea) { ?>
                                        <option value="<?= $ea['id'] ?>"><?= ucwords($ea['name']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-dark w-100 bg-gradient"><i class="fa-solid fa-check-double"></i> Ready</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="modal" id="modalOrder" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="min-height: 20px;">
            <div class="modal-header">
                <h5 class="modal-title">Data Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" id="cekOrder"></div>
        </div>
    </div>
</div>


<script>
    var cs_json = '<?= $cs_json ?>';
    var cs_data = JSON.parse(cs_json);

    cs_show();

    if (window.__csShowInterval) {
        clearInterval(window.__csShowInterval);
    }
    window.__csShowInterval = setInterval(cs_show, 1000);

    function cs_show() {
        $("span.myInput2").addClass('d-none');
        Object.keys(cs_data).forEach(function(key) {
            if (cs_data[key] > 0) {
                $("span." + key).removeClass('d-none');
                $("span#" + key).html(cs_data[key]);
            } else {
                $("span." + key).remove();
            }
        })
    }

    $(document).ready(function() {
        $('select.tize').selectize();
    });

    var ref = "";
    var cs = 0;

    $("span.btnReady").click(function() {
        ref = $(this).attr("data-ref");
        cs = $(this).attr("data-cs");
        $("table").removeClass("table-secondary");
        $("table." + ref).addClass("table-secondary");
        $("input#ref").val(ref);
    })

    $("form").on("submit", function(e) {
        e.preventDefault();
        $.ajax({
            url: $(this).attr('action'),
            data: $(this).serialize(),
            type: $(this).attr("method"),
            success: function(res) {
                if (res == 0) {
                    content();
                } else {
                    alert(res);
                }
            }
        });
    });

    $("#myInput").on("keyup", function() {
        var input = this.value;
        var filter = input.toLowerCase();
        var nodes = document.getElementsByClassName('target');

        if (filter.length > 0) {
            for (i = 0; i < nodes.length; i++) {
                if (nodes[i].innerText.toLowerCase().includes(filter)) {
                    nodes[i].style.display = "table";
                } else {
                    nodes[i].style.display = "none";
                }
            }
        } else {
            for (i = 0; i < nodes.length; i++) {
                nodes[i].style.display = "table";
            }
        }
    });

    $(".myInput2").on("click", function() {
        var input = $(this).attr('data-cs') + ",";
        var filter = input.toLowerCase();
        var nodes = document.getElementsByClassName('target');

        if (filter.length > 0) {
            for (i = 0; i < nodes.length; i++) {
                if (nodes[i].innerText.toLowerCase().includes(filter)) {
                    nodes[i].style.display = "table";
                } else {
                    nodes[i].style.display = "none";
                }
            }
        } else {
            for (i = 0; i < nodes.length; i++) {
                nodes[i].style.display = "table";
            }
        }
    });

    $(".cs-semua").on("click", function() {
        $("#myInput").val("");
        var nodes = document.getElementsByClassName('target');
        for (i = 0; i < nodes.length; i++) {
            nodes[i].style.display = "table";
        }
    });

    $('.cekOrder').click(function() {
        var ref = $(this).attr("data-ref");
        $("div#cekOrder").html('');
        $("div#cekOrder").load('<?= PV::BASE_URL ?>Load/spinner/2', function() {
            $("div#cekOrder").load('<?= PV::BASE_URL ?>Cek/order/' + ref);
        });
    });
</script>