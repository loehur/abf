<?php
$no = 0;
$id_afiliasi[$ref] = 0;
$cs_arr_cek[$ref] = false;
$cs_arr2_cek[$ref] = false;
$id_toko[$ref] = 0;
$id_aff[$ref] = [];
$cs_id_aff[$ref] = 0;

foreach ($dos as $do) {
    $cancel = $do['cancel'];
    $id_ambil = $do['id_ambil'];

    if ($do['id_afiliasi'] <> 0) {
        $id_afiliasi[$ref] = $do['id_afiliasi'];
        $id_aff[$ref][$do['id_afiliasi']]['cs'] = $do['id_user_afiliasi'];
        $id_aff[$ref][$do['id_afiliasi']]['cs_ready'] = $do['ready_aff_cs'];
    }

    $id_toko[$ref] = $do['id_toko'];

    $insertTime = $do['insertTime'];
    $start_date = new DateTime($insertTime);
    $since_start = $start_date->diff(new DateTime(date("Y-m-d H:i:s")));

    $paket_qty_val = isset($do['paket_qty']) && $do['paket_qty'] > 0 ? $do['paket_qty'] : 1;
    $jumlah = ($do['harga'] * $do['jumlah']) + ($do['harga_paket'] * $paket_qty_val);

    if ($cancel == 0 && $do['stok'] == 0) {
        $no++;
    }

    $divisi_arr = unserialize($do['spk_dvs']);
    $countSPK = count($divisi_arr);

    if ($id_ambil == 0) {
        if ($countSPK > 0 && $cancel == 0) {
            $ambil_all[$ref] = false;
        }
    }

    if ($id_toko[$ref] == $this->userData['id_toko']) {
        if ($count_cs && $cs_arr_cek[$ref] == false) {
            if (isset($cs_arr[$do['id_penerima']])) {
                $cs_arr[$do['id_penerima']] += 1;
                $cs_arr_data[$do['id_penerima']] = $ref;
            } else {
                $cs_arr[$do['id_penerima']] = 1;
                $cs_arr_data[$do['id_penerima']] = $ref;
            }
            $cs_arr_cek[$ref] = true;
        }
    } else {
        if ($do['id_afiliasi'] == $this->userData['id_toko']) {
            $cs_id_aff[$ref] = $do['id_user_afiliasi'];
            if ($count_cs && $cs_arr2_cek[$ref] == false) {
                if (isset($cs_arr[$do['id_user_afiliasi']])) {
                    $cs_arr[$do['id_user_afiliasi']] += 1;
                    $cs_arr_data[$do['id_user_afiliasi']] = $ref;
                } else {
                    $cs_arr[$do['id_user_afiliasi']] = 1;
                    $cs_arr_data[$do['id_user_afiliasi']] = $ref;
                }
                $cs_arr2_cek[$ref] = true;
            }
        }
    }

    if ($no == 1) {
        $ada = true;
        $id_pelanggan = $do['id_pelanggan'];
        $dateTime = substr($do['insertTime'], 0, 10);
        $pelanggan = $data['pelanggan'][$do['id_pelanggan']]['nama'];
        $cs = $data['karyawan'][$do['id_penerima']]['nama'];
    }
}

$id_toko_pelanggan = $data['pelanggan'][$id_pelanggan]['id_toko'];
$in_toko = "";
if ($id_toko_pelanggan <> $this->userData['id_toko']) {
    $in_toko = $this->dToko[$id_toko_pelanggan]['inisial'] . " ";
}

$ready_cs_id = 0;
$ready_cs_name = "";
if (isset($data['data_ref'][$ref]['ready_cs']) && (int)$data['data_ref'][$ref]['ready_cs'] !== 0) {
    $ready_cs_id = (int)$data['data_ref'][$ref]['ready_cs'];
    $ready_cs_name = isset($data['karyawan'][$ready_cs_id]) ? $data['karyawan'][$ready_cs_id]['nama'] : '';
} elseif ($id_afiliasi[$ref] <> 0 && $id_afiliasi[$ref] == $this->userData['id_toko']) {
    foreach ($id_aff[$ref] as $aff_val) {
        if (!empty($aff_val['cs_ready'])) {
            $ready_cs_id = (int)$aff_val['cs_ready'];
            $ready_cs_name = isset($data['karyawan'][$ready_cs_id]) ? $data['karyawan'][$ready_cs_id]['nama'] : '';
            break;
        }
    }
}
?>
<div class="row mx-0" id="<?= $ref ?>">
    <div class="col px-1" style="min-width: 200px;">
        <table class="w-100 mb-0 target bg-white border-bottom table <?= $ref ?>">
            <tr data-id="<?= $id_pelanggan ?>">
                <td style="width: 30px;"><span class="cekOrder text-purple" data-bs-toggle="modal" data-bs-target="#modalOrder" style="cursor: pointer;" data-ref="<?= $ref ?>"><i class="fa-regular fa-eye"></i></span></td>
                <td class="p-1">
                    <a href="<?= PV::BASE_URL ?>Data_Operasi/index/<?= $id_pelanggan ?>" class="cekPLG text-decoration-none text-dark" style="cursor: pointer;">
                        <small>
                            <span class="text-danger"><?= substr($ref, -4) ?></span>
                            <span class="text-nowrap text-primary fw-bold"><span class="text-success"><?= $in_toko ?></span><?= strtoupper($pelanggan) ?></span> #<?= substr($id_pelanggan, -2) ?>
                        </small><br>
                        <small><?= ucwords($cs) ?>, <?= $since_start->days ?> Hari, <?= $since_start->h ?> Jam</small>
                    </a>
                </td>
                <?php
                if ($id_afiliasi[$ref] <> 0 && $id_afiliasi[$ref] == $this->userData['id_toko']) { ?>
                    <td class="text-sm text-end">
                        <span class="text-dark">
                            <?php if ($cs_id_aff[$ref] <> 0) {
                                $cs_aff = $data['karyawan'][$cs_id_aff[$ref]]['nama']; ?>
                                <i class="fa-solid fa-check"></i> <?= ucwords($cs_aff) ?>,
                            <?php } else { ?>
                                <i class="fa-solid fa-question"></i> ,
                            <?php } ?>
                        </span>
                    </td>
                <?php } ?>
                <td style="width: 70px;" class="text-sm text-end pe-2 align-top">
                    <?php if ($ready_cs_id <> 0) { ?>
                        <span class="text-success fw-bold"><i class="fa-solid fa-check-double"></i> <?= ucwords($ready_cs_name) ?></span>
                    <?php } else { ?>
                        <span class="btnReady" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#exampleModal4" data-cs="<?= $id_afiliasi == $this->userData['id_toko'] ? $do['id_user_afiliasi'] : $do['id_penerima'] ?>" data-ref="<?= $ref ?>"> <i class="fa-solid fa-question"></i> Ready
                    <?php } ?>
                </td>
            </tr>
        </table>
    </div>
</div>
