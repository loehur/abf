<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=500, user-scalable=no">
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Orins | Cek Order</title>
    <link href="<?= PV::ASSETS_URL ?>css/styles.css" rel="stylesheet" />
    <link rel="stylesheet" href="<?= PV::ASSETS_URL ?>plugins/bootstrap-5.1/bootstrap.min.css" rel="stylesheet" />
    <link rel="icon" type="image/x-icon" href="<?= PV::ASSETS_URL ?>assets/img/favicon.png" />
    <script src="<?= PV::ASSETS_URL ?>js/feather.min.js" crossorigin="anonymous"></script>

    <link rel="stylesheet" href="<?= PV::ASSETS_URL ?>plugins/fontawesome-free-6.4.0-web/css/all.css" rel="stylesheet">
    <link href="<?= PV::ASSETS_URL ?>plugins/toggle/css/bootstrap-toggle.min.css" rel="stylesheet">

</head>

<?php $fontStyle = "system-ui, -apple-system, \"Segoe UI\", Roboto, Arial, sans-serif;" ?>

<style>
    html {
        height: 100%;
    }

    html .table {
        font-family: <?= $fontStyle ?>;
    }

    html .content {
        font-family: <?= $fontStyle ?>;
    }

    html body {
        font-family: <?= $fontStyle ?>;
    }

    main {
        margin-bottom: 20px;
    }

    .col-t {
        line-height: 100%;
    }

    .td-auto {
        width: 1px;
        white-space: nowrap;
    }

    .status-cards {
        margin-top: 1rem;
        padding: 0 0.25rem 0.5rem;
    }

    .status-card {
        height: 100%;
        border-radius: 0.5rem;
        padding: 0.75rem 0.85rem;
        background: #fff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    .status-card-label {
        font-size: 10px;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #6c757d;
        margin-bottom: 0.15rem;
    }

    .status-card-value {
        font-size: 0.95rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .status-card-icon {
        width: 2rem;
        height: 2rem;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .status-card-lunas .status-card-icon {
        background: rgba(25, 135, 84, 0.12);
        color: #198754;
    }

    .status-card-belum .status-card-icon {
        background: rgba(220, 53, 69, 0.12);
        color: #dc3545;
    }

    .status-card-tuntas .status-card-icon {
        background: rgba(25, 135, 84, 0.12);
        color: #198754;
    }

    .status-card-berjalan .status-card-icon {
        background: rgba(13, 110, 253, 0.12);
        color: #0d6efd;
    }
</style>
</head>

<main class="container overflow-auto" style="max-width: 900px;height: 700px;">
    <div class="row mt-1 mx-0 pb-2">
        <?php
        $id_pelanggan = $data['id_pelanggan'];
        $no_pelanggan = $data['pelanggan'][$id_pelanggan]['no_hp'];
        $arr_tuntas = [];
        $loadRekap = [];

        $user_id = 0;

        foreach ($data['refs'] as $ref) {
        ?>
            <div class="col px-1 text-sm" style="min-width:400px;">
                <?php
                $no = 0;
                $bill = 0;
                $ambil = false;
                $ambil_all = true;

                $lunas = false;
                $verify_payment = 0;
                $pending_bayar = false;

                $dibayar = 0;
                $showMutasi = "";
                $xtraDiskon = 0;

                foreach ($data['kas'] as $dk) {
                    if ($dk['ref_transaksi'] == $ref) {
                        if ($dk['status_mutasi'] == 0 || $dk['status_mutasi'] == 1) {
                            $dibayar += $dk['jumlah'];
                        }
                        if ($dk['status_mutasi'] == 0) {
                            $pending_bayar = true;
                        }

                        if ($dk['metode_mutasi'] == 1 && $dk['status_setoran'] == 1) {
                            $verify_payment += $dk['jumlah'];
                        }

                        if (($dk['metode_mutasi'] == 2 || $dk['metode_mutasi'] == 3 || $dk['metode_mutasi'] == 4) && $dk['status_mutasi'] == 1) {
                            $verify_payment += $dk['jumlah'];
                        }

                        $metod = "";
                        switch ($dk['metode_mutasi']) {
                            case 1:
                                $metod = "Tunai";
                                break;
                            case 2:
                                $n_office = $dk['note_office'];
                                $metod = "NonTunai";
                                break;
                            case 3:
                                $n_office = $dk['note_office'];
                                $metod = "Afiliasi";
                                if (strlen($n_office) > 0) {
                                    $metod = "Afiliasi-" . $n_office;
                                }
                                break;
                            case 4:
                                $metod = "Saldo";
                                break;
                        }

                        $bayar = $dk['bayar'];
                        $kembali = $dk['kembali'];
                        if ($kembali > 0) {
                            $kembali_text = " (" . number_format($bayar) . "-" . number_format($kembali) . ")";
                        } else {
                            $kembali_text = '';
                        }

                        switch ($dk['status_mutasi']) {
                            case 0:
                                $statusP = "<small class='text-warning'>Office Checking</small> ";
                                $jumlahShow = "-Rp" . number_format($dk['jumlah']) . "<br>";
                                break;
                            case 1:
                                $statusP = '<small><i class="fa-solid fa-check text-success"></i></small> ';
                                $jumlahShow = "-Rp" . number_format($dk['jumlah']) . "<br>";
                                break;
                            default:
                                $statusP = '<small><span class="text-danger">' . $dk['note_batal'] . '</span> <i class="fa-solid fa-xmark text-danger"></i></small> ';
                                $jumlahShow = "<del>-Rp" . number_format($dk['jumlah']) . "</del><br>";
                                break;
                        }

                        if (isset($data['payment_account'][$dk['pa']]['payment_account'])) {
                            $payment_account = strtoupper($data['payment_account'][$dk['pa']]['payment_account']) . " ";
                        } else {
                            $payment_account = "";
                        }

                        $showMutasi .= "<small>" . $metod . "#" . $dk['id_kas'] . " " . $payment_account . $dk['note'] . " " . $statusP . $kembali_text . "</small> " . $jumlahShow;
                    }
                }

                $showSurcharge = "";
                if (isset($data['charge'][$ref])) {
                    foreach ($data['charge'][$ref] as $ds) {
                        if ($ds['cancel'] == 0) {
                            $bill += $ds['jumlah'];
                            $charge[$ref] = $ds['jumlah'];
                            $showSurcharge .= "<span class='text-primary'><small>Surcharge#" . $ds['id'] . "</small> Rp" . number_format($ds['jumlah']) . "</span><br>";
                        } else {
                            $showMutasi .= "<span><small>Surcharge#" . $ds['id'] . " <span class='text-danger'>" . $ds['cancel_reason'] . " <i class='fa-solid fa-xmark'></i></span></small> <del>Rp" . number_format($ds['jumlah']) . "</del></span><br>";
                        }
                    }
                }

                foreach ($data['diskon'] as $ds) {
                    if ($ds['ref_transaksi'] == $ref) {
                        if ($ds['cancel'] == 0) {
                            $xtraDiskon += $ds['jumlah'];
                            $dibayar += $ds['jumlah'];
                            $verify_payment += $ds['jumlah'];
                            if (in_array($this->userData['user_tipe'], PV::PRIV[2])) {
                                if (isset($data['order'][$ref]) && is_array($data['order'][$ref])) {
                                    foreach ($data['order'][$ref] as $do) {
                                        if ($do['ref'] == $ref) {
                                            if ($do['tuntas'] == 0) {
                                                $showMutasi .= "<span class='text-success'><small>XtraDiskon#" . $ds['id_diskon'] . "</small> -Rp" . number_format($ds['jumlah']) . "<br></span>";
                                                break;
                                            } else {
                                                $showMutasi .= "<span class='text-success'><small>XtraDiskon#" . $ds['id_diskon'] . "</small> -Rp" . number_format($ds['jumlah']) . "<br></span>";
                                                break;
                                            }
                                        }
                                    }
                                }
                                if (isset($data['mutasi'][$ref]) && is_array($data['mutasi'][$ref])) {
                                    foreach ($data['mutasi'][$ref] as $do) {
                                        if ($do['ref'] == $ref) {
                                            if ($do['tuntas'] == 0) {
                                                $showMutasi .= "<span class='text-success'><small>XtraDiskon#" . $ds['id_diskon'] . "</small> -Rp" . number_format($ds['jumlah']) . "<br></span>";
                                                break;
                                            } else {
                                                $showMutasi .= "<span class='text-success'><small>XtraDiskon#" . $ds['id_diskon'] . "</small> -Rp" . number_format($ds['jumlah']) . "<br></span>";
                                                break;
                                            }
                                        }
                                    }
                                }
                            } else {
                                $showMutasi .= "<span class='text-success'><small>XtraDiskon#" . $ds['id_diskon'] . "</small> -Rp" . number_format($ds['jumlah']) . "<br></span>";
                            }
                        } else {
                            $showMutasi .= "<span><small>XtraDiskon#" . $ds['id_diskon'] . " <span class='text-danger'>" . $ds['cancel_reason'] . " <i class='fa-solid fa-xmark'></i></span></small> <del>-Rp" . number_format($ds['jumlah']) . "</del><br></span>";
                        }
                    }
                }
                ?>
                <div class="pt-2 ps-0 pe-0">
                    <div class="border p-0">
                        <small>
                            <table class="table table-sm mb-0 text-sm">
                                <?php
                                $pelanggan = $data['pelanggan'][$id_pelanggan]['nama'];

                                $in_toko = "";
                                $dh = $data['head'][$ref];

                                $cs = $this->dKaryawanAll[$dh['cs']]['nama'];
                                $cs_to = "...";
                                if ($dh['cs_to'] <> 0) {
                                    $cs_to = $this->dKaryawanAll[$dh['cs_to']]['nama'];
                                }
                                $dRef = $data['ref'][$ref] ?? [];
                                $mark = strtoupper((string) ($dRef['mark'] ?? ''));
                                ?>
                                <tr class="">
                                    <td colspan="5" class="table-light <?= ($dateTime == $today) ? 'border-bottom border-success' : 'border-bottom border-warning' ?>">
                                        <table class="w-100 p-0 m-0 ">
                                            <tr>
                                                <td>
                                                    <span class="text-danger"><?= substr($ref, -5) ?></span> <b><span class="text-success"><?= $in_toko ?></span><?= strtoupper($pelanggan) ?></b> <?php if ($mark !== '') { ?><small><span class="fw-bold text-success"><?= htmlspecialchars($mark) ?></span></small> <?php } ?>#<?= substr($data['pelanggan'][$id_pelanggan]['id_pelanggan'], 2) ?> <small><?= $no_pelanggan ?></small>
                                                </td>
                                                <td class="text-end text-purple"><small><b><?= strtoupper($cs) ?></b></span></small></td>
                                                <td class="text-end ps-1" style="width: 1%; white-space:nowrap"><small><?= substr($dh['insertTime'], 2, -3) ?></small></td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tbody>
                                    <?php
                                    if (isset($data['order'][$ref])) {
                                        foreach ($data['order'][$ref] as $do) {
                                            $id_pelanggan_jenis = $do['id_pelanggan_jenis'];
                                            $id = $do['id_order_data'];
                                            $jumlah = $do['harga'] * $do['jumlah'];

                                            $id_ambil = $do['id_ambil'];
                                            $id_ambil_aff = $do['id_ambil_aff'];
                                            $id_ambil_driver = $do['id_ambil_driver'];

                                            $user_id = $do['id_user'];

                                            $cancel = $do['cancel'];
                                            $id_cancel = $do['id_cancel'];

                                            if ($cancel == 0) {
                                                $paket_qty_val = isset($do['paket_qty']) && $do['paket_qty'] > 0 ? $do['paket_qty'] : 1;
                                                $bill += $jumlah + ($do['harga_paket'] * $paket_qty_val);
                                            }

                                            $bill -= $do['diskon'];

                                            $id_order_data = $do['id_order_data'];
                                            $id_produk = $do['id_produk'];
                                            $detail_arr = unserialize($do['produk_detail']);

                                            $dateTime = substr($do['insertTime'], 0, 10);
                                            $today = date("Y-m-d");

                                            $produk = strtoupper($do['produk']);

                                            $divisi_arr = unserialize($do['spk_dvs']);
                                            $divisi = [];
                                            $countSPK =  count($divisi_arr);
                                            foreach ($divisi_arr as $key => $dv) {
                                                foreach ($data['divisi'] as $dv_) {
                                                    if ($dv_['id_divisi'] == $key) {
                                                        $divisi[$key] = $dv_['divisi'];
                                                    }
                                                }
                                            } ?>
                                            <tr style="<?= ($cancel == 1) ? 'color:silver' : '' ?>">
                                                <td>
                                                    <table class="border-bottom text-sm">
                                                        <?php
                                                        if ($cancel <> 0) {
                                                            $canceler = $this->model('Arr')->get($this->dKaryawanAll, "id_karyawan", "nama", $id_cancel); ?>
                                                            <tr>
                                                                <td><span class="badge text-dark border border-dark"><?= $canceler ?> : <?= $do['cancel_reason'] ?></span></td>
                                                            </tr>
                                                        <?php } ?>
                                                        <tr>
                                                            <td colspan="10">
                                                                <small><span class="badge bg-light text-dark"><?= $do['paket_ref'] <> "" ? $data['paket'][$do['paket_ref']]['nama'] : "" ?></span></small>
                                                                <?php
                                                                if ($cancel == 1) { ?>
                                                                    <span class="text-nowrap text-success"><small><del><?= $id . "# " . ucwords($produk) ?></del></small></span>
                                                                <?php } else { ?>
                                                                    <span class="text-nowrap text-success"><small><?= $id . "# " . ucwords($produk) ?></small></span>
                                                                <?php } ?>
                                                                <?php
                                                                $btShow = isset($data['spk_bertahap'][$id]) ? $data['spk_bertahap'][$id] : [];
                                                                if (count($btShow) > 0) {
                                                                    $btSumShow = 0;
                                                                    foreach ($btShow as $bts) {
                                                                        $btSumShow += (int) $bts['qty'];
                                                                    }
                                                                    $btSisaShow = max(0, (int) $do['jumlah'] - $btSumShow);
                                                                    $btLines = [];
                                                                    foreach ($btShow as $bts) {
                                                                        $tgl = !empty($bts['insertTime']) ? date('d/m/y H:i', strtotime($bts['insertTime'])) : '';
                                                                        $btLines[] = 'T' . (int)$bts['tahap'] . ' ' . (int)$bts['qty'] . 'pcs' . ($tgl !== '' ? ' (' . $tgl . ')' : '');
                                                                    }
                                                                ?>
                                                                    <br>
                                                                    <span class="badge bg-info text-dark mt-1" title="SPK Bertahap">
                                                                        <i class="fa-solid fa-layer-group"></i> Bertahap <?= count($btShow) ?> ·
                                                                        <i class="fa-solid fa-boxes-stacked"></i> <?= (int)$do['jumlah'] ?> ·
                                                                        <i class="fa-solid fa-scissors"></i> <?= (int)$btSumShow ?> ·
                                                                        <i class="fa-solid fa-hourglass-half"></i> sisa <?= (int)$btSisaShow ?>
                                                                    </span>
                                                                    <div class="small text-muted mt-1"><?= implode(' &nbsp;·&nbsp; ', $btLines) ?></div>
                                                                <?php } ?>
                                                            </td>
                                                        <tr>
                                                        <tr>
                                                            <td>
                                                                <table class="text-sm">
                                                                    <tr>
                                                                        <?php
                                                                        foreach ($detail_arr as $da) { ?>
                                                                            <td class="pe-1" style="line-height: 100%;">
                                                                                <?= "<small>" . $da['group_name'] . "</small> <br>" . strtoupper($da['detail_name']) ?>
                                                                            </td>
                                                                        <?php } ?>
                                                                    </tr>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                    <div class="row bor">
                                                        <div class="col-auto">
                                                            <span>
                                                                <small>Catatan Utama<br><span class="text-danger"><?= $do['note'] ?></span></small>
                                                            </span>
                                                        </div>
                                                        <div class="col-auto">
                                                            <span>
                                                                <small>Catatan Produksi<br>
                                                                    <span class="text-primary">
                                                                        <?php
                                                                        foreach (unserialize($do['note_spk']) as $ks => $ns) {
                                                                            if (strlen($ns) > 0) {
                                                                                echo "<b>" . $this->model('Arr')->get($this->dDvs, "id_divisi", "divisi", $ks) . ":</b> " . $ns . ", ";
                                                                            }
                                                                        }
                                                                        ?>
                                                                    </span>
                                                                </small>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-nowrap td-auto" style="line-height: 120%;"><small>
                                                        <?php
                                                        $btStatusList = isset($data['spk_bertahap'][$id]) ? $data['spk_bertahap'][$id] : [];
                                                        if (count($btStatusList) > 0) {
                                                            foreach ($btStatusList as $bts) {
                                                                $btSpk = @unserialize($bts['spk_dvs']);
                                                                if (!is_array($btSpk)) {
                                                                    $btSpk = [];
                                                                }
                                                                echo '<span class="badge bg-info text-dark mb-1"><i class="fa-solid fa-layer-group"></i> T' . (int)$bts['tahap'] . ' · ' . (int)$bts['qty'] . 'pcs</span><br>';
                                                                foreach ($divisi as $key => $dvs) {
                                                                    if (!isset($btSpk[$key])) {
                                                                        continue;
                                                                    }
                                                                    if ($btSpk[$key]['status'] == 1) {
                                                                        $karyawan = $this->model('Arr')->get($this->dKaryawanAll, "id_karyawan", "nama", $btSpk[$key]['user_produksi']);
                                                                        echo '<i class="fa-solid fa-check text-success"></i> ' . $dvs . " (" . $karyawan . ")<br>";
                                                                    } else {
                                                                        echo '<i class="fa-regular fa-circle"></i> ' . $dvs . "<br>";
                                                                    }
                                                                    if ($btSpk[$key]['cm'] == 1) {
                                                                        if ($btSpk[$key]['cm_status'] == 1) {
                                                                            $karyawan = $this->model('Arr')->get($this->dKaryawanAll, "id_karyawan", "nama", $btSpk[$key]['user_cm']);
                                                                            echo '<i class="fa-solid text-success fa-check-double"></i> ' . $dvs . " (" . $karyawan . ")<br>";
                                                                        } else {
                                                                            echo '<i class="fa-regular fa-circle"></i> ' . $dvs . '<br>';
                                                                        }
                                                                    }
                                                                }
                                                            }
                                                        } else {
                                                        foreach ($divisi as $key => $dvs) {
                                                            if ($divisi_arr[$key]['status'] == 1) {
                                                                $karyawan = $this->model('Arr')->get($this->dKaryawanAll, "id_karyawan", "nama", $divisi_arr[$key]['user_produksi']);
                                                                echo '<i class="fa-solid fa-check text-success"></i> ' . $dvs . " (" . $karyawan . ")<br>";
                                                            } else {
                                                                echo '<i class="fa-regular fa-circle"></i> ' . $dvs . "<br>";
                                                            }

                                                            if ($divisi_arr[$key]['cm'] == 1) {
                                                                if ($divisi_arr[$key]['cm_status'] == 1) {
                                                                    $karyawan = $this->model('Arr')->get($this->dKaryawanAll, "id_karyawan", "nama", $divisi_arr[$key]['user_cm']);
                                                                    echo '<i class="fa-solid text-success fa-check-double"></i> ' . $dvs . " (" . $karyawan . ")<br>";
                                                                } else {
                                                                    echo '<i class="fa-regular fa-circle"></i> ' . $dvs . '<br>';
                                                                }
                                                            }
                                                        }
                                                        }
                                                        ?>

                                                        <?php $driver_name = $id_ambil_driver <> 0 ? "/" . ucwords($this->dKaryawanAll[$id_ambil_driver]['nama']) : ""; ?>

                                                        <?php if ($do['id_afiliasi'] == $this->userData['id_toko']) {
                                                            if ($id_ambil_aff == 0 && $cancel == 0) {
                                                                if ($countSPK > 0 && $cancel == 0) {
                                                                    $ambil_all_aff[$ref] = false; ?>
                                                                    <span><i class="fa-regular fa-circle"></i> Ambil</span><br>
                                                        <?php }
                                                            } else {
                                                                if ($cancel == 0) {
                                                                    $karyawan = $this->dKaryawanAll[$id_ambil_aff]["nama"];
                                                                    echo '<span class="text-dark"><i class="fa-solid fa-check"></i> Ambil (' . ucwords($karyawan) . $driver_name .  ")</span><br>";
                                                                }
                                                            }
                                                        } else {
                                                            if ($do['id_afiliasi'] <> 0 && $id_ambil_aff <> 0) {
                                                                if ($cancel == 0) {
                                                                    $karyawan = $this->dKaryawanAll[$id_ambil_aff]["nama"];
                                                                    echo '<span class="text-dark"><i class="fa-solid fa-check"></i> Ambil (' . ucwords($karyawan) . $driver_name . ")</span><br>";
                                                                }
                                                            }
                                                        } ?>

                                                        <?php
                                                        if ($do['id_toko'] == $this->userData['id_toko']) { ?>
                                                            <?php if ($id_ambil == 0 && $cancel == 0) { ?>
                                                                <?php if ($countSPK > 0 && $cancel == 0) { ?>
                                                                    <?php $ambil_all = false; ?>
                                                                    <span><i class="fa-regular fa-circle"></i> Ambil</span>
                                                                <?php } ?>
                                                            <?php } else { ?>
                                                                <?php if ($cancel == 0) { ?>
                                                                    <?php $karyawan = $this->dKaryawanAll[$id_ambil]["nama"]; ?>
                                                                    <span class="text-primary"><i class="fa-solid fa-check-double"></i> Ambil (<?= ucwords($karyawan) . $driver_name ?>)</span>
                                                                <?php } ?>
                                                            <?php } ?>
                                                        <?php } ?>
                                                    </small>
                                                </td>
                                                <td class="text-end td-auto"><?= number_format($do['jumlah']) ?></td>
                                                <td class="text-end td-auto">
                                                    <?php
                                                    $paket_qty_val = isset($do['paket_qty']) && $do['paket_qty'] > 0 ? $do['paket_qty'] : 1;
                                                    if ($do['harga_paket'] == 0) {
                                                        if ($do['diskon'] > 0) { ?>
                                                            <del>Rp<?= number_format($jumlah) ?></del><br><small>Disc. Rp<?= number_format($do['diskon']) ?></small><br>Rp<?= number_format($jumlah - $do['diskon']) ?>
                                                        <?php } else { ?>
                                                            <?= number_format($jumlah) ?>
                                                        <?php }
                                                    } else {
                                                        if ($do['diskon'] > 0) { ?>
                                                            <del>Rp<?= number_format($jumlah + ($do['harga_paket'] * $paket_qty_val)) ?></del><br><small>Disc. Rp<?= number_format($do['diskon']) ?></small><br>Rp<?= number_format($jumlah - $do['diskon'] + ($do['harga_paket'] * $paket_qty_val)) ?>
                                                        <?php } else { ?>
                                                            <?= number_format($jumlah + ($do['harga_paket'] * $paket_qty_val)) ?>
                                                    <?php }
                                                    } ?>
                                                    <br>
                                                    <?php if ($do['refund'] > 0) { ?>
                                                        <span class="text-danger text-sm"><small>RF<?= str_replace("-", "", $do['refund_date']) ?><br><?= number_format($do['refund']) ?></small></span>
                                                    <?php } ?>
                                                </td>
                                            </tr>
                                        <?php }
                                    }

                                    if (isset($data['mutasi'][$ref])) {
                                        foreach ($data['mutasi'][$ref] as $do) {
                                            $no += 1;
                                            $user_id = $do['user_id'];
                                            $cancel_barang = $do['stat'];
                                            $jumlah = $do['qty'];
                                            $id_pelanggan_jenis = $do['jenis_target'];
                                            $dp = $data['barang'][$do['id_barang']];

                                            $paket_qty_val = isset($do['paket_qty']) && $do['paket_qty'] > 0 ? $do['paket_qty'] : 1;
                                            if ($cancel_barang <> 2) {
                                                $bill += (($jumlah * $do['harga_jual']) + ($do['harga_paket'] * $paket_qty_val));
                                                $bill -= ($do['diskon'] * $jumlah);
                                            }

                                            $jumlah_semula = "";
                                            if ($do['diskon'] > 0) {
                                                $jumlah_semula = "<s>" . number_format(($jumlah * $do['harga_jual']) + ($do['harga_paket'] * $paket_qty_val)) . "</s><br><small>Disc. " . number_format($do['diskon'] * $jumlah) . "</small><br>";
                                            }
                                            $jumlah_real = ($jumlah * $do['harga_jual']) + ($do['harga_paket'] * $paket_qty_val) - ($do['diskon'] * $jumlah);

                                        ?>
                                            <tr style="<?= ($cancel_barang == 2) ? 'color:silver' : '' ?>">
                                                <td class="align-top">
                                                    <small><span class="badge bg-success"><?= $do['fp'] == 1 ? "FP" : "" ?></span></small>
                                                    <small><span class="badge bg-light text-dark"><?= $do['paket_ref'] <> "" ? $data['paket'][$do['paket_ref']]['nama'] : "" ?></span></small>
                                                    <?= trim($dp['brand'] . " " . $dp['model']) ?><?= $dp['product_name'] ?>
                                                </td>
                                                <td class=""><small>
                                                        <?= $do['sds'] == 1 ? "S" : "" ?>#<?= $do['sn'] ?>
                                                </td>
                                                <td class="text-end"><?= number_format($jumlah) ?></td>
                                                <td class="text-end">
                                                    <?= $jumlah_semula ?>
                                                    <?= number_format($jumlah_real) ?>
                                                </td>
                                            </tr>
                                    <?php }
                                    }

                                    $sisa = $bill - $dibayar;

                                    if ($sisa <= 0 && $pending_bayar == false) {
                                        $lunas = true;
                                    }

                                    if ($sisa <> 0) {
                                        $loadRekap[$id_pelanggan . "_" . $ref] = $sisa;
                                    }


                                    if ($dibayar > 0 && $lunas == false && $sisa > 0) {
                                        $showMutasi .= "<span class='text-danger'><b>Sisa Rp" . number_format($sisa) . "</b></span>";
                                    }

                                    ?>
                                    <tr class="border-top">
                                        <td class="text-end text border-0" colspan="3">
                                        </td>
                                        <td class="text-end border-0" nowrap><?= ($lunas == true) ? '<i class="fa-solid text-success fa-circle-check"></i>' : '' ?>
                                            <?php if (isset($charge[$ref]) && $charge[$ref] > 0) { ?>
                                                <?= $showSurcharge ?>
                                            <?php } ?>
                                            <b>Rp<?= number_format($bill) ?></b>
                                        </td>
                                    </tr>
                                    <?php if (strlen($showMutasi) > 0) { ?>
                                        <tr>
                                            <td colspan="10">
                                                <?php
                                                if ($dh['tuntas'] == 1) { ?>
                                                    <span class="badge bg-success" style="font-size: 11px; vertical-align: middle;">TUNTAS</span>
                                                    <?php if (in_array($this->userData['user_tipe'], PV::PRIV[107])) { ?>
                                                        <button class="btn btn-outline-danger un_tuntas py-0 px-1 ms-1 fw-bold" style="font-size: 11px; vertical-align: middle;" data-ref="<?= $ref ?>">UN-TUNTAS</button>
                                                    <?php } ?>
                                                <?php } ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-end text border-0" colspan="5">
                                                <?= $showMutasi ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </small>
                    </div>
                    <div class="status-cards">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="status-card <?= $lunas ? 'status-card-lunas border border-success' : 'status-card-belum border border-danger' ?>">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="status-card-icon">
                                            <i class="fa-solid <?= $lunas ? 'fa-circle-check' : 'fa-clock' ?>"></i>
                                        </span>
                                        <div>
                                            <div class="status-card-label">Status Pembayaran</div>
                                            <div class="status-card-value <?= $lunas ? 'text-success' : 'text-danger' ?>">
                                                <?= $lunas ? 'Lunas' : 'Belum Lunas' ?>
                                            </div>
                                            <?php if (!$lunas && $sisa > 0) { ?>
                                                <small class="text-muted">Sisa Rp<?= number_format($sisa) ?></small>
                                            <?php } elseif (!$lunas && $pending_bayar) { ?>
                                                <small class="text-warning">Menunggu verifikasi office</small>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="status-card <?= ($dh['tuntas'] == 1) ? 'status-card-tuntas border border-success' : 'status-card-berjalan border border-primary' ?>">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="status-card-icon">
                                            <i class="fa-solid <?= ($dh['tuntas'] == 1) ? 'fa-flag-checkered' : 'fa-spinner' ?>"></i>
                                        </span>
                                        <div>
                                            <div class="status-card-label">Status Order</div>
                                            <div class="status-card-value <?= ($dh['tuntas'] == 1) ? 'text-success' : 'text-primary' ?>">
                                                <?= ($dh['tuntas'] == 1) ? 'Tuntas' : 'Berjalan' ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</main>

<script src="<?= PV::ASSETS_URL ?>js/jquery-3.7.0.min.js"></script>
<script>
    $(".un_tuntas").click(function() {
        var ref = $(this).attr("data-ref");
        if (confirm("Apakah anda yakin ingin mengembalikan status Ref #" + ref + " menjadi BELUM TUNTAS?")) {
            $.ajax({
                url: "<?= PV::BASE_URL ?>Cek/un_tuntas",
                data: {
                    ref: ref
                },
                type: "POST",
                success: function(res) {
                    if (res == 0) {
                        $("form").submit();
                    } else {
                        alert(res);
                    }
                },
            });
        }
    });
</script>
