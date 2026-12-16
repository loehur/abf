<link rel="stylesheet" href="<?= PV::ASSETS_URL ?>css/selectize.bootstrap3.min.css" rel="stylesheet" />

<?php
$pelanggan_jenis = "";
$id_pelanggan_jenis = $data['id_jenis_pelanggan'];

switch ($id_pelanggan_jenis) {
    case 1:
        $pelanggan_jenis = "Umum";
        break;
    case 2:
        $pelanggan_jenis = "Rekanan";
        break;
    case 3:
        $pelanggan_jenis = "Online";
        break;
    default:
        $pelanggan_jenis = "Stok";
        break;
}

$total_order = 0;
$total_item = 0;
$paket = false;
$mgpaket = $data['harga_paket'];

if (!function_exists('buka_order_spk_qty_locked')) {
    function buka_order_spk_qty_locked($spk_dvs_raw)
    {
        if (strlen($spk_dvs_raw ?? '') <= 1) {
            return false;
        }
        $spk = @unserialize($spk_dvs_raw);
        if (!is_array($spk)) {
            return false;
        }
        foreach ($spk as $dv) {
            if (isset($dv['status']) && (int)$dv['status'] === 1) {
                return true;
            }
            if (isset($dv['cm_status']) && (int)$dv['cm_status'] === 1) {
                return true;
            }
        }
        return false;
    }
}
?>

<main class="container">
    <div class="container px-2">
        <?php
        if (count($data['errorID']) > 0) {
            echo "<br><small class='text-danger'>Order Data Error! yang mungkin disebabkan oleh jaringan terputus atau pengaturan produk yang tidak valid:</small><br><hr class='my-1'>";
            foreach ($data['errorID'] as $k => $ei) { ?>
                - ID#<?= $ei['id'] ?> <?= $ei['produk'] ?> <button class="btn btn-sm btn-outline-danger delError border-0 shadow-sm py-1 mb-1 ms-1" data-id="<?= $ei['id'] ?>"><b>Hapus</b></button><br>
            <?php }
        } else {
            ?>
            <div class="row <?= (count($data['order']) == 0 && count($data['order_barang']) == 0) || isset($_SESSION['edit'][$this->userData['id_user']]) ? "d-none" : "" ?>">
                <div class="col px-2">
                    <form class="proses" action="<?= PV::BASE_URL ?>Buka_Order/proses/<?= $id_pelanggan_jenis ?>" method="POST">
                        <?php if ($id_pelanggan_jenis == 1) { ?>
                            <div class="row mb-2">
                                <div class="col px-1" style="max-width: 300px;">
                                    <input name="new_customer" value="<?= isset($_COOKIE['new_user']) ? $_COOKIE['new_user'] : '' ?>" class="form-control form-control-sm" placeholder="New Customer">
                                </div>
                                <div class="col px-1" style="max-width: 300px;">
                                    <input name="hp" value="<?= isset($_COOKIE['hp']) ? $_COOKIE['hp'] : '' ?>" class="form-control form-control-sm" placeholder="Phone Number">
                                </div>
                            </div>
                        <?php } ?>
                        <div class="row pb-2">
                            <div class="col px-1" style="max-width: 300px;">
                                <select class="tize shadow-none ajax-pelanggan" id="pelanggan" name="id_pelanggan">
                                    <option value="">Customer Name (<?= $pelanggan_jenis ?>)</option>
                                    <?php foreach ($data['pelanggan'] as $p) { ?>
                                        <option value="<?= $p['id_pelanggan'] ?>"><?= strtoupper($p['nama']) ?> #<?= substr($p['id_pelanggan'], 2) ?> | <?= $p['no_hp'] ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col px-1" style="max-width: 300px;">
                                <select class="tize shadow-none" name="id_karyawan" required>
                                    <option value="">CS Name</option>
                                    <?php foreach ($data['karyawan'] as $k) { ?>
                                        <option value="<?= $k['id_karyawan'] ?>"><?= strtoupper($k['nama']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-auto px-1 mt-auto p-0">
                                <button type="submit" class="btn shadow-none btn-success bg-gradient w-100">Proses</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php
            if (isset($_SESSION['edit'][$this->userData['id_user']])) {
                $dEdit = $_SESSION['edit'][$this->userData['id_user']]; ?>
                <div class="row mb-3 text-sm border py-2">
                    <div class="col-auto">
                        <label>Pelanggan</label><br>
                        <span class="fw-bold"><?= strtoupper($data['pelanggan'][$dEdit[3]]['nama']) ?></span>
                    </div>
                    <div class="col-auto text-end">
                        <label>Paid</label><br>
                        <span class="fw-bold" id="paid" data-val="<?= $dEdit[2] ?>"><?= number_format($dEdit[2]) ?></span>
                    </div>
                    <div class="col mt-auto">
                        <button type="button" class="btn btn-sm btn-warning bg-gradient me-2" id="btnCancelEdit">Cancel</button>
                        <a class="submit" href="<?= PV::BASE_URL ?>Buka_Order/proses/<?= $dEdit[1] ?>/<?= $dEdit[3] ?>?id_karyawan=<?= isset($dEdit[5]) ? $dEdit[5] : 0 ?>"><span class="btn btn-sm btn-secondary bg-gradient">Update</span></a>
                    </div>
                </div>
            <?php }
            ?>

            <?php
            $affRef = isset($_SESSION['edit'][$this->userData['id_user']]) ? $_SESSION['edit'][$this->userData['id_user']][0] : '';
            $affHasItems = (count($data['order']) + count($data['order_barang'])) > 0;
            if ($affRef !== '' || $affHasItems) { ?>
                <div class="row mb-2 d-none" id="affBox" data-ref="<?= htmlspecialchars($affRef) ?>">
                    <div class="col">
                        <div class="border rounded bg-light p-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-semibold small"><i class="fa-solid fa-handshake me-1"></i>Jadikan Order Afiliasi</span>
                                <span class="badge bg-warning text-dark d-none" id="affItemLabel"></span>
                                <button type="button" class="btn btn-sm btn-light border py-0 d-none" id="affItemClear" title="Batalkan pilihan item">&times;</button>
                                <select class="form-select form-select-sm" id="affTarget" style="max-width:230px;">
                                    <option value="">Pilih toko afiliasi...</option>
                                </select>
                                <button type="button" class="btn btn-sm btn-warning bg-gradient py-0" id="affCheck">Cek Harga</button>
                                <button type="button" class="btn btn-sm btn-success bg-gradient py-0 d-none" id="affConvert">Jadikan Afiliasi</button>
                                <span class="small text-muted" id="affSummary"></span>
                                <button type="button" class="btn btn-sm btn-light border py-0 ms-auto" id="affHide" title="Tutup panel">&times;</button>
                            </div>
                            <div class="small mt-1" id="affDetail"></div>
                            <div id="affMissingBox" class="mt-1"></div>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <div class="row mb-2">
                <div class="col px-0 text-end">
                    <?php if ($data['count'] <= 40) {
                        if ($id_pelanggan_jenis <> 100) { ?>
                            <button type="button" class="btn me-1 shadow-none btn-sm btn-danger bg-gradient py-1 buka-order-pick" data-bs-target="#exampleModalPaket">(&#43;) Paket</button>
                            <button type="button" class="btn me-1 shadow-none btn-sm btn-primary bg-gradient py-1 buka-order-pick" data-bs-target="#exampleModal">(&#43;) Produksi</button>
                            <button type="button" class="btn me-1 shadow-none btn-sm btn-dark bg-gradient py-1 buka-order-pick" data-bs-target="#exampleModalJasa">(&#43;) Jasa</button>
                            <button type="button" class="btn me-1 shadow-none btn-sm btn-success bg-gradient py-1 buka-order-pick" data-bs-target="#exampleModalB">(&#43;) Barang</button>
                            <div class="btn-group me-1">
                                <?php if ($this->userData['aff_id'] == 0 || (int) ($this->dToko[$this->userData['id_toko']]['tagihan_afiliasi'] ?? 0) === 1) { ?>
                                    <button type="button" class="btn shadow-none btn-sm btn-warning bg-gradient py-1 px-3 dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                        (&#43;) Afiliasi
                                        <span class="visually-hidden">Toggle Dropdown</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-start p-0">
                                        <?php foreach ($this->dToko as $dt) {
                                            if ($dt['id_toko'] <> $this->userData['id_toko'] && $dt['produksi'] == 1) { ?>
                                                <li><a class="dropdown-item aff buka-order-pick" data-bs-target="#exampleModalAff" data-id="<?= $dt['id_toko'] ?>" href="#"><?= $dt['nama_toko'] ?></a></li>
                                        <?php }
                                        } ?>
                                    </ul>
                                <?php } ?>
                            </div>
                        <?php } else { ?>
                            <?php if ($this->userData['aff_id'] == 0 || (int) ($this->dToko[$this->userData['id_toko']]['tagihan_afiliasi'] ?? 0) === 1) { ?>
                                <button type="button" class="btn me-1 shadow-none btn-sm btn-primary bg-gradient py-1 buka-order-pick" data-bs-target="#exampleModal">(&#43;) Produksi</button>
                                <div class="btn-group me-1">
                                    <button type="button" class="btn shadow-none btn-sm btn-warning bg-gradient py-1 px-3 dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                        (&#43;) Afiliasi
                                        <span class="visually-hidden">Toggle Dropdown</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-start mt-2 p-0">
                                        <?php foreach ($this->dToko as $dt) {
                                            if ($dt['id_toko'] <> $this->userData['id_toko']) { ?>
                                                <li><a class="dropdown-item aff buka-order-pick" data-bs-target="#exampleModalAff" data-id="<?= $dt['id_toko'] ?>" href="#"><?= $dt['nama_toko'] ?></a></li>
                                        <?php }
                                        } ?>
                                    </ul>
                                </div>
                            <?php } ?>
                    <?php }
                    } ?>
                </div>
            </div>
            <?php
            // Prepare grouping: separate paket items (grouped by paket_group + paket_ref)
            $order_nonpaket = [];
            $order_paket_groups = []; // key => ['paket_group'=>..., 'paket_ref'=>..., 'items'=>[], 'barang'=>[], ...]
            $ob_nonpaket = [];
            foreach ($data['order'] as $keyD => $do) {
                if (isset($do['paket_ref']) && strlen($do['paket_ref']) > 0) {
                    $pg = (string)($do['paket_group'] ?? '');
                    $pref = (string)$do['paket_ref'];
                    // Pisahkan per group+ref agar paket berbeda tidak bercampur meski group bentrok
                    $gkey = $pg . '|' . $pref;
                    if (!isset($order_paket_groups[$gkey])) {
                        $order_paket_groups[$gkey] = [
                            'paket_group' => $pg,
                            'paket_ref' => $pref,
                            'items' => [],
                            'barang' => [],
                            'harga_paket' => (int)($do['harga_paket'] ?? 0),
                            'paket_qty' => (int)($do['paket_qty'] ?? 0),
                        ];
                    }
                    $order_paket_groups[$gkey]['items'][] = ['key' => $keyD, 'do' => $do];
                    $pq = (int)($do['paket_qty'] ?? 0);
                    if ($pq > (int)$order_paket_groups[$gkey]['paket_qty']) {
                        $order_paket_groups[$gkey]['paket_qty'] = $pq;
                    }
                    if ((int)($do['harga_paket'] ?? 0) > (int)$order_paket_groups[$gkey]['harga_paket']) {
                        $order_paket_groups[$gkey]['harga_paket'] = (int)$do['harga_paket'];
                    }
                } else {
                    $order_nonpaket[] = ['key' => $keyD, 'do' => $do];
                }
            }

            // Barang paket digabung ke kelompok paket yang sama (bukan section terpisah)
            foreach ($data['order_barang'] as $db) {
                if (isset($db['paket_ref']) && strlen($db['paket_ref']) > 0) {
                    $pg = (string)($db['paket_group'] ?? '');
                    $pref = (string)$db['paket_ref'];
                    $gkey = $pg . '|' . $pref;
                    if (!isset($order_paket_groups[$gkey])) {
                        $order_paket_groups[$gkey] = [
                            'paket_group' => $pg,
                            'paket_ref' => $pref,
                            'items' => [],
                            'barang' => [],
                            'harga_paket' => (int)($db['harga_paket'] ?? 0),
                            'paket_qty' => (int)($db['paket_qty'] ?? 0),
                        ];
                    }
                    if (!isset($order_paket_groups[$gkey]['barang'])) {
                        $order_paket_groups[$gkey]['barang'] = [];
                    }
                    $order_paket_groups[$gkey]['barang'][] = $db;
                    $pq = (int)($db['paket_qty'] ?? 0);
                    if ($pq > (int)$order_paket_groups[$gkey]['paket_qty']) {
                        $order_paket_groups[$gkey]['paket_qty'] = $pq;
                    }
                    if ((int)($db['harga_paket'] ?? 0) > (int)$order_paket_groups[$gkey]['harga_paket']) {
                        $order_paket_groups[$gkey]['harga_paket'] = (int)$db['harga_paket'];
                    }
                } else {
                    $ob_nonpaket[] = $db;
                }
            }

            ?>
            <?php if (count($order_nonpaket) > 0 || count($order_paket_groups) > 0) { ?>
                <div class="row">
                    <div class="col border-start border-end border-top px-0">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <?php
                                $no = 0;
                                // Render non-paket items first
                                foreach ($order_nonpaket as $item) {
                                    $keyD = $item['key'];
                                    $do = $item['do'];
                                    $no++;
                                    $total_item += 1;
                                    $akum_diskon = 0;

                                    $id_order_data = $do['id_order_data'];
                                    $id_produk = $do['id_produk'];
                                    $detail_arr = unserialize($do['produk_detail']);
                                    $detail = "";
                                    $listDetail = unserialize($do['detail_harga']);

                                    foreach ($detail_arr as $da) {
                                        $detail .= $da['detail_name'] . ", ";
                                    }

                                    $produk = $do['produk'];

                                    $detail_harga = unserialize($do['detail_harga']);

                                    $harga_ok = true;
                                    $btnSetHarga = 'Uninitialized';

                                    foreach ($listDetail as $kl => $ld_o) {
                                        $disk = $ld_o['d'];
                                        $akum_diskon += $disk ?>
                                    <?php }

                                    $spk_qty_locked = buka_order_spk_qty_locked($do['spk_dvs'] ?? '');
                                    $aff_locked = $this->orderRowAffLocked($do);
                                    ?>
                                    <tr>
                                        <td class="">
                                            <table class="table table-sm w-100 mb-0">
                                                <tr class="<?= $do['id_afiliasi'] == 0 ? 'bg-primary' : 'bg-warning' ?> bg-gradient bg-opacity-10">
                                                    <td class="ps-2 align-middle">
                                                        <span class="text-nowrap text-dark"><small class="text-secondary">#<?= $id_order_data ?></small><b><small> <?= ucwords($produk) ?></small></b><?= $do['price_locker'] == 1 ? ' <i class="fa-solid fa-key"></i>' : '' ?></span>
                                                        <?php if ($do['paket_ref'] <> "") { ?>
                                                            <span class="badge bg-light text-dark"><?= $data['paket'][$do['paket_ref']]['nama'] ?></span>
                                                        <?php } ?>
                                                        <?php if ($do['id_afiliasi'] <> 0) { ?>
                                                            <small class="fw-bold badge bg-warning text-dark">
                                                                <i class="fa-solid fa-arrow-right"></i> <?= $this->dToko[$do['id_afiliasi']]['inisial'] ?>
                                                            </small>
                                                        <?php } elseif ((int) $do['tuntas'] === 0 && (int) $do['pj'] === 0 && strlen((string) $do['paket_ref']) === 0 && !$spk_qty_locked) { ?>
                                                            <button type="button" class="btn btn-sm btn-warning bg-gradient py-0 px-1 ms-1 aff-one" data-id="<?= $id_order_data ?>" data-produk="<?= htmlspecialchars($produk) ?>" title="Jadikan item ini afiliasi" aria-label="Jadikan item ini afiliasi"><i class="fa-solid fa-handshake"></i></button>
                                                        <?php } ?>
                                                    </td>
                                                    <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                        <small>
                                                            <?php if ($aff_locked) { ?>
                                                                <i class="fa-solid fa-lock text-secondary" title="Terkunci: item sudah dikonfirmasi afiliasi"></i> <?= $do['jumlah'] ?>x
                                                            <?php } elseif ($spk_qty_locked) { ?>
                                                                <i class="fa-solid fa-lock text-danger" title="Qty terkunci: SPK sudah dicentang"></i> <?= $do['jumlah'] ?>x
                                                            <?php } else { ?>
                                                                <span class="edit_n" data-id="<?= $do['id_order_data'] ?>"><?= $do['jumlah'] ?></span>x
                                                            <?php } ?>
                                                        </small>
                                                    </td>
                                                    <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                        <small><?php
                                                                if ($harga_ok == false) {
                                                                    echo $btnSetHarga;
                                                                } else {
                                                                    // only show per-item harga for non-paket items (also hide when paket_group present)
                                                                    if ((!isset($do['paket_ref']) || $do['paket_ref'] == '') && (!isset($do['paket_group']) || $do['paket_group'] == '') && $do['price_locker'] == 0) {
                                                                        if ($akum_diskon > 0) {
                                                                            echo "<del>" . number_format($do['harga']) . "</del> <small>@" . number_format($do['harga'] - $akum_diskon);
                                                                        } else {
                                                                            echo "@" . number_format($do['harga']);
                                                                        }
                                                                    }
                                                                } ?>
                                                        </small>
                                                    </td>
                                                    <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                        <b>
                                                            <small>
                                                                <?php
                                                                if ($harga_ok == false) {
                                                                    echo $btnSetHarga;
                                                                } else {
                                                                    // only show per-item total for non-paket items (also hide when paket_group present)
                                                                    if ((!isset($do['paket_ref']) || $do['paket_ref'] == '') && (!isset($do['paket_group']) || $do['paket_group'] == '') && $do['price_locker'] == 0) {
                                                                        if ($akum_diskon > 0) {
                                                                            echo "<del>" . number_format($do['harga'] * $do['jumlah']) . "</del> " . number_format(($do['harga'] * $do['jumlah']) - ($akum_diskon * $do['jumlah']));
                                                                            $total_order -= ($akum_diskon * $do['jumlah']);
                                                                        } else {
                                                                            echo number_format($do['harga'] * $do['jumlah']);
                                                                        }
                                                                        $total_order += ($do['harga'] * $do['jumlah']);
                                                                    } else {
                                                                        // paket items: do not display per-item harga; keep using paket margin formula
                                                                        echo number_format(($do['harga'] * $do['jumlah']) + $mgpaket[$do['paket_ref']]['harga_paket']);
                                                                        $total_order += (($do['harga'] * $do['jumlah']) + $mgpaket[$do['paket_ref']]['harga_paket']);
                                                                    }
                                                                } ?>
                                                            </small>
                                                        </b>
                                                    </td>
                                                    <td class="align-middle" style="width: 30px;"><?php if ($aff_locked) { ?><i class="text-secondary fa-solid fa-lock" title="Terkunci: item sudah dikonfirmasi afiliasi"></i><?php } else { ?><a class="deleteItem" data-id_order="<?= $id_order_data ?>" href="#"><i class="text-danger fa-regular fa-circle-xmark"></i></a><?php } ?></td>
                                                </tr>
                                                <?php if ($id_pelanggan_jenis == 100) { ?>
                                                    <tr>
                                                        <?php $code = str_replace(['-', '&', '#'], '', $do['produk_code']); ?>
                                                        <td colspan="10"><b><span data-bs-toggle="modal" data-code="<?= $do['produk_code'] ?>" data-bs-target="#exampleModalPC" style="cursor: pointer;" class="tetapkanNama px-2">N</span></b> <span class="text-danger fw-bold"><?= isset($data['barang_code'][$code]) ? $data['barang_code'][$code]['product_name'] : "" ?></span></td>
                                                    </tr>
                                                <?php } ?>
                                                <tr>
                                                    <td colspan="10" class="border-bottom-0">
                                                        <table class="table table-sm table-borderless mb-1">
                                                            <tr>
                                                                <td class="pe-1 border-bottom-0" nowrap>
                                                                    <div class="row">
                                                                        <?php
                                                                        foreach ($detail_arr as $da) { ?>
                                                                            <div class="col-auto" style="line-height: 80%;">
                                                                                <small>
                                                                                    <small><u><?= $da['group_name'] ?></u></small><br> <?= strtoupper($da['detail_name']) ?>
                                                                                </small>
                                                                            </div>
                                                                        <?php } ?>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td colspan="10" valign="top" class="p-0 border border-top-0">
                                                                    <small>
                                                                        <?php
                                                                        foreach ($listDetail as $kl => $ld_o) {
                                                                            $harga_d = $data['harga'][$keyD][$ld_o['c_h']] ?? 0;
                                                                            $disk_line = (int)($ld_o['d'] ?? 0); ?>
                                                                            <div class="border-bottom mx-0">
                                                                                <div class="ps-1 float-start"><?= strtoupper($ld_o['n_v']) ?></div>
                                                                                <div class="float-end">
                                                                                    <?php
                                                                                    if ($do['price_locker'] == 0) {
                                                                                        if ($disk_line > 0) { ?>
                                                                                            <del><?= number_format($harga_d) ?></del>
                                                                                        <?php } ?>
                                                                                        <?= number_format($harga_d - $disk_line) ?>
                                                                                    <?php } ?>

                                                                                    <?php if (!$aff_locked && (!isset($do['paket_ref']) || $do['paket_ref'] == '') && (!isset($do['paket_group']) || $do['paket_group'] == '')) { ?>
                                                                                        <b><span data-bs-toggle="modal" data-id_produk="<?= $id_produk ?>" data-code="<?= $ld_o['c_h'] ?>" data-produk="<?= strtoupper($ld_o['n_b']) ?>" data-bs-target="#exampleModal1" style="cursor: pointer;" class="tetapkanHarga px-2">P</span></b>
                                                                                        <?php if ($harga_d > 0) { ?>
                                                                                            <b><span data-bs-toggle="modal" data-parse="<?= $id_order_data . "_" . $kl . "_" . $harga_d ?>" data-produk="<?= strtoupper($ld_o['n_b']) ?>" data-diskon="<?= $disk_line ?>" data-bs-target="#modalDiskon" style="cursor: pointer;" class="tetapkanDiskon px-2">D</span></b>
                                                                                        <?php } ?>
                                                                                    <?php } ?>
                                                                                </div>
                                                                            </div>
                                                                            <br>
                                                                        <?php }
                                                                        ?>
                                                                    </small>
                                                                </td>
                                                            </tr>
                                                        </table>
                                                        <div class="row">
                                                            <div class="col text-sm">
                                                                <?php if ($aff_locked) { ?><small><span class="fw-bold">Utama</span></small><?php } else { ?><small style="cursor: pointer;" class="updateNote" data-id="<?= $do['id_order_data'] ?>" data-note_mode="main" data-note_val="<?= $do['note'] ?>" data-bs-toggle="modal" data-bs-target="#exampleModalUtama"><span class="fw-bold">Utama</span></small><?php } ?><br>
                                                                <?php if (strlen($do['note']) > 0) { ?>
                                                                    <span class="text-danger"><?= $do['note'] ?></span>
                                                                <?php } ?>
                                                            </div>

                                                            <?php
                                                            $spkR = [];
                                                            if (strlen($do['pending_spk']) > 0) {
                                                                $spkR = unserialize($do['pending_spk']);
                                                            }

                                                            foreach (unserialize($do['note_spk']) as $ks => $ns) { ?>
                                                                <div class="col text-sm">
                                                                    <small style="cursor: pointer;" class="updateNote" data-id="<?= $do['id_order_data'] ?>" data-note_mode="<?= $ks ?>" data-note_val="<?= $ns ?>" data-bs-toggle="modal" data-bs-target="#exampleModalUtama"><span class="fw-bold"><?= $this->dDvs_all[$ks]["divisi"] ?></span></small><br>
                                                                    <?php if (strlen($ns) > 0 || isset($spkR[$ks])) { ?>
                                                                        <?php if (isset($spkR[$ks])) {
                                                                            $pendReady = explode("-", $spkR[$ks]); ?>
                                                                            <span class="badge bg-danger"><?= $data['spk_pending'][$pendReady[0]][$pendReady[1]] ?></span>
                                                                        <?php } ?>
                                                                        <span class="text-primary"><?= $ns ?></span>
                                                                    <?php } ?>
                                                                </div>
                                                            <?php } ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                <?php }
                                // Paket groups: tiap group dalam kartu terpisah biar mudah dibaca
                                $paket_group_i = 0;
                                foreach ($order_paket_groups as $gkey => $group) {
                                    $paket_group_i++;
                                    $no++;
                                    $pg = $group['paket_group'];
                                    $paket_ref = $group['paket_ref'];
                                    $paket_nama = isset($data['paket'][$paket_ref]['nama']) ? $data['paket'][$paket_ref]['nama'] : $paket_ref;
                                    $harga_paket_val = 0;
                                    if (isset($data['paket'][$paket_ref])) {
                                        $harga_paket_val = $data['paket'][$paket_ref]['harga_' . $id_pelanggan_jenis];
                                    }
                                    if ($harga_paket_val == 0 && isset($group['harga_paket'])) {
                                        $harga_paket_val = $group['harga_paket'];
                                    }
                                    $paket_qty_display = isset($group['paket_qty']) && $group['paket_qty'] > 0 ? (int)$group['paket_qty'] : 1;
                                    $paket_diskon_total = 0;
                                    foreach ($group['items'] as $item) {
                                        $do_item = $item['do'];
                                        $listDetail_item = unserialize($do_item['detail_harga']);
                                        if (!is_array($listDetail_item)) {
                                            $listDetail_item = [];
                                        }
                                        foreach ($listDetail_item as $ld_o) {
                                            $paket_diskon_total += ($ld_o['d'] ?? 0) * $do_item['jumlah'];
                                        }
                                    }
                                    $paket_spk_qty_locked = false;
                                    foreach ($group['items'] as $pit) {
                                        if (buka_order_spk_qty_locked($pit['do']['spk_dvs'] ?? '')) {
                                            $paket_spk_qty_locked = true;
                                            break;
                                        }
                                    }
                                    $total_order += ($harga_paket_val * $paket_qty_display) - $paket_diskon_total;
                                    $pg_short = strlen($pg) > 8 ? substr($pg, -8) : $pg;
                                ?>
                                    <tr class="paket-group-row">
                                        <td class="p-0 border-0 <?= $paket_group_i > 1 || count($order_nonpaket) > 0 ? 'pt-2' : '' ?>">
                                            <div class="paket-group-card">
                                                <table class="table table-sm w-100 mb-0">
                                                    <tr class="paket-group-head">
                                                        <td class="ps-2 align-middle">
                                                            <span class="text-nowrap text-dark">
                                                                <span class="badge bg-dark text-white me-1">Paket</span>
                                                                <b><small><?= ucwords($paket_nama) ?></small></b>
                                                                <small class="text-muted ms-1">#<?= htmlspecialchars($pg_short) ?></small>
                                                            </span>
                                                        </td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                            <small>
                                                                <?php if ($paket_spk_qty_locked) { ?>
                                                                    <?= $paket_qty_display ?>x
                                                                <?php } else { ?>
                                                                    <span class="edit_paket_qty" data-paket_group="<?= $pg ?>" data-paket_ref="<?= $paket_ref ?>"><?= $paket_qty_display ?></span>x
                                                                <?php } ?>
                                                            </small>
                                                        </td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                            <small>
                                                                <?= '@' . number_format($harga_paket_val) ?>
                                                            </small>
                                                        </td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                            <b>
                                                                <small>
                                                                    <?php if ($paket_diskon_total > 0) { ?>
                                                                        <del><?= number_format($harga_paket_val * $paket_qty_display) ?></del> <?= number_format(($harga_paket_val * $paket_qty_display) - $paket_diskon_total) ?>
                                                                    <?php } else { ?>
                                                                        <?= number_format($harga_paket_val * $paket_qty_display) ?>
                                                                    <?php } ?>
                                                                </small>
                                                            </b>
                                                        </td>
                                                        <td class="align-middle" style="width: 30px;"></td>
                                                    </tr>
                                    <?php
                                    // render each item in the paket group (show details, but hide harga and P/D controls)
                                    foreach ($group['items'] as $item) {
                                        $keyD = $item['key'];
                                        $do = $item['do'];
                                        $total_item += 1;
                                        $akum_diskon = 0;
                                        $id_order_data = $do['id_order_data'];
                                        $id_produk = $do['id_produk'];
                                        $detail_arr = unserialize($do['produk_detail']);
                                        $listDetail = unserialize($do['detail_harga']);
                                        if (!is_array($detail_arr)) {
                                            $detail_arr = [];
                                        }
                                        if (!is_array($listDetail)) {
                                            $listDetail = [];
                                        }
                                        foreach ($listDetail as $kl => $ld_o) {
                                            $akum_diskon += $ld_o['d'];
                                        }
                                    ?>
                                                    <tr class="<?= $do['id_afiliasi'] == 0 ? 'bg-primary' : 'bg-warning' ?> bg-gradient bg-opacity-10 paket-group-item">
                                                        <td class="ps-2 align-middle">
                                                            <span class="text-nowrap text-dark"><small class="text-secondary">#<?= $id_order_data ?></small><small> <?= ucwords($do['produk']) ?></small><?= $do['price_locker'] == 1 ? ' <i class="fa-solid fa-key"></i>' : '' ?></span>
                                                        </td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                            <small>
                                                                <span><?= $do['jumlah'] ?></span>x
                                                            </small>
                                                        </td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                            <small></small>
                                                        </td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                            <b><small></small></b>
                                                        </td>
                                                        <td class="align-middle" style="width: 30px;"><a class="deleteItem" data-id_order="<?= $id_order_data ?>" href="#"><i class="text-danger fa-regular fa-circle-xmark"></i></a></td>
                                                    </tr>
                                                    <tr class="paket-group-item-detail">
                                                        <td colspan="5" class="border-bottom-0 pt-0">
                                                            <table class="table table-sm table-borderless mb-1">
                                                                <tr>
                                                                    <td class="pe-1 border-bottom-0" nowrap>
                                                                        <div class="row">
                                                                            <?php foreach ($detail_arr as $da) { ?>
                                                                                <div class="col-auto" style="line-height: 80%;">
                                                                                    <small>
                                                                                        <small><u><?= $da['group_name'] ?></u></small><br> <?= strtoupper($da['detail_name']) ?>
                                                                                    </small>
                                                                                </div>
                                                                            <?php } ?>
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                                <?php if (isset($_SESSION['edit'][$this->userData['id_user']])) { ?>
                                                                    <tr>
                                                                        <td colspan="10" valign="top" class="p-0 border border-top-0">
                                                                            <small>
                                                                                <?php foreach ($listDetail as $kl => $ld_o) {
                                                                                    $harga_d = isset($data['harga'][$keyD][$ld_o['c_h']]) ? $data['harga'][$keyD][$ld_o['c_h']] : 0;
                                                                                    $disk = $ld_o['d']; ?>
                                                                                    <div class="border-bottom mx-0">
                                                                                        <div class="ps-1 float-start"><?= strtoupper($ld_o['n_v']) ?></div>
                                                                                        <div class="float-end">
                                                                                            <?php if ($do['price_locker'] == 0) {
                                                                                                if ($disk > 0) { ?><del><?= number_format($harga_d) ?></del> <?php } ?>
                                                                                                <?= number_format($harga_d - $disk) ?>
                                                                                                <?php if ($harga_d > 0) { ?>
                                                                                                    <b><span data-bs-toggle="modal" data-parse="<?= $id_order_data . "_" . $kl . "_" . $harga_d ?>" data-produk="<?= strtoupper($ld_o['n_b']) ?>" data-diskon="<?= (int)$disk ?>" data-bs-target="#modalDiskon" style="cursor: pointer;" class="tetapkanDiskon px-2">D</span></b>
                                                                                                <?php } ?>
                                                                                            <?php } ?>
                                                                                        </div>
                                                                                    </div><br>
                                                                                <?php } ?>
                                                                            </small>
                                                                        </td>
                                                                    </tr>
                                                                <?php } ?>
                                                            </table>
                                                            <div class="row px-1 pb-1">
                                                                <div class="col text-sm">
                                                                    <small style="cursor: pointer;" class="updateNote" data-id="<?= $do['id_order_data'] ?>" data-note_mode="main" data-note_val="<?= $do['note'] ?>" data-bs-toggle="modal" data-bs-target="#exampleModalUtama"><span class="fw-bold">Utama</span></small><br>
                                                                    <?php if (strlen($do['note']) > 0) { ?>
                                                                        <span class="text-danger"><?= $do['note'] ?></span>
                                                                    <?php } ?>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                    <?php } // end order items loop

                                    foreach (($group['barang'] ?? []) as $db) {
                                        $total_item += 1;
                                        $dp = $data['barang'][$db['id_barang']];
                                        $nama_barang = trim(($dp['brand'] ?? '') . ' ' . ($dp['model'] ?? '')) . ($dp['product_name'] ?? '');
                                    ?>
                                                    <tr class="bg-success bg-gradient bg-opacity-10 paket-group-item">
                                                        <td class="ps-2 align-middle">
                                                            <span class="text-nowrap text-dark">
                                                                <small class="text-secondary">#<?= (int)$db['id'] ?></small>
                                                                <small> <?= htmlspecialchars($nama_barang) ?></small>
                                                                <?= ((int)$db['price_locker'] === 1) ? ' <i class="fa-solid fa-key"></i>' : '' ?>
                                                                <?= ((int)$db['sds'] === 1) ? " <span class='text-danger fw-bold'>S</span>" : "" ?>
                                                            </span>
                                                            <?php if (!empty($db['sn'])) { ?>
                                                                <br><small class="text-muted"><?= htmlspecialchars($db['sn']) ?></small>
                                                            <?php } ?>
                                                        </td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;">
                                                            <small><?= (int)$db['qty'] ?>x</small>
                                                        </td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;"><small></small></td>
                                                        <td class="text-end" style="width: 1px;white-space: nowrap;"><b><small></small></b></td>
                                                        <td class="align-middle" style="width: 30px;"><a class="deleteItemBarang" data-id="<?= (int)$db['id'] ?>" href="#"><i class="text-danger fa-regular fa-circle-xmark"></i></a></td>
                                                    </tr>
                                    <?php } // end barang in group ?>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } // end groups loop
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
        <?php }
        } ?>

        <?php if (count($ob_nonpaket) > 0) { ?>
        <div class="row mt-2">
            <div class="col border border-bottom-0 px-0">
                <table class="table table-sm m-0 text-sm">
                    <?php
                    foreach ($ob_nonpaket as $db) {
                        $total_item += 1;
                        $dp = $data['barang'][$db['id_barang']];

                        if ($db['harga_jual'] > 0) {
                            $harga_satuan = $db['harga_jual'];
                        } else {
                            $harga_satuan = $dp['harga_' . $id_pelanggan_jenis];
                        }

                        if ($db['price_locker'] == 1) {
                            $classKeyPrice = 'text-danger';
                            $total_order += (($harga_satuan * $db['qty']) + $mgpaket[$db['paket_ref']]['harga_paket']);
                            $totalnya = ($harga_satuan * $db['qty']) + $mgpaket[$db['paket_ref']]['harga_paket'];
                        } else {
                            $total_order += ($harga_satuan * $db['qty']);
                            $totalnya = ($harga_satuan * $db['qty']);
                        }

                        $total_order -= ($db['diskon'] * $db['qty']);

                    ?>
                        <tr>
                            <td class="text-secondary text-end ps-2">
                                #<?= $db['id'] ?><br><?= $db['sds'] == 1 ? "<span class='text-danger'>S</span>" : "" ?>
                            </td>
                            <td>
                                <?= trim($dp['brand'] . " " . $dp['model'])  ?><?= $dp['product_name'] ?><?= $db['price_locker'] == 1 ? ' <i class="fa-solid fa-key"></i>' : '' ?>
                                <?= $db['sn'] <> "" ? "<br>" . $db['sn'] : "" ?>

                            </td>
                            <td class="text-end">
                                <?= number_format($db['qty']) ?>x<br>
                                <?php if ($db['ref'] == '' || isset($_SESSION['edit'][$this->userData['id_user']])) { ?>
                                    <b><span data-bs-toggle="modal" data-code="<?= $db['id_barang'] ?>" data-jenis="<?= $db['jenis_target'] ?>" data-bs-target="#exampleModalPbarang" style="cursor: pointer;" class="tetapkanHargaBarang px-2">P</span></b>
                                <?php } ?>
                                <b><span data-bs-toggle="modal" data-id="<?= $db['id'] . "_" . $dp['harga_' . $id_pelanggan_jenis] ?>" data-diskon="<?= (int)$db['diskon'] ?>" data-bs-target="#modalDiskonBarang" style="cursor: pointer;" class="tetapkanDiskonBarang pe-2">D</span></b>

                                <?php
                                $harga_semula = "";
                                if ($db['diskon'] > 0) {
                                    $harga_semula = "<s>" . number_format($harga_satuan) . "</s>";
                                    $harga_satuan -= $db['diskon'];
                                }

                                $totalnya -= ($db['diskon'] * $db['qty']);
                                ?>
                                <?= ($db['price_locker'] == 0) ? $harga_semula . " @" . number_format($harga_satuan)  : "" ?>
                            </td>
                            <td class="text-end pe-2"><?= number_format($totalnya) ?></td>
                            <td class="pt-2" style="width: 30px;"><a class="deleteItemBarang" data-id="<?= $db['id'] ?>" href="#"><i class="text-danger fa-regular fa-circle-xmark"></i></a></td>
                        </tr>
                    <?php } ?>
                </table>
            </div>
        </div>
        <?php } ?>
        <div class="row mt-2">
            <div class="col text-end border">
                <?= $total_item ?> Items
            </div>
            <div class="col text-end border">
                <span class="fw-bold" id="total_order" data-val="<?= $total_order ?>">Total Rp<?= number_format($total_order) ?></span>
            </div>
        </div>
    </div>
</main>

<?php require_once('form.php') ?>
<div id="form-pick-modals"></div>
<div id="formPickLoader" class="form-pick-loader d-none" aria-live="polite" aria-busy="false">
    <div class="form-pick-loader-box text-center">
        <div class="spinner-border text-primary" style="width: 2rem; height: 2rem;" role="status"></div>
        <div class="mt-1 text-primary small fw-bold">Memuat data...</div>
    </div>
</div>
<style>
    .form-pick-loader {
        position: fixed;
        left: 50%;
        top: 50%;
        transform: translate(-50%, -50%);
        z-index: 10050;
        background: transparent;
        pointer-events: none;
    }

    .form-pick-loader-box {
        padding: 0;
        background: transparent;
        box-shadow: none;
    }

    .detail-load-panel.is-loading {
        min-height: 120px;
        position: relative;
    }

    .detail-load-panel.is-loading::before {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.75);
        z-index: 1;
    }

    .detail-load-panel .detail-load-spinner {
        position: absolute;
        left: 50%;
        top: 50%;
        transform: translate(-50%, -50%);
        z-index: 2;
        text-align: center;
    }

    .paket-group-card {
        border: 1px solid #ced4da;
        border-left: 4px solid #495057;
        border-radius: 0.35rem;
        background: #fff;
        overflow: hidden;
        margin: 0 0.35rem 0.15rem;
    }

    .paket-group-card .paket-group-head {
        background: #e9ecef;
        border-bottom: 1px solid #ced4da;
    }

    .paket-group-card .paket-group-head td {
        padding-top: 0.4rem;
        padding-bottom: 0.4rem;
    }

    .paket-group-card .table > :not(caption) > * > * {
        border-bottom-color: #e9ecef;
    }

    .paket-group-card .paket-group-item-detail td {
        background: #f8f9fa;
    }

    .paket-group-row > td {
        background: transparent !important;
    }
</style>
<div class="modal fade" id="modalUpdateError" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Terjadi Kesalahan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="updateErrorText" class="text-danger"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>

<!-- Confirmation Modal -->
<div class="modal fade" id="modalConfirm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning bg-gradient text-dark" id="modalConfirmHeader">
                <h6 class="modal-title" id="modalConfirmTitle">Konfirmasi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="modalConfirmText" class="text-dark"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-sm btn-danger" id="modalConfirmYes">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>
</div>

<script>
    var formPickLoaded = false;
    var formPickLoading = false;
    var formPickCallbacks = [];
    var pendingAffTarget = null;
    var pickModalTargets = ['#exampleModal', '#exampleModalPaket', '#exampleModalJasa', '#exampleModalB', '#exampleModalAff'];

    function applyAffTargetToForm() {
        if (!pendingAffTarget) {
            return;
        }
        $('#form-pick-modals input#aff_target, #form-pick-modals input[name="aff_target"]').val(pendingAffTarget);
    }

    function initFormPickSelectize() {
        $('#form-pick-modals .tize').each(function() {
            if (!this.selectize) {
                $(this).selectize();
            }
        });
    }

    function showFormPickLoader() {
        $('#formPickLoader').removeClass('d-none').attr('aria-busy', 'true');
    }

    function hideFormPickLoader() {
        $('#formPickLoader').addClass('d-none').attr('aria-busy', 'false');
    }

    function loadFormPickModals(done) {
        if (formPickLoaded) {
            if (typeof done === 'function') done();
            return;
        }
        if (typeof done === 'function') {
            formPickCallbacks.push(done);
        }
        if (formPickLoading) {
            return;
        }
        formPickLoading = true;
        showFormPickLoader();
        $('#form-pick-modals').load('<?= PV::BASE_URL ?>Buka_Order/form_modals/<?= $id_pelanggan_jenis ?>', function(response, status) {
            hideFormPickLoader();
            if (status === 'error' || !response) {
                formPickLoading = false;
                formPickCallbacks = [];
                showAlert('Gagal memuat data form. Silakan coba lagi.', 'danger');
                return;
            }
            formPickLoaded = true;
            formPickLoading = false;
            initFormPickSelectize();
            var callbacks = formPickCallbacks.slice();
            formPickCallbacks = [];
            callbacks.forEach(function(cb) {
                cb();
            });
        });
    }

    function showDetailLoader($panel) {
        $panel.addClass('detail-load-panel is-loading');
        if ($panel.find('.detail-load-spinner').length === 0) {
            $panel.append(
                '<div class="detail-load-spinner">' +
                '<div class="spinner-border spinner-border-sm text-primary" role="status"></div>' +
                '<div class="small text-muted mt-1">Memuat...</div>' +
                '</div>'
            );
        }
    }

    function hideDetailLoader($panel) {
        $panel.removeClass('is-loading');
        $panel.find('.detail-load-spinner').remove();
    }

    function loadDetailPanel($panel, url) {
        var prevXhr = $panel.data('detailLoadXhr');
        if (prevXhr && prevXhr.readyState !== 4) {
            prevXhr.abort();
        }
        showDetailLoader($panel);
        var xhr = $.ajax({
            url: url,
            type: 'GET',
            success: function(response) {
                hideDetailLoader($panel);
                $panel.html(response);
            },
            error: function(_xhr, status) {
                hideDetailLoader($panel);
                if (status !== 'abort') {
                    $panel.html('<div class="text-danger small py-2">Gagal memuat detail produk.</div>');
                }
            }
        });
        $panel.data('detailLoadXhr', xhr);
    }

    function openPickModal(target) {
        if (target === '#exampleModalAff') {
            applyAffTargetToForm();
        }
        var modalEl = document.querySelector(target);
        if (!modalEl) {
            return false;
        }
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        return true;
    }

    function requestOpenPickModal(target) {
        if (pickModalTargets.indexOf(target) === -1) {
            return;
        }
        if (formPickLoaded) {
            openPickModal(target);
            return;
        }
        if (!formPickLoading) {
            showFormPickLoader();
        }
        loadFormPickModals(function() {
            openPickModal(target);
        });
    }

    var bukaOrderEvt = '.bukaOrder';
    // Content reload = halaman baru: selalu buka kunci submit.
    // Debounce double-fire tetap lewat lastSubmitAt di beginBukaOrderSubmit.
    window.bukaOrderAddBusy = false;
    window.bukaOrderAddXhr = null;
    if (typeof window.bukaOrderLastSubmitAt === 'undefined') {
        window.bukaOrderLastSubmitAt = 0;
    }
    if (typeof window.bukaOrderDbg === 'undefined') {
        window.bukaOrderDbg = {
            page: Math.random().toString(36).slice(2, 8),
            calls: 0,
            sent: 0,
            reload: 0
        };
    }
    window.bukaOrderDbg.reload += 1;

    window.bukaOrderDbgFields = function() {
        var h = 0;
        try {
            var ev = jQuery._data(document, 'events') || {};
            ['submit', 'click', 'keydown'].forEach(function(type) {
                (ev[type] || []).forEach(function(o) {
                    if (o.namespace && String(o.namespace).indexOf('bukaOrderAdd') !== -1) {
                        h += 1;
                    }
                });
            });
        } catch (e) {}
        return {
            dbg_page: window.bukaOrderDbg.page,
            dbg_calls: window.bukaOrderDbg.calls,
            dbg_sent: window.bukaOrderDbg.sent,
            dbg_reload: window.bukaOrderDbg.reload,
            dbg_handlers: h
        };
    };

    window.newBukaOrderIdempotencyKey = function() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'bo_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 12);
    };

    window.resetBukaOrderSubmit = function($el) {
        window.bukaOrderAddBusy = false;
        window.bukaOrderAddXhr = null;
        if (!$el || !$el.length) {
            return;
        }
        $el.data('ajaxSubmitting', false);
        if ($el.is('form')) {
            $el.find('button[type="submit"]').prop('disabled', false);
        } else {
            $('#exampleModalB .btnAddBarangRow').each(function() {
                if ($(this).data('stockDisabled') || $(this).attr('data-stock-disabled') === '1') {
                    return;
                }
                $(this).prop('disabled', false);
            });
            $('#exampleModalB .barang-qty-input').each(function() {
                if ($(this).data('stockDisabled') || $(this).attr('data-stock-disabled') === '1') {
                    return;
                }
                $(this).prop('disabled', false);
            });
        }
        $('form.ajax:visible button[type="submit"]').prop('disabled', false);
    };

    window.beginBukaOrderSubmit = function($el) {
        var now = Date.now();
        if (window.bukaOrderAddBusy) {
            return false;
        }
        // Debounce singkat: cegah double-fire 1 klik, tetap izinkan tambah lagi setelahnya
        if (now - (window.bukaOrderLastSubmitAt || 0) < 600) {
            return false;
        }
        if ($el && $el.data('ajaxSubmitting')) {
            return false;
        }
        window.bukaOrderAddBusy = true;
        window.bukaOrderLastSubmitAt = now;
        if ($el && $el.length) {
            $el.data('ajaxSubmitting', true);
            if ($el.is('form')) {
                $el.find('button[type="submit"]').prop('disabled', true);
            } else {
                $el.prop('disabled', true);
                $('#exampleModalB .btnAddBarangRow').prop('disabled', true);
                $('#exampleModalB .barang-qty-input').prop('disabled', true);
            }
        }
        $('form.ajax:visible button[type="submit"]').prop('disabled', true);
        return true;
    };

    function disposePickModals() {
        if (typeof window.cleanupBootstrapModals === 'function') {
            window.cleanupBootstrapModals();
            return;
        }
        pickModalTargets.forEach(function(sel) {
            var el = document.querySelector(sel);
            if (!el || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                return;
            }
            var inst = bootstrap.Modal.getInstance(el);
            if (inst) {
                try {
                    inst.dispose();
                } catch (e) {}
            }
        });
        document.querySelectorAll('.modal-backdrop').forEach(function(b) {
            b.remove();
        });
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    }

    function finishBukaOrderAddSuccess($el) {
        // Tutup modal dulu, lalu cleanup global sebelum content() ganti HTML
        // (hindari backdrop sangkut saat #content diganti)
        if ($el && $el.length) {
            var modalEl = $el.closest('.modal')[0];
            if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                try {
                    var inst = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl);
                    inst.hide();
                } catch (e) {}
            }
        }
        if (typeof window.cleanupBootstrapModals === 'function') {
            window.cleanupBootstrapModals();
        } else {
            disposePickModals();
        }
        formPickLoaded = false;
        formPickLoading = false;
        formPickCallbacks = [];
        $('#form-pick-modals').empty();
        window.bukaOrderAddBusy = false;
        window.bukaOrderAddXhr = null;
        content();
    }

    function submitBarangRow($btn) {
        window.bukaOrderDbg.calls += 1;
        if (!$btn || !$btn.length || $btn.prop('disabled')) {
            return;
        }
        if (!window.beginBukaOrderSubmit($btn)) {
            return;
        }
        var $row = $btn.closest('tr');
        var qty = parseInt($row.find('.barang-qty-input').val(), 10) || 1;
        if (qty < 1) {
            window.resetBukaOrderSubmit($btn);
            showAlert('Jumlah minimal 1', 'danger');
            return;
        }
        var idPaket = $('#paket_barang').val() || '';
        var idempotencyKey = window.newBukaOrderIdempotencyKey();
        window.bukaOrderDbg.sent += 1;
        var postData = $.extend({
            kode: $btn.data('kode'),
            sds: $btn.data('sds'),
            sn: $btn.data('sn') || '',
            qty: qty,
            id_paket: idPaket,
            idempotency_key: idempotencyKey
        }, window.bukaOrderDbgFields());
        window.bukaOrderAddXhr = $.ajax({
            url: $btn.data('action'),
            type: 'POST',
            data: postData,
            success: function(res) {
                if (res == 0) {
                    finishBukaOrderAddSuccess($btn);
                    // busy tetap true; content() reload akan set ulang halaman
                } else {
                    if (typeof showToast === 'function') {
                        showToast(res, 'danger');
                    } else {
                        showAlert(res, 'danger');
                    }
                    window.resetBukaOrderSubmit($btn);
                }
            },
            error: function() {
                if (typeof showToast === 'function') {
                    showToast('Gagal menambahkan barang. Coba lagi.', 'danger');
                } else {
                    showAlert('Gagal menambahkan barang. Coba lagi.', 'danger');
                }
                window.resetBukaOrderSubmit($btn);
            }
        });
    }

    $(document).off('click' + bukaOrderEvt, '.buka-order-pick').on('click' + bukaOrderEvt, '.buka-order-pick', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        var target = $(this).attr('data-bs-target');
        if ($(this).hasClass('aff')) {
            pendingAffTarget = $(this).attr('data-id');
            applyAffTargetToForm();
        }
        requestOpenPickModal(target);
        return false;
    });

    // Capture-phase: cegah Bootstrap data-api sebelum modal HTML ada (termasuk HTML cache lama)
    if (window._bukaOrderPickCapture) {
        document.removeEventListener('click', window._bukaOrderPickCapture, true);
    }
    window._bukaOrderPickCapture = function(e) {
        var el = e.target && e.target.closest ? e.target.closest('.buka-order-pick, [data-bs-toggle="modal"]') : null;
        if (!el) {
            return;
        }
        var target = el.getAttribute('data-bs-target');
        if (pickModalTargets.indexOf(target) === -1) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        if (el.classList.contains('aff')) {
            pendingAffTarget = el.getAttribute('data-id');
            applyAffTargetToForm();
        }
        requestOpenPickModal(target);
    };
    document.addEventListener('click', window._bukaOrderPickCapture, true);

    $(document).ready(function() {
        $('.tize:not(.ajax-pelanggan)').selectize();

        $('select.ajax-pelanggan').selectize({
            valueField: 'id',
            labelField: 'nama',
            searchField: ['nama', 'no_hp'],
            options: <?= $data['pelanggan_init'] ?>,
            create: false,
            render: {
                option: function(item, escape) {
                    return '<div style="padding: 6px 15px;">' +
                        '<span>' + escape(item.nama) + '</span>' +
                        ' #<small>' + escape(item.id).substring(escape(item.id).length - 2) + '</small>' +
                        ' <br><small>' + escape(item.no_hp) + '</small>' +
                        '</div>';
                },
                item: function(item, escape) {
                    return '<div style="padding: 2px 10px;">' + escape(item.inisial) + ' ' + escape(item.nama) + '</div>';
                }
            },
            load: function(query, callback) {
                if (query.length < 2) return callback();
                $.ajax({
                    url: '<?= PV::BASE_URL ?>Buka_Order/search_pelanggan/<?= $id_pelanggan_jenis ?>',
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        q: query
                    },
                    error: function() {
                        callback();
                    },
                    success: function(res) {
                        callback(res);
                    }
                });
            }
        });
    });

    // Helper function to show toast notification
    function showToast(message, type) {
        type = type || 'danger';
        var container = document.querySelector('.toast-container');
        if (!container) return;
        var bgClass = type === 'danger' ? 'bg-danger text-white' : type === 'success' ? 'bg-success text-white' : type === 'warning' ? 'bg-warning text-dark' : 'bg-info text-white';
        var icon = type === 'danger' ? 'fa-exclamation-circle' : type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';

        var toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center border-0 shadow ' + bgClass;
        toastEl.setAttribute('role', 'alert');
        toastEl.innerHTML = '<div class="d-flex">' +
            '<div class="toast-body d-flex align-items-center">' +
            '<i class="fas ' + icon + ' me-2 fs-5 flex-shrink-0"></i>' +
            '<span>' + message + '</span>' +
            '</div>' +
            '<button type="button" class="btn-close ' + (type === 'warning' ? '' : 'btn-close-white') + ' me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
            '</div>';

        container.appendChild(toastEl);
        var toast = new bootstrap.Toast(toastEl, { delay: 4500 });
        toastEl.addEventListener('hidden.bs.toast', function() { toastEl.remove(); });
        toast.show();
    }

    function showAlert(message, type) { showToast(message, type || 'danger'); }

    function showProsesError(response) {
        var message = $.trim(String(response || 'Gagal memproses transaksi.'));
        var validationPrefix = 'VALIDASI_JENIS_PELANGGAN:';

        if (message.indexOf(validationPrefix) === 0) {
            showToast($.trim(message.substring(validationPrefix.length)), 'warning');
            return;
        }

        showAlert(message, 'danger');
    }

    // Helper function to show confirmation modal
    function showConfirm(message, onConfirm, options = {}) {
        const title = options.title || 'Konfirmasi';
        const confirmText = options.confirmText || 'Ya, Lanjutkan';
        const confirmClass = options.confirmClass || 'btn-danger';
        const type = options.type || 'warning';

        $('#modalConfirmText').html(message);
        $('#modalConfirmTitle').text(title);
        $('#modalConfirmYes').text(confirmText);
        $('#modalConfirmYes').removeClass('btn-danger btn-success btn-primary btn-warning').addClass(confirmClass);

        // Change header color based on type
        const header = $('#modalConfirmHeader');
        if (type === 'danger') {
            header.removeClass('bg-success bg-warning bg-info').addClass('bg-danger text-white');
            header.find('.btn-close').addClass('btn-close-white');
        } else if (type === 'warning') {
            header.removeClass('bg-danger bg-success bg-info').addClass('bg-warning text-dark');
            header.find('.btn-close').removeClass('btn-close-white');
        }

        var modal = new bootstrap.Modal(document.getElementById('modalConfirm'));
        modal.show();

        // Remove previous click handlers and add new one
        $('#modalConfirmYes').off('click').on('click', function() {
            modal.hide();
            if (typeof onConfirm === 'function') {
                onConfirm();
            }
        });
    }

    $(".updateNote").click(function() {
        $("input[name=note_val]").val($(this).attr('data-note_val'));
        $("input[name=note_mode]").val($(this).attr('data-note_mode'));
        $("input[name=note_id]").val($(this).attr('data-id'));
    })

    $('select[name=id_pelanggan]').change(function() {
        $('input[name=new_customer]').val("");
        $('input[name=hp]').val("");
    })

    $('input[name=new_customer]').keypress(function() {
        $("#pelanggan")[0].selectize.clear();
    })

    $('input[name=new_customer]').keyup(function() {
        setCookie('new_user', $(this).val(), 1);
    })

    $('input[name=hp]').keyup(function() {
        setCookie('hp', $(this).val(), 1);
    })

    function setCookie(cname, cvalue, exdays) {
        const d = new Date();
        d.setTime(d.getTime() + (exdays * 24 * 60 * 60 * 1000));
        let expires = "expires=" + d.toUTCString();
        document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
    }

    $("button.delError").click(function() {
        var id_ = $(this).attr('data-id');
        $.post("<?= PV::BASE_URL ?>Buka_Order/delete_error", {
                id: id_
            },
            function() {
                location.reload(true);
            });
    })

    $(document).off('change' + bukaOrderEvt, 'select.loadDetail').on('change' + bukaOrderEvt, 'select.loadDetail', function() {
        var produk = this.value;
        if (produk != "") {
            loadDetailPanel($("div#detail"), '<?= PV::BASE_URL ?>Buka_Order/load_detail/' + produk);
        }
    });

    $(document).off('change' + bukaOrderEvt, 'select.loadDetail_aff').on('change' + bukaOrderEvt, 'select.loadDetail_aff', function() {
        var produk = this.value;
        if (produk != "") {
            loadDetailPanel($("div#detail_aff"), '<?= PV::BASE_URL ?>Buka_Order/load_detail/' + produk);
        }
    });

    $(document).off('change' + bukaOrderEvt, 'select.loadDetail_Jasa').on('change' + bukaOrderEvt, 'select.loadDetail_Jasa', function() {
        var produk = this.value;
        if (produk != "") {
            loadDetailPanel($("div#detail_jasa"), '<?= PV::BASE_URL ?>Buka_Order/load_detail/' + produk);
        }
    });

    $(document).off('change' + bukaOrderEvt, 'select.loadDetail_Barang').on('change' + bukaOrderEvt, 'select.loadDetail_Barang', function() {
        var produk = this.value;
        var $sel = $(this);
        var prefix = '';
        try {
            // selectize: option asli tetap di <select>
            prefix = String($sel.find('option:selected').attr('data-code-prefix') || '').toUpperCase();
        } catch (e) {}
        if (prefix === 'B1') {
            var msg = 'Barang ini bonus, tidak untuk di perjual belikan, hanya tambahkan jika benar-benar untuk bonus';
            if (typeof showAlert === 'function') {
                showAlert(msg, 'danger');
            } else {
                alert(msg);
            }
        }
        if (produk != "") {
            loadDetailPanel($("div#detail_barang"), '<?= PV::BASE_URL ?>Buka_Order/load_detail_barang/' + produk + '/<?= $id_pelanggan_jenis ?>');
        }
    });

    $("span.tetapkanHarga").click(function() {
        var produk = $(this).attr("data-produk");
        var harga_code = $(this).attr("data-code");
        var id_produk = $(this).attr("data-id_produk");
        $("span.produk_harga").html(produk);
        $("input[name=harga_code]").val(harga_code);
        $("input[name=id_produk]").val(id_produk);
    })

    $("span.tetapkanHargaBarang").click(function() {
        var code = $(this).attr("data-code");
        var jenis_pelanggan = $(this).attr("data-jenis");
        $("input[name=code_barang").val(code);
    })

    $("span.tetapkanNama").click(function() {
        var product_code = $(this).attr("data-code");
        $("input[name=product_code").val(product_code);
    })

    function diskonSetMax($form) {
        var harga = parseFloat($form.find(".harga_acuan").val() || 0);
        var mode = $form.find(".diskon_mode").val();
        $form.find(".diskon_value").attr('max', mode === 'percent' ? 100 : harga);
    }

    // Hitung nominal dari input user (Rp atau %) lalu simpan ke hidden `diskon`.
    function diskonRecompute($form) {
        var harga = parseFloat($form.find(".harga_acuan").val() || 0);
        var mode = $form.find(".diskon_mode").val();
        var val = parseFloat($form.find(".diskon_value").val() || 0);
        if (isNaN(val)) val = 0;
        var nominal = (mode === 'percent') ? Math.round(harga * val / 100) : Math.round(val);
        if (nominal > harga) nominal = Math.round(harga);
        if (nominal < 0) nominal = 0;
        $form.find(".diskon_hidden").val(nominal);
        diskonSetMax($form);
        $form.find(".diskon_hint").text(val > 0 ? ('= Rp ' + nominal.toLocaleString('id-ID')) : '');
    }

    // Tampilkan nilai input dari nominal tersimpan (dipakai saat buka modal / ganti mode).
    function diskonRenderFromNominal($form) {
        var harga = parseFloat($form.find(".harga_acuan").val() || 0);
        var mode = $form.find(".diskon_mode").val();
        var nominal = parseFloat($form.find(".diskon_hidden").val() || 0);
        if (isNaN(nominal)) nominal = 0;
        var val = (mode === 'percent' && harga > 0) ? Math.round(nominal / harga * 1000) / 10 : nominal;
        $form.find(".diskon_value").val(val);
        diskonSetMax($form);
        $form.find(".diskon_hint").text(nominal > 0 ? ('= Rp ' + nominal.toLocaleString('id-ID')) : '');
    }

    $("span.tetapkanDiskon").click(function() {
        var produk = $(this).attr("data-produk");
        var parse = $(this).attr("data-parse");
        var diskon = $(this).attr("data-diskon") || "0";
        var parts = String(parse).split("_");
        var harga = parseFloat(parts[parts.length - 1] || 0);
        $("span.produk_harga").html(produk);
        var $f = $("#modalDiskon form");
        $f.find("input[name=parse]").val(parse);
        $f.find(".harga_acuan").val(harga);
        $f.find(".diskon_hidden").val(diskon);
        $f.find(".diskon_mode").val("rp");
        diskonRenderFromNominal($f);
    })

    $("span.tetapkanDiskonBarang").click(function() {
        var id = $(this).attr("data-id");
        var diskon = $(this).attr("data-diskon") || "0";
        var parts = String(id).split("_");
        var harga = parseFloat(parts[parts.length - 1] || 0);
        var $f = $("#modalDiskonBarang form");
        $f.find("input[name=id_barang_diskon]").val(id);
        $f.find(".harga_acuan").val(harga);
        $f.find(".diskon_hidden").val(diskon);
        $f.find(".diskon_mode").val("rp");
        diskonRenderFromNominal($f);
    })

    $(document).off("input.diskon").on("input.diskon", ".diskon_value", function() {
        diskonRecompute($(this).closest("form"));
    });

    $(document).off("change.diskon").on("change.diskon", ".diskon_mode", function() {
        diskonRenderFromNominal($(this).closest("form"));
    });

    $(document).off('click' + bukaOrderEvt, 'a.aff').on('click' + bukaOrderEvt, 'a.aff', function() {
        pendingAffTarget = $(this).attr('data-id');
        applyAffTargetToForm();
    });

    $("a.deleteItem").click(function() {
        var id = $(this).attr("data-id_order");
        $.ajax({
            url: "<?= PV::BASE_URL ?>Buka_Order/deleteOrder",
            data: {
                id_order: id
            },
            type: "POST",
            success: function(res) {
                if (res == 0) {
                    content();
                } else {
                    showAlert(res, 'danger');
                }
            }
        });
    })

    $("a.deleteItemBarang").click(function() {
        var id = $(this).attr("data-id");
        $.ajax({
            url: "<?= PV::BASE_URL ?>Buka_Order/deleteOrderBarang",
            data: {
                id: id
            },
            type: "POST",
            success: function(res) {
                if (res == 0) {
                    content();
                } else {
                    showAlert(res, 'danger');
                }
            }
        });
    })

    function closeFormModal($form) {
        var modalEl = $form.closest('.modal')[0];
        if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
    }

    // Handler document hanya sekali — cegah stacking tiap content() reload
    if (!window.bukaOrderDocHandlersBound) {
        window.bukaOrderDocHandlersBound = true;

        $(document).on('click.bukaOrderAdd', '.btnAddBarangRow', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            if (typeof window.submitBarangRowFn === 'function') {
                window.submitBarangRowFn($(this));
            }
        });

        $(document).on('keydown.bukaOrderAdd', '#detail_barang .barang-qty-input', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                e.stopImmediatePropagation();
                var $btn = $(this).closest('tr').find('.btnAddBarangRow');
                if ($btn.length && !$btn.prop('disabled') && typeof window.submitBarangRowFn === 'function') {
                    window.submitBarangRowFn($btn);
                }
            }
        });

        $(document).on('submit.bukaOrderAdd', 'form.ajax', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            if (typeof window.submitAjaxFormFn === 'function') {
                window.submitAjaxFormFn($(this));
            }
            return false;
        });
    }

    // Update fungsi yang dipanggil handler (tiap reload content)
    window.submitBarangRowFn = submitBarangRow;
    window.submitAjaxFormFn = function($form) {
        window.bukaOrderDbg.calls += 1;
        if (!$form || !$form.length) {
            return;
        }
        if (!window.beginBukaOrderSubmit($form)) {
            return;
        }
        var action = ($form.attr('action') || '');
        var isAddCart = /Buka_Order\/(add|add_paket|add_barang)/.test(action);
        var postData = $form.serialize();
        if (isAddCart) {
            window.bukaOrderDbg.sent += 1;
            postData += '&idempotency_key=' + encodeURIComponent(window.newBukaOrderIdempotencyKey());
            postData += '&' + $.param(window.bukaOrderDbgFields());
        }
        window.bukaOrderAddXhr = $.ajax({
            url: action,
            data: postData,
            type: $form.attr("method"),
            success: function(res) {
                if (res == 0) {
                    finishBukaOrderAddSuccess($form);
                } else {
                    showAlert(res, 'danger');
                    window.resetBukaOrderSubmit($form);
                }
            },
            error: function() {
                showAlert('Gagal menambahkan item. Coba lagi.', 'danger');
                window.resetBukaOrderSubmit($form);
            }
        });
    };

    // Hapus handler lama ber-namespace .bukaOrder (versi sebelumnya)
    $(document).off('click.bukaOrder', '.btnAddBarangRow');
    $(document).off('keydown.bukaOrder', '#detail_barang .barang-qty-input');
    $(document).off('submit.bukaOrder', 'form.ajax');

    $("form.proses").on("submit", function(e) {
        e.preventDefault();
        $.ajax({
            url: $(this).attr('action'),
            data: $(this).serialize(),
            type: $(this).attr("method"),
            success: function(res) {
                if (isNumeric(res) == false) {
                    showProsesError(res);
                } else {
                    location.href = "<?= PV::BASE_URL ?>Data_Operasi/index/" + res;
                }
            }
        });
    });

    $('a.submit').on('click', function(e) {
        e.preventDefault();

        var paid = parseInt($("#paid").attr('data-val'));
        var total_o = parseInt($("#total_order").attr('data-val'));

        $.ajax({
            url: $(this).attr('href'),
            type: 'POST',
            data: {},
            cache: false,
            success: function(res) {
                if (isNumeric(res) == false) {
                    if ($.trim(String(res)).indexOf('VALIDASI_JENIS_PELANGGAN:') === 0) {
                        showProsesError(res);
                    } else {
                        $("#updateErrorText").text(res);
                        var m = new bootstrap.Modal(document.getElementById('modalUpdateError'));
                        m.show();
                    }
                } else {
                    location.href = "<?= PV::BASE_URL ?>Data_Operasi/index/" + res;
                }
            }
        });
    });

    function isNumeric(str) {
        if (typeof str != "string") return false
        return !isNaN(str) &&
            !isNaN(parseFloat(str))
    }

    var click = 0;
    $("span.edit_n").on('dblclick', function() {
        var value = $(this).html();

        click = click + 1;
        if (click != 1) {
            return;
        }

        var id = $(this).attr('data-id');
        var value_before = value;
        var span = $(this);
        span.html("<input type='number' id='value_3313' style='text-align:center;width:70px' value=" + value + ">");

        $("#value_3313").focus();
        $("#value_3313").focusout(function() {
            var value_after = $(this).val();
            if (value_after === value_before) {
                span.html(value_before);
                click = 0;
            } else {
                $.ajax({
                    url: '<?= PV::BASE_URL ?>Buka_Order/updateCell_N',
                    data: {
                        'id': id,
                        'value': value_after,
                    },
                    type: 'POST',
                    success: function(res) {
                        if (res == 0) {
                            content();
                        } else {
                            showAlert(res, 'danger');
                        }
                    },
                });
            }
        });
    });

    var click_paket = 0;
    $("span.edit_paket_qty").on('dblclick', function() {
        var value = $(this).html();

        click_paket = click_paket + 1;
        if (click_paket != 1) {
            return;
        }

        var paket_group = $(this).attr('data-paket_group');
        var paket_ref = $(this).attr('data-paket_ref');
        var value_before = value;
        var span = $(this);
        span.html("<input type='number' id='value_paket_qty' style='text-align:center;width:70px' value=" + value + ">");

        $("#value_paket_qty").focus();
        $("#value_paket_qty").focusout(function() {
            var value_after = $(this).val();
            if (value_after === value_before) {
                span.html(value_before);
                click_paket = 0;
            } else {
                $.ajax({
                    url: '<?= PV::BASE_URL ?>Buka_Order/update_paket_qty',
                    data: {
                        'paket_group': paket_group,
                        'paket_ref': paket_ref,
                        'paket_qty_old': value_before,
                        'paket_qty_new': value_after,
                    },
                    type: 'POST',
                    success: function(res) {
                        if (res == 0) {
                            content();
                        } else {
                            showAlert(res, 'danger');
                        }
                    },
                });
            }
        });
    });

    // ========== NEW SERVER-SIDE EDIT SYSTEM ==========
    <?php if (isset($_SESSION['edit'][$this->userData['id_user']])) { ?>

        // Cancel button - Restore from snapshot
        $('#btnCancelEdit').on('click', function() {
            showConfirm(
                '<strong>Batalkan semua perubahan?</strong><br><br>Semua perubahan yang sudah dilakukan akan dikembalikan ke kondisi awal saat mulai edit.',
                function() {
                    // Show loading
                    $('#btnCancelEdit').html('<span class="spinner-border spinner-border-sm"></span> Membatalkan...');
                    $('#btnCancelEdit').prop('disabled', true);

                    $.ajax({
                        url: '<?= PV::BASE_URL ?>Buka_Order/cancel_edit',
                        type: 'POST',
                        success: function(res) {
                            if (res == 0) {
                                showAlert('Perubahan berhasil dibatalkan', 'success');
                                setTimeout(function() {
                                    location.href = "<?= PV::BASE_URL ?>Data_Operasi/index/<?= isset($_SESSION['edit'][$this->userData['id_user']]) ? $_SESSION['edit'][$this->userData['id_user']][3] : 0 ?>";
                                }, 600);
                            } else {
                                showAlert(res, 'danger');
                                $('#btnCancelEdit').html('Cancel');
                                $('#btnCancelEdit').prop('disabled', false);
                            }
                        },
                        error: function() {
                            showAlert('Terjadi kesalahan saat membatalkan perubahan', 'danger');
                            $('#btnCancelEdit').html('Cancel');
                            $('#btnCancelEdit').prop('disabled', false);
                        }
                    });
                }, {
                    title: 'Batalkan Perubahan',
                    confirmText: 'Ya, Batalkan',
                    confirmClass: 'btn-danger',
                    type: 'danger'
                }
            );
        });

        // Override Update button to commit edit session
        $('a.submit').off('click').on('click', function(e) {
            e.preventDefault();

            var url = $(this).attr('href');
            var submitBtn = $(this);

            // Show loading indicator
            submitBtn.find('span').html('<span class="spinner-border spinner-border-sm"></span> Updating...');
            submitBtn.addClass('disabled');

            // First commit the edit session
            $.ajax({
                url: '<?= PV::BASE_URL ?>Buka_Order/commit_edit_session',
                type: 'POST',
                success: function(res) {
                    if (res == 0) {
                        // Now proceed with normal update
                        $.ajax({
                            url: url,
                            type: 'POST',
                            data: {},
                            success: function(res) {
                                if (isNumeric(res) == false) {
                                    showAlert(res, 'danger');
                                    submitBtn.find('span').html('Update');
                                    submitBtn.removeClass('disabled');
                                } else {
                                    location.href = "<?= PV::BASE_URL ?>Data_Operasi/index/" + res;
                                }
                            },
                            error: function() {
                                showAlert('Terjadi kesalahan saat update order', 'danger');
                                submitBtn.find('span').html('Update');
                                submitBtn.removeClass('disabled');
                            }
                        });
                    } else {
                        showAlert(res, 'danger');
                        submitBtn.find('span').html('Update');
                        submitBtn.removeClass('disabled');
                    }
                },
                error: function() {
                    showAlert('Terjadi kesalahan saat commit perubahan', 'danger');
                    submitBtn.find('span').html('Update');
                    submitBtn.removeClass('disabled');
                }
            });
        });

    <?php } ?>
</script>

<script>
    (function () {
        const BASE = '<?= PV::BASE_URL ?>';
        const box = document.getElementById('affBox');
        if (!box) { return; }
        if (window.__affBox) { window.__affBox.reload(); return; }

        function selEl() { return document.getElementById('affTarget'); }
        const summary = document.getElementById('affSummary');
        const detail = document.getElementById('affDetail');
        const missBox = document.getElementById('affMissingBox');
        const btnCheck = document.getElementById('affCheck');
        const btnConvert = document.getElementById('affConvert');
        let last = null;
        let selItem = 0;

        function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
        function rp(n) { return 'Rp' + Number(n || 0).toLocaleString('id-ID'); }

        function currentRef() {
            const b = document.getElementById('affBox');
            return b ? b.dataset.ref : '';
        }

        function loadTargets() {
            const s = document.getElementById('affTarget');
            if (!s) { return Promise.resolve(); }
            return fetch(BASE + 'Buka_Order/aff_targets', { credentials: 'same-origin' })
                .then(r => r.json())
                .then(j => {
                    if (!j.ok) { return; }
                    s.innerHTML = '<option value="">Pilih toko afiliasi...</option>';
                    j.toko.forEach(t => {
                        const o = document.createElement('option');
                        o.value = t.id_toko;
                        o.textContent = t.nama_toko + (t.inisial ? ' (' + t.inisial + ')' : '');
                        s.appendChild(o);
                    });
                });
        }

        function render(j) {
            last = j;
            const s = document.getElementById('affSummary');
            const d = document.getElementById('affDetail');
            const mb = document.getElementById('affMissingBox');
            const bc = document.getElementById('affConvert');
            if (!j.ok) {
                if (s) { s.textContent = j.error || 'Gagal memeriksa'; s.className = 'small text-danger'; }
                if (d) { d.innerHTML = ''; } if (mb) { mb.innerHTML = ''; }
                if (bc) { bc.classList.add('d-none'); }
                return;
            }
            if (j.count === 0) {
                s.className = 'small text-muted';
                s.textContent = 'Tidak ada item produksi yang bisa dikonversi (sudah afiliasi / SPK sudah jalan / tuntas).';
                d.innerHTML = ''; mb.innerHTML = '';
                bc.classList.add('d-none');
                return;
            }
            s.className = 'small ' + (j.ready ? 'text-success' : 'text-danger');
            s.textContent = j.count + ' item • ' + (j.ready ? 'harga lengkap' : (j.missing.length + ' komponen belum ada harga')) + ' • tagihan ' + rp(j.total) + ' → ' + j.target.nama_toko;
            d.innerHTML = j.items.map(it =>
                '<div>' + esc(it.produk) + ' ×' + it.jumlah + ' — ' + rp(it.unit) + '/unit ' +
                (it.complete ? '<span class="badge bg-success">siap</span>' : '<span class="badge bg-danger">' + it.missing.length + ' komponen kurang</span>') + '</div>'
            ).join('');

            if (!j.ready && j.missing.length > 0) {
                if (j.can_fill) {
                    let html = '<div class="table-responsive"><table class="table table-sm mb-1" style="max-width:640px"><thead><tr><th>Komponen kurang</th><th style="width:140px">Harga Rekanan</th></tr></thead><tbody>';
                    j.missing.forEach((m, i) => {
                        html += '<tr><td class="small">' + esc(m.produk) + '<div class="text-muted">' + esc(m.label) + ' <span class="text-muted">' + esc(m.code) + '</span></div></td>' +
                            '<td><input type="text" inputmode="numeric" class="form-control form-control-sm text-end aff-miss" data-produk="' + m.id_produk + '" data-code="' + esc(m.code) + '" value=""></td></tr>';
                    });
                    html += '</tbody></table></div><button type="button" class="btn btn-sm btn-outline-primary py-0" id="affSaveMiss">Simpan Harga</button>';
                    mb.innerHTML = html;
                } else {
                    mb.innerHTML = '<div class="small text-danger">Harga belum lengkap di toko tujuan. Minta MASTER/SPV melengkapi: ' +
                        j.missing.map(m => esc(m.produk) + ' — ' + esc(m.label)).join(', ') + '</div>';
                }
            } else {
                mb.innerHTML = '';
            }
            bc.classList.toggle('d-none', !j.ready);
        }

        function check() {
            const ref = currentRef();
            const s = selEl();
            if (!s) { return; }
            if (s.options.length <= 1) {
                loadTargets().then(check);
                return;
            }
            const target = s.value;
            if (target === '') {
                const msg = document.getElementById('affSummary');
                if (msg) { msg.className = 'small text-muted'; msg.textContent = 'Pilih toko afiliasi dulu.'; }
                return;
            }
            if (!selItem) {
                const msg = document.getElementById('affSummary');
                if (msg) { msg.className = 'small text-muted'; msg.textContent = 'Pilih item dulu lewat tombol Afiliasi di baris item.'; }
                return;
            }
            const msg0 = document.getElementById('affSummary');
            if (msg0) { msg0.className = 'small text-muted'; msg0.textContent = 'Memeriksa harga...'; }
            let body = 'ref=' + encodeURIComponent(ref) + '&id_toko=' + encodeURIComponent(target) + '&id_order_data=' + encodeURIComponent(selItem);
            fetch(BASE + 'Buka_Order/aff_check', {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body
            }).then(r => r.json()).then(render).catch(function () {
                const msg = document.getElementById('affSummary');
                if (msg) { msg.className = 'small text-danger'; msg.textContent = 'Gagal menghubungi server.'; }
            });
        }

        function setItem(id, produk) {
            selItem = parseInt(id, 10) || 0;
            const lbl = document.getElementById('affItemLabel');
            const clr = document.getElementById('affItemClear');
            const box = document.getElementById('affBox');
            if (lbl) {
                lbl.classList.toggle('d-none', !selItem);
                lbl.textContent = selItem ? ('#' + selItem + ' ' + (produk || '')) : '';
            }
            if (clr) { clr.classList.toggle('d-none', !selItem); }
            if (box) { box.classList.remove('d-none'); box.scrollIntoView({ block: 'center' }); }
            const dd = document.getElementById('affDetail');
            const mb = document.getElementById('affMissingBox');
            const bc = document.getElementById('affConvert');
            if (dd) { dd.innerHTML = ''; }
            if (mb) { mb.innerHTML = ''; }
            if (bc) { bc.classList.add('d-none'); }
            const s = document.getElementById('affSummary');
            if (s && selItem) { s.className = 'small text-muted'; s.textContent = 'Item dipilih. Pilih toko afiliasi lalu Cek Harga.'; }
            const selNow = document.getElementById('affTarget');
            if (selNow && selNow.options.length <= 1) { loadTargets(); }
        }

        document.addEventListener('click', function (ev) {
            const one = ev.target.closest('.aff-one');
            if (one) {
                ev.preventDefault();
                setItem(one.dataset.id, one.dataset.produk);
                if (sel && sel.value) { check(); }
                return;
            }
            if (ev.target.closest('#affItemClear')) {
                setItem(0, '');
                const lbl = document.getElementById('affItemLabel');
                if (lbl) { lbl.classList.add('d-none'); }
                const clr = document.getElementById('affItemClear');
                if (clr) { clr.classList.add('d-none'); }
                const s = document.getElementById('affSummary');
                if (s) { s.className = 'small text-muted'; s.textContent = 'Pilih item dulu lewat tombol Afiliasi di baris item.'; }
                return;
            }
            if (ev.target.closest('#affHide')) {
                const b = document.getElementById('affBox');
                if (b) { b.classList.add('d-none'); }
                return;
            }
            if (ev.target.closest('#affCheck')) {
                check();
                return;
            }
            if (ev.target.closest('#affSaveMiss')) {
                const btn = ev.target.closest('#affSaveMiss');
                const rows = [...document.querySelectorAll('.aff-miss')];
                const sSel = selEl();
                const target = sSel ? sSel.value : '';
                if (!document.getElementById('affBox') || !target) { return; }
                btn.disabled = true;
                Promise.all(rows.map(inp => {
                    const v = String(inp.value || '').replace(/[^0-9]/g, '');
                    if (v === '') { return Promise.resolve(); }
                    const fd = new URLSearchParams();
                    fd.append('id_toko', target);
                    fd.append('id_produk', inp.dataset.produk);
                    fd.append('code', inp.dataset.code);
                    fd.append('harga', v);
                    return fetch(BASE + 'Buka_Order/aff_price', { method: 'POST', credentials: 'same-origin', body: fd })
                        .then(r => r.json());
                })).then(res => {
                    btn.disabled = false;
                    const bad = (res || []).filter(x => x && x.ok === 0);
                    if (bad.length) { alert('Sebagian gagal: ' + bad.map(x => x.error).join(', ')); }
                    check();
                });
                return;
            }
            if (ev.target.closest('#affConvert')) {
                const ref = currentRef();
                const s = selEl();
                const target = s ? s.value : '';
                if (target === '') { return; }
                if (!selItem) { alert('Pilih item dulu lewat tombol Afiliasi di baris item.'); return; }
                const lbl = document.getElementById('affItemLabel');
                if (!confirm('Ubah ' + (lbl ? lbl.textContent : 'item ini') + ' menjadi order afiliasi ke ' + (s.options[s.selectedIndex] || {}).textContent + '?')) { return; }
                const btn = ev.target.closest('#affConvert');
                btn.disabled = true;
                const fd = new URLSearchParams();
                fd.append('ref', ref);
                fd.append('id_toko', target);
                fd.append('id_order_data', selItem);
                fetch(BASE + 'Buka_Order/aff_convert', { method: 'POST', credentials: 'same-origin', body: fd })
                    .then(r => r.json())
                    .then(j => {
                        btn.disabled = false;
                        if (!j.ok) { alert('Gagal: ' + (j.error || 'unknown')); return; }
                        alert('Berhasil. ' + j.converted + ' item menjadi afiliasi ke ' + j.target + '. Tagihan ' + rp(j.total) + '.');
                        location.reload();
                    });
            }
        });

        document.addEventListener('change', function (ev) {
            if (ev.target && ev.target.id === 'affTarget') { check(); }
        });

        loadTargets();
        window.__affBox = { reload: function () { loadTargets(); } };
    })();
</script>
