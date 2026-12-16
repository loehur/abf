<?php

class Operasi extends Controller
{
    public function __construct()
    {
        $this->session_cek();
        $this->dataBootstrap();
    }

    function ambil($id, $id_karyawan, $id_driver = 0)
    {
        $this->db(0)->update("karyawan", "freq_cs = freq_cs+1", "id_karyawan = " . $id_karyawan);
        if ($id_driver <> 0) {
            $update = $this->db(0)->update("karyawan", "freq_driver = freq_driver+1", "id_karyawan = " . $id_driver);
        }
        $dateNow = date("Y-m-d H:i:s");

        $set = "id_ambil = " . $id_karyawan . ", tgl_ambil = '" . $dateNow . "'";
        $cek_toko = $this->db(0)->get_where_row('order_data', "id_order_data = '" . $id . "'");

        if ($cek_toko['id_toko'] == $this->userData['id_toko']) {
            $where = "id_order_data = " . $id . " AND id_ambil = 0";
            $set = "id_ambil = " . $id_karyawan . ", id_ambil_driver = " . $id_driver . ", tgl_ambil = '" . $dateNow . "'";
        } else {
            $where = "id_order_data = " . $id . " AND id_ambil_aff = 0 AND id_afiliasi = " . $this->userData['id_toko'];
            $set = "id_ambil_aff = " . $id_karyawan . ", id_ambil_driver = " . $id_driver . ", tgl_ambil_aff = '" . $dateNow . "'";
        }

        if ($cek_toko['stok'] == 1) {
            $up_stok = $this->terima_stok_satuan($id, $cek_toko['ref']);
            if ($up_stok['errno'] <> 0) {
                return $up_stok;
            }
        }

        $update = $this->db(0)->update("order_data", $set, $where);
        return $update;
    }

    function ambil_semua($ref, $id_karyawan, $id_driver = 0, $id_toko = 0, $mode = 0)
    {
        $dateNow = date("Y-m-d H:i:s");
        if ($id_driver <> 0) {
            $update = $this->db(0)->update("karyawan", "freq_driver = freq_driver+1", "id_karyawan = " . $id_driver);
        }

        if ($mode == 0) {
            if ($id_toko == 0) {
                $id_toko = $this->userData['id_toko'];
            }

            $update = $this->db(0)->update("karyawan", "freq_cs = freq_cs+1", "id_karyawan = " . $id_karyawan);
            $cek_toko_asal = $this->db(0)->get_where('order_data', "ref = '" . $ref . "' AND (id_toko = " . $id_toko . " OR id_afiliasi = " . $id_toko . ")", 'id_toko');
            if (count($cek_toko_asal) > 0) {
                if (isset($cek_toko_asal[$id_toko])) {
                    $where = "ref = '" . $ref . "' AND id_ambil = 0";
                    $set = "id_ambil = " . $id_karyawan . ", id_ambil_driver = " . $id_driver . ", tgl_ambil = '" . $dateNow . "'";
                    $update = $this->db(0)->update("order_data", $set, $where);
                    if ($update['errno'] == 0) {
                        $up_stok = $this->terima_stok_semua($ref);
                        if ($up_stok['errno'] <> 0) {
                            return $up_stok;
                        }

                        $cek = $this->db(0)->get_where_row('ref', "ref = '" . $ref . "'");
                        if ($cek['ready_cs'] == 0) {
                            return $this->ready($ref, $id_karyawan, 0, 0);
                        } else {
                            return $update;
                        }
                    } else {
                        return $update;
                    }
                } else {
                    $cek_toko = $this->db(0)->get_where('order_data', "ref = '" . $ref . "' AND (id_toko = " . $id_toko . " OR id_afiliasi = " . $id_toko . ")", 'id_afiliasi');
                    if (isset($cek_toko[$id_toko])) {
                        $where = "ref = '" . $ref . "' AND id_ambil_aff = 0 AND id_afiliasi = " . $id_toko;
                        $set = "id_ambil_aff = " . $id_karyawan . ", id_ambil_driver = " . $id_driver . ", tgl_ambil_aff = '" . $dateNow . "'";
                        $update = $this->db(0)->update("order_data", $set, $where);
                        if ($update['errno'] == 0) {
                            $cek = $this->db(0)->get_where_row('order_data', "ref = '" . $ref . "' AND id_afiliasi = " . $id_toko);
                            if ($cek['ready_aff_cs'] == 0) {
                                return $this->ready($ref, $id_karyawan, 0, 0);
                            } else {
                                return $update;
                            }
                        } else {
                            return $update;
                        }
                    }
                }
            } else {
                return $update;
            }
        }
    }

    function ready($ref, $id_karyawan, $expedisi = 0, $notif = 1)
    {
        $dateNow = date("Y-m-d H:i:s");
        $this->model('Log')->write('ready ref=' . $ref . ' toko=' . ($this->userData['id_toko'] ?? '?') . ' notif=' . (string)$notif . ' PRO=' . PV::PRO, 'wa');
        $this->db(0)->update("karyawan", "freq_cs = freq_cs+1", "id_karyawan = " . $id_karyawan);
        $where = "ref = '" . $ref . "' AND (id_toko = " . $this->userData['id_toko'] . " OR id_afiliasi = " . $this->userData['id_toko'] . ")";
        $cek_toko_asal = $this->db(0)->get_where('order_data', $where, 'id_toko');
        if (isset($cek_toko_asal[$this->userData['id_toko']])) {
            $set = "ready_cs = " . $id_karyawan . ", ready_date = '" . $dateNow . "', expedisi = " . $expedisi;
            $where = "ref = '" . $ref . "' AND ready_cs = 0";
            $update = $this->db(0)->update("ref", $set, $where);
            if ($update['errno'] <> 0) {
                return $update;
            } else {
                if ($update['errno'] == 0) {
                    if (PV::PRO == 1 && $notif == 1) {
                        $get = $cek_toko_asal[$this->userData['id_toko']];
                        $id_pel = $get['id_pelanggan'] ?? 0;
                        $id_toko = $get['id_toko'] ?? 0;
                        $nama_sumber = isset($this->dToko[$id_toko])
                            ? strtoupper($this->dToko[$id_toko]['nama_toko'])
                            : ('TOKO#' . $id_toko);
                        $pel = $this->dPelangganAll[$id_pel] ?? null;
                        if ($pel === null) {
                            $pel = $this->db(0)->get_where_row('pelanggan', "id_pelanggan = " . (int)$id_pel);
                        }
                        $pelanggan = strtoupper($pel['nama'] ?? ('PELANGGAN#' . $id_pel));
                        $no_ref = substr($ref, 0, strlen($ref) - 4) . "-" . substr($ref, -4);
                        $link = method_exists('PV', 'publicUrl')
                            ? PV::publicUrl('I/i/' . $id_pel)
                            : ('https://' . PV::DOMAIN . rtrim(PV::BASE_URL, '/') . '/I/i/' . $id_pel);
                        $text = "*" . $nama_sumber . "* \nAn. " . $pelanggan . " \nNo. " . $no_ref . ", " . " Sudah Selesai. \n" . $link;

                        $hp = $pel['no_hp'] ?? '';
                        $no_wa = $this->valid_number($hp);
                        if ($no_wa <> false) {
                            $target = $no_wa;
                            $jenis_pel = (int) ($get['id_pelanggan_jenis'] ?? 0);
                            $this->model('Log')->write('ready[own] ref=' . $ref . ' target=' . $target . ' jenis_pel=' . $jenis_pel, 'wa');
                            $kirim = $this->data("WA")->send_wa('', $target, $text, 1, (int) $id_toko, $jenis_pel);
                            if ($kirim['status'] <> true) {
                                $this->model('Log')->write('ready[own] ref=' . $ref . ' WA gagal: ' . json_encode($kirim), 'wa');
                            }
                        } else {
                            $this->model('Log')->write('ready[own] ref=' . $ref . ' SKIP: no_hp tidak valid (' . $hp . ')', 'wa');
                        }
                    }
                }
            }
        } else {
            $cek_toko = $this->db(0)->get_where('order_data', $where, 'id_afiliasi');
            if (isset($cek_toko[$this->userData['id_toko']])) {
                $set = "ready_aff_cs = " . $id_karyawan . ", ready_aff_date = '" . $dateNow . "'";
                $where = "ref = '" . $ref . "' AND ready_aff_cs = 0 AND id_afiliasi = " . $this->userData['id_toko'];
                $update = $this->db(0)->update("order_data", $set, $where);
                if ($update['errno'] <> 0) {
                    return $update;
                } else {
                    $set = "status_order = 0, id_user_afiliasi = " . $id_karyawan;
                    $where = "ref = '" . $ref . "' AND id_user_afiliasi = 0 AND id_afiliasi = " . $this->userData['id_toko'];
                    $update = $this->db(0)->update("order_data", $set, $where);
                    if ($update['errno'] == 0) {
                        if (PV::PRO == 1 && $notif == 1) {
                            $get = $cek_toko[$this->userData['id_toko']];
                            $id_pel = $get['id_pelanggan'] ?? 0;
                            $pel = $this->dPelangganAll[$id_pel] ?? null;
                            if ($pel === null) {
                                $pel = $this->db(0)->get_where_row('pelanggan', "id_pelanggan = " . (int)$id_pel);
                            }
                            $pelanggan = strtoupper($pel['nama'] ?? ('PELANGGAN#' . $id_pel));
                            $cs_name = isset($this->dKaryawanAll[$id_karyawan])
                                ? $this->dKaryawanAll[$id_karyawan]['nama']
                                : '';
                            $cs = strtoupper(substr($cs_name, 0, 2) . "-" . $id_karyawan);
                            $sort_ref = substr($get['ref'], -4);
                            $text = "*" . $pelanggan . "* _#" . $sort_ref . "_ \nSudah Selesai. _" . $cs . "_";

                            $id_toko_asal = $get['id_toko'] ?? 0;
                            $target = isset($this->dToko[$id_toko_asal]) ? $this->dToko[$id_toko_asal]['hp'] : '';
                            if ($target !== '' && $target !== null) {
                                $this->model('Log')->write('ready[affiliate] ref=' . $ref . ' target=' . $target . ' id_toko_asal=' . $id_toko_asal, 'wa');
                                $kirim = $this->data("WA")->send_wa_afiliasi($target, $text, (int) $id_toko_asal);
                                if ($kirim['status'] <> true) {
                                    $this->model('Log')->write('ready[affiliate] ref=' . $ref . ' WA gagal: ' . json_encode($kirim), 'wa');
                                }
                            } else {
                                $this->model('Log')->write('ready[affiliate] ref=' . $ref . ' SKIP: target kosong (id_toko_asal=' . $id_toko_asal . ')', 'wa');
                            }
                        }
                    }
                }
            }
        }
        return $update;
    }

    function terima_stok_satuan($pid, $ref) //terima stok produksi
    {
        $update = $this->db(0)->update("master_mutasi", "stat = 1", "id_target = '" . $this->userData['id_toko'] . "' AND pid = " . $pid);
        if ($update['errno'] == 0) {
            $count_mutasi = $this->db(0)->count_where("master_mutasi", "ref = '" . $ref . "' AND stat = 0");
            if ($count_mutasi == 0) {
                $update = $this->db(0)->update("master_input", "cek = 1", "id = '" . $ref . "'");
                if ($update['errno'] <> 0) {
                    return $update;
                }
            }
        }
        return $update;
    }

    function terima_stok_semua($ref)
    {
        $update = $this->db(0)->update("master_mutasi", "stat = 1", "id_target = '" . $this->userData['id_toko'] . "' AND ref = '" . $ref . "'");
        if ($update['errno'] <> 0) {
            return $update;
        }
        $update = $this->db(0)->update("master_input", "cek = 1", "id_target = '" . $this->userData['id_toko'] . "' AND id = '" . $ref . "'");
        return $update;
    }

    function batal_ambil($ref, $reason = "")
    {
        $dateNow = date("Y-m-d H:i:s");

        // Reset id_ambil and related fields for orders from this toko
        $set = "id_ambil = 0, id_ambil_driver = 0, tgl_ambil = NULL";
        $where = "ref = '" . $ref . "' AND id_toko = " . $this->userData['id_toko'] . " AND id_ambil <> 0";
        $update = $this->db(0)->update("order_data", $set, $where);
        if ($update['errno'] <> 0) {
            return $update;
        }

        // Reset id_ambil_aff for afiliasi orders
        $set_aff = "id_ambil_aff = 0, id_ambil_driver = 0, tgl_ambil_aff = NULL";
        $where_aff = "ref = '" . $ref . "' AND id_afiliasi = " . $this->userData['id_toko'] . " AND id_ambil_aff <> 0";
        $update = $this->db(0)->update("order_data", $set_aff, $where_aff);
        if ($update['errno'] <> 0) {
            return $update;
        }

        // Reset ready_cs in ref table
        $set_ref = "ready_cs = 0, ready_date = NULL";
        $where_ref = "ref = '" . $ref . "'";
        $update = $this->db(0)->update("ref", $set_ref, $where_ref);

        return $update;
    }

    function un_tuntas($ref)
    {
        $this->db(0)->query("START TRANSACTION");

        $where = "ref = '" . $ref . "' AND tuntas = 1";
        $set = "tuntas = 0, tuntas_date = ''";

        $up1 = $this->db(0)->update("ref", $set, $where);
        if ($up1['errno'] <> 0) {
            $this->db(0)->query("ROLLBACK");
            return array('status' => 'failed', 'error' => "Error Step 1: " . $up1['error']);
        }

        $up2 = $this->db(0)->update("order_data", $set, $where);
        if ($up2['errno'] <> 0) {
            $this->db(0)->query("ROLLBACK");
            return array('status' => 'failed', 'error' => "Error Step 2: " . $up2['error']);
        }

        $up3 = $this->db(0)->update("master_mutasi", $set, $where);
        if ($up3['errno'] <> 0) {
            $this->db(0)->query("ROLLBACK");
            return array('status' => 'failed', 'error' => "Error Step 3: " . $up3['error']);
        }

        $this->db(0)->query("COMMIT");
        return array('status' => 'success');
    }
}
