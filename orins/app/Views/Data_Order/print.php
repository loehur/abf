<div style="margin:auto; width: 190mm; font-family: system-ui; position: relative;<?= !empty($data['preview']) ? ' padding-bottom:80px;' : '' ?>">
    <div class="header">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="padding:0; vertical-align:baseline;">
                    <h2 style="margin:0;color:<?= $this->userData['color'] ?>"><b><?= $this->userData['nama_toko'] ?></b></h2>
                </td>
                <?php if (!empty($data['is_reprint'])) { ?>
                <td style="padding:0; text-align:right; vertical-align:baseline; white-space:nowrap;">
                    <small style="color:#b40000; font-weight:700; letter-spacing:0.08em;">COPIED</small>
                </td>
                <?php } ?>
            </tr>
        </table>
        <b><?= $this->userData['sub_nama'] ?></b><br>
        <?= $this->userData['alamat'] ?>
    </div>
    <table style="width: 100%;margin-top:3px; margin-bottom:5px">
        <tr>
            <td style="border-bottom: 2px solid; border-color:red"></td>
            <td style="border-bottom: 2px solid; border-color:orange"></td>
            <td style="border-bottom: 2px solid; border-color:green"></td>
            <td style="border-bottom: 2px solid; border-color:blue"></td>
        </tr>
    </table>

    <?php
    if (!function_exists('print_disc_pct_label')) {
        function print_disc_pct_label($discAmt, $baseAmt)
        {
            $disc = (float)$discAmt;
            $base = (float)$baseAmt;
            if ($disc <= 0) {
                return 'Disc. ' . number_format($disc);
            }
            $pct = ($base > 0) ? (int)round(($disc / $base) * 100) : 0;
            return 'Disc. ' . $pct . '% ' . number_format($disc);
        }
    }

    if (!function_exists('print_xtra_disc_label')) {
        function print_xtra_disc_label($discAmt, $baseAmt)
        {
            $disc = (float)$discAmt;
            $base = (float)$baseAmt;
            $pct = ($base > 0 && $disc > 0) ? (int)round(($disc / $base) * 100) : 0;
            return '* Extra Diskon' . ($pct > 0 ? ' ' . $pct . '%' : '');
        }
    }

    if (!function_exists('print_spk_bertahap_riwayat')) {
        function print_spk_bertahap_riwayat($orderId, $qtyInduk, $spkBertahap)
        {
            $oid = (int) $orderId;
            if ($oid <= 0 || !isset($spkBertahap[$oid]) || count($spkBertahap[$oid]) === 0) {
                return '';
            }
            $list = $spkBertahap[$oid];
            $sum = 0;
            $lines = [];
            foreach ($list as $st) {
                $sum += (int) ($st['qty'] ?? 0);
                $tgl = !empty($st['insertTime']) ? date('d/m/y H:i', strtotime($st['insertTime'])) : '';
                $lines[] = 'T' . (int) $st['tahap'] . ' ' . (int) $st['qty'] . 'pcs' . ($tgl !== '' ? ' (' . $tgl . ')' : '');
            }
            $sisa = max(0, (int) $qtyInduk - $sum);
            $html = '<div style="clear:both; padding-top:3px; font-size:12px; line-height:130%;">';
            $html .= '<small><b>Riwayat SPK Bertahap</b> · induk ' . (int) $qtyInduk . ' · tahap ' . $sum . ' · sisa ' . $sisa . '</small><br>';
            $html .= '<small>' . implode(' &nbsp;·&nbsp; ', $lines) . '</small>';
            $html .= '</div>';
            return $html;
        }
    }

    $jP = "U";
    $countProduksi = count($data['order']) + count($data['paket']);
    $countBarang = count($data['mutasi']);

    if (count($data['order']) > 0) {
        foreach ($data['order'] as $do) {
            $get = $do;
            $id_pelanggan = $do['id_pelanggan'];
            $cs_name = $data['karyawan'][$do['id_penerima']]['nama'];
            $cs = substr($cs_name, 0, 2) . "-" . $do['id_penerima'];
            break;
        }
    } else {
        if (count($data['paket']) > 0) {
            foreach ($data['paket'] as $pref => $do) {
                if (isset($do['order'])) {
                    foreach ($do['order'] as $pdo) {
                        $get = $pdo;
                        $id_pelanggan = $pdo['id_pelanggan'];
                        $cs_name = $data['karyawan'][$pdo['id_penerima']]['nama'];
                        $cs = substr($cs_name, 0, 2) . "-" . $pdo['id_penerima'];
                        break;
                    }
                    break;
                }
                if (isset($do['barang'])) {
                    foreach ($do['barang'] as $pdo) {
                        $get = $pdo;
                        $id_pelanggan = $pdo['id_target'];
                        $cs_name = $data['karyawan'][$pdo['cs_id']]['nama'];
                        $cs = substr($cs_name, 0, 2) . "-" . $pdo['cs_id'];
                        break;
                    }
                    break;
                }
            }
        } else {
            foreach ($data['mutasi'] as $do) {
                $get = $do;
                $id_pelanggan = $do['id_target'];
                $cs_name = $data['karyawan'][$do['cs_id']]['nama'];
                $cs = substr($cs_name, 0, 2) . "-" . $do['cs_id'];
                break;
            }
        }
    }

    $do = $get;

    $pelanggan = $data['pelanggan'][$id_pelanggan]['nama'];
    $jenis_pelanggan = $data['pelanggan'][$id_pelanggan]['id_pelanggan_jenis'];
    $id_toko_pelanggan = $data['pelanggan'][$id_pelanggan]['id_toko'];
    $no_pelanggan = $data['pelanggan'][$id_pelanggan]['no_hp'];
    $in_toko = "";
    if ($id_toko_pelanggan <> $this->userData['id_toko']) {
        $in_toko = $this->dToko[$id_toko_pelanggan]['inisial'] . " ";
    }

    switch ($jenis_pelanggan) {
        case 1:
            $jP = "U";
            break;
        case 2:
            $jP = "R";
            break;
        case 3:
            $jP = "O";
            break;
    } ?>

    <table style="width: 100%;">
        <tr>
            <td>
                <small>Pelanggan #<?= $jP ?></small>
                <br><b><span style="color:green;"><?= $in_toko ?></span><?= strtoupper($pelanggan) ?></b> | <span style="color:blue;"><?= $data['mark'] ?></span> #<?= substr($id_pelanggan, -2) ?>
                <br><small><?= $no_pelanggan ?></small>
            </td>
            <td><small>CS</small><br><b><?= strtoupper($cs) ?></b></td>
            <td style="text-align: right;"><small>Tanggal</small><br><b><?= date('d/m/y H:i', strtotime($do['insertTime'])) ?></b></td>
            <td style="text-align: right;">
                <small>No. </small>
                <b><span style="color: green;"><?= substr($do['ref'], -4) ?></span></b>
                <br><small>Ref. <?= $do['ref'] ?></small>
            </td>
        </tr>
    </table>
    <br>

    <table style="width:100%; border-collapse:collapse">
        <tr style="border-bottom: 1px solid silver;">
            <th style="text-align: right;">No.</th>
            <th style="text-align:left">Keterangan</th>
            <th style="text-align: right;">Qty</th>
            <th style="text-align: right;">Harga</th>
            <th style="text-align: right;">Total</th>
        </tr>
        <?php
        $no = 0;

        $total = 0;
        $dibayar = 0;

        $total_disc = 0;
        $xtraDiskon = 0;
        $xtraDiskonRows = [];
        $showMutasi = "";
        $total_charge = 0;

        foreach ($data['kas'] as $dk) {
            if ($dk['ref_transaksi'] == $do['ref'] && ($dk['status_mutasi'] == 1 || $dk['status_mutasi'] == 0)) {
                $dibayar += $dk['jumlah'];
                switch ($dk['metode_mutasi']) {
                    case 1;
                        $note = 'Cash';
                        break;
                    case 2:
                    case 3:
                        $note = $dk['note'];
                        break;
                    case 4:
                        $note = 'Saldo';
                        break;
                }

                if (isset($data['payment_account'][$dk['pa']]['payment_account'])) {
                    $payment_account = strtoupper($data['payment_account'][$dk['pa']]['payment_account']) . " ";
                } else {
                    if ($dk['metode_mutasi'] == 1) {
                        $payment_account = "Tunai";
                    } else {
                        $payment_account = $note;
                    }
                }

                $show_charge = "";
                if ($dk['charge'] > 0) {
                    $show_charge = "<small>(+" . $dk['charge'] * ($dk['jumlah'] / 100) . ")</small>";
                    $total_charge += ($dk['charge'] * ($dk['jumlah'] / 100));
                }

                if ($dk['status_mutasi'] == 0) {
                    $showMutasi .= "<tr><td><small>* " . $payment_account . "</small></td><td><small>" . $dk['note'] . "</small></td><td align='right'><small>Rp" . number_format($dk['jumlah']) . $show_charge . "</small></td><td><small><b>*Checking</b></small></td></tr>";
                } else {
                    if ($dk['metode_mutasi'] <> 1) {
                        $showMutasi .= "<tr><td><small>* " . $payment_account . "</small></td><td><small>" . $dk['note'] . "</small></td><td align='right'><small>Rp" . number_format($dk['jumlah']) . $show_charge . "</small></td></tr>";
                    } else {
                        if ($dk['jumlah'] <> $dk['bayar']) {
                            $pembayaran_cash = "(" . number_format($dk['bayar']) . "-" . number_format($dk['kembali']) . ")";
                        } else {
                            $pembayaran_cash = "";
                        }
                        $showMutasi .= "<tr><td><small>* " . $payment_account . "</small></td><td><small>" . date('d/m/y H:i', strtotime($dk['insertTime'])) . "</small></td><td align='right'><small>Rp" . number_format($dk['jumlah']) . " " . $pembayaran_cash . "</small></td></tr>";
                    }
                }
            }
        }

        foreach ($data['diskon'] as $ds) {
            if ($ds['ref_transaksi'] == $data['parse'] && $ds['cancel'] == 0) {
                $xtraDiskon += $ds['jumlah'];
                $xtraDiskonRows[] = $ds;
            }
        }

        if (count($data['paket']) > 0) {
            foreach ($data['paket'] as $pref => $do) {
                $paketVisible = false;
                foreach (($do['order'] ?? []) as $paketOrder) {
                    if ((int)$paketOrder['id_toko'] === (int)$this->userData['id_toko']
                        || (int)$paketOrder['id_afiliasi'] === (int)$this->userData['id_toko']) {
                        $paketVisible = true;
                        break;
                    }
                }
                if (!$paketVisible) {
                    foreach (($do['barang'] ?? []) as $paketBarang) {
                        if ((int)$paketBarang['id_sumber'] === (int)$this->userData['id_toko']) {
                            $paketVisible = true;
                            break;
                        }
                    }
                }
                if (!$paketVisible) {
                    continue;
                }

                $akum_diskon = 0;
                $no += 1;
                
                // Find harga_paket and paket_qty from price_locker = 1 item
                $paket_harga = 0;
                $paket_qty_val = 0;
                
                // Check order items for price_locker = 1
                if (isset($do['order'])) {
                    foreach ($do['order'] as $pdo) {
                        if (isset($pdo['price_locker']) && $pdo['price_locker'] == 1) {
                            $paket_harga = isset($pdo['harga_paket']) ? $pdo['harga_paket'] : 0;
                            $paket_qty_val = isset($pdo['paket_qty']) ? $pdo['paket_qty'] : 0;
                            break;
                        }
                    }
                }
                
                // If not found in order, check barang items
                if ($paket_harga == 0 && isset($do['barang'])) {
                    foreach ($do['barang'] as $pdo) {
                        if (isset($pdo['price_locker']) && $pdo['price_locker'] == 1) {
                            $paket_harga = isset($pdo['harga_paket']) ? $pdo['harga_paket'] : 0;
                            $paket_qty_val = isset($pdo['paket_qty']) ? $pdo['paket_qty'] : 0;
                            break;
                        }
                    }
                }
                
                $jumlah = $paket_qty_val > 0 ? $paket_qty_val : ($do['qty'] ?? 0);
                $total += ($paket_harga > 0 && $paket_qty_val > 0) ? ($paket_harga * $paket_qty_val) : $do['harga']; ?>

                <tr style="border-bottom: 1px solid silver;">
                    <td style="text-align: right; vertical-align:text-top; padding-right:5px" valign="top">
                        <?= $no ?>.
                    </td>
                    <td style="padding-right: 5px;" valign='top'>
                        Paket <?= $data['list_paket'][$do['ref']]['nama'] ?><br>
                        <table style="font-size: 13;">
                            <?php
                            if (isset($do['order'])) {
                                foreach ($do['order'] as $pdo) { ?>
                                    <?php if ($pdo['id_toko'] == $this->userData['id_toko'] || $pdo['id_afiliasi'] == $this->userData['id_toko']) { ?>
                                        <tr>
                                            <td style="padding-left:10px;border-top: 1px solid silver;">
                                                <?php
                                                echo $pdo['jumlah'] . "x - " . $pdo['produk'] . "<br>";
                                                $detail_arr = unserialize($pdo['produk_detail']);
                                                foreach ($detail_arr as $da) { ?>
                                                    <div style="float: left;padding-right: 4px;line-height: 100%;">
                                                        <small><?= ucwords($da['group_name']) ?><br><span style="white-space: nowrap;"><?= strtoupper($da['detail_name']) ?></span></small>
                                                    </div>
                                                <?php } ?>
                                                <?php if ($pdo['note'] <> "") { ?>
                                                    <div style="float: left;padding-right: 4px;line-height: 100%;" class="hilang">
                                                        <small>Note<br><span style="color: red;white-space: nowrap;"><?= $pdo['note'] ?></span></small>
                                                    </div>
                                                <?php } ?>
                                                <?= print_spk_bertahap_riwayat($pdo['id_order_data'] ?? 0, $pdo['jumlah'] ?? 0, $data['spk_bertahap'] ?? []) ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                            <?php } ?>

                            <?php
                            if (isset($do['barang'])) {
                                foreach ($do['barang'] as $pdo) {
                                    if ((int)$pdo['id_sumber'] !== (int)$this->userData['id_toko']) {
                                        continue;
                                    }
                                    $dp = $data['barang'][$pdo['id_barang']] ?>
                                    <tr>
                                        <td style="padding-left:10px;border-top: 1px solid silver;">
                                            <?= $pdo['qty'] . "x - " . trim($dp['brand'] . " " . $dp['model']) . "<br>" ?>
                                        </td>
                                    </tr>
                            <?php }
                            } ?>
                        </table>
                    </td>
                    <td style="text-align: right;vertical-align:text-top; padding-left:7px">
                        <?= $jumlah ?>
                    </td>
                    <td style="text-align: right;vertical-align:text-top; padding-left:7px;">
                        <?php
                        $paket_harga_display = $paket_harga > 0
                            ? $paket_harga
                            : ($jumlah > 0 ? ($do['harga'] / $jumlah) : 0);
                        if ($akum_diskon > 0) {
                            $baseUnit = $paket_harga_display;
                            echo "<del>" . number_format($paket_harga_display) . "</del><br><small>" . print_disc_pct_label($akum_diskon, $baseUnit) . "</small><br>" . number_format($paket_harga_display - $akum_diskon);
                        } else {
                            echo number_format($paket_harga_display);
                        } ?>
                    </td>
                    <td style="text-align: right;vertical-align:text-top; padding-left:7px">
                        <?php
                        $paket_total_display = ($paket_harga > 0 && $paket_qty_val > 0) ? ($paket_harga * $paket_qty_val) : $do['harga'];
                        if ($akum_diskon > 0) {
                            $baseTotal = $paket_total_display;
                            echo "<del>" . number_format($paket_total_display) . "</del><br><small>" . print_disc_pct_label($akum_diskon * $jumlah, $baseTotal) . "</small><br>" . number_format($paket_total_display - ($akum_diskon * $jumlah));
                        } else {
                            echo number_format($paket_total_display);
                        } ?>
                    </td>
                </tr>

                <?php }
        }

        if (count($data['order']) > 0) {
            foreach ($data['order'] as $do) {
                if ($do['id_toko'] == $this->userData['id_toko'] || $do['id_afiliasi'] == $this->userData['id_toko']) {
                    if ($do['paket_ref'] <> "" || $do['cancel'] <> 0) {
                        // For items with paket_ref: add to total only if price_locker = 1
                        if ($do['paket_ref'] <> "" && isset($do['price_locker']) && $do['price_locker'] == 1) {
                            $total += ($do['harga_paket'] * $do['paket_qty']);
                        }
                        continue;
                    }
                    $no += 1;
                    $akum_diskon = 0;
                    $total += (($do['harga'] * $do['jumlah']));
                    $id_produk = $do['id_produk'];
                    $detail_arr = unserialize($do['produk_detail']);
                    $listDetail = unserialize($do['detail_harga']);
                    $produk = ucwords($do['produk']);

                    foreach ($listDetail as $kl => $ld_o) {
                        $disk = $ld_o['d'];
                        $akum_diskon += $disk;
                        $total_disc += $disk * $do['jumlah'];
                    } ?>

                    <tr style="border-bottom: 1px solid silver;">
                        <td style="text-align: right; vertical-align:text-top; padding-right:5px" valign="top">
                            <?= $no ?>.
                        </td>
                        <td style="padding-right: 5px;" valign='top'>
                            <?= $produk ?><br>
                            <?php foreach ($detail_arr as $da) { ?>
                                <div style="float: left;padding-right: 4px;line-height: 100%;">
                                    <small><?= ucwords($da['group_name']) ?></small><br><span style="white-space: nowrap;"><?= strtoupper($da['detail_name']) ?></span>
                                </div>
                            <?php } ?>
                            <?php if ($do['note'] <> "") { ?>
                                <div style="float: left;padding-right: 4px;line-height: 100%;" class="hilang">
                                    <small>Note</small><br>
                                    <span style="color: red;white-space: nowrap;"><?= $do['note'] ?></span>
                                </div>
                            <?php } ?>
                            <?= print_spk_bertahap_riwayat($do['id_order_data'] ?? 0, $do['jumlah'] ?? 0, $data['spk_bertahap'] ?? []) ?>
                        </td>
                        <td style="text-align: right;vertical-align:text-top; padding-left:7px">
                            <?= $do['jumlah'] ?>
                        </td>
                        <td style="text-align: right;vertical-align:text-top; padding-left:7px;">
                            <?php
                            if ($akum_diskon > 0) {
                                $baseUnit = ($do['harga'] + $do['harga_paket']);
                                echo "<del>" . number_format($baseUnit) . "</del><br><small>" . print_disc_pct_label($akum_diskon, $baseUnit) . "</small><br>" . number_format($baseUnit - $akum_diskon);
                            } else {
                                echo number_format(($do['harga'] + $do['harga_paket']));
                            } ?>
                        </td>
                        <td style="text-align: right;vertical-align:text-top; padding-left:7px">
                            <?php
                            if ($akum_diskon > 0) {
                                $baseTotal = ($do['harga'] + $do['harga_paket']) * $do['jumlah'];
                                echo "<del>" . number_format($baseTotal) . "</del><br><small>" . print_disc_pct_label($akum_diskon * $do['jumlah'], $baseTotal) . "</small><br>" . number_format($baseTotal - ($akum_diskon * $do['jumlah']));
                            } else {
                                echo number_format(($do['harga'] + $do['harga_paket']) * $do['jumlah']);
                            } ?>
                        </td>
                    </tr>
                <?php }
            }
        }
        if (count($data['mutasi']) > 0) {
            foreach ($data['mutasi'] as $do) {
                if ((int)$do['id_sumber'] !== (int)$this->userData['id_toko']) {
                    continue;
                }
                if ($do['stat'] == 2) {
                    continue;
                }
                
                // Skip items with paket_ref (except for display), but add to total only if price_locker = 1
                if (isset($do['paket_ref']) && $do['paket_ref'] <> "") {
                    // Item has paket_ref: only add to total if price_locker = 1
                    if (isset($do['price_locker']) && $do['price_locker'] == 1) {
                        $total += ($do['harga_paket'] * $do['paket_qty']);
                    }
                    // Continue to skip displaying individual paket items
                    continue;
                }

                $akum_diskon = $do['diskon'];
                $no += 1;
                $jumlah = $do['qty'];
                $dp = $data['barang'][$do['id_barang']];
                $total += (($jumlah * $do['harga_jual'])); ?>
                <tr style="border-bottom: 1px solid silver;">
                    <td style="text-align: right; vertical-align:text-top; padding-right:5px" valign="top">
                        <?= $no ?>.
                    </td>
                    <td style="padding-right: 5px;" valign='top'>
                        <?= trim($dp['brand'] . " " . $dp['model']) ?><?= trim($dp['product_name']) ?><br>
                        <span style="font-size: 13;"><?= $do['sn'] <> "" ? "SN: " . $do['sn'] : "" ?></span>
                    </td>
                    <td style="text-align: right;vertical-align:text-top; padding-left:7px">
                        <?= $do['qty'] ?>
                    </td>
                    <td style="text-align: right;vertical-align:text-top; padding-left:7px;">
                        <?php
                        if ($akum_diskon > 0) {
                            $baseUnit = ($do['harga_jual'] + $do['harga_paket']);
                            echo "<del>" . number_format($baseUnit) . "</del><br><small>" . print_disc_pct_label($akum_diskon, $baseUnit) . "</small><br>" . number_format($baseUnit - $akum_diskon);
                        } else {
                            echo number_format(($do['harga_jual'] + $do['harga_paket']));
                        } ?>
                    </td>
                    <td style="text-align: right;vertical-align:text-top; padding-left:7px">
                        <?php
                        if ($akum_diskon > 0) {
                            $total_disc += $akum_diskon * $do['qty'];
                            $baseTotal = ($do['harga_jual'] * $do['qty']) + $do['harga_paket'];
                            echo "<del>" . number_format($baseTotal) . "</del><br><small>" . print_disc_pct_label($akum_diskon * $do['qty'], $baseTotal) . "</small><br>" . number_format($baseTotal - ($akum_diskon * $do['qty']));
                        } else {
                            echo number_format(($do['harga_jual'] * $do['qty']) + $do['harga_paket']);
                        } ?>
                    </td>
                </tr>
        <?php }
        }

        $orderSubtotal = $total - $total_disc;
        foreach ($xtraDiskonRows as $ds) {
            $showMutasi .= "<tr><td><small>" . print_xtra_disc_label($ds['jumlah'], $orderSubtotal) . " </small></td><td><small>" . date('d/m/y H:i', strtotime($ds['insertTime'])) . "</small></td><td align='right'><small>Rp" . number_format($ds['jumlah']) . "</small></tr>";
        }

        $sisa = $total - $dibayar - $xtraDiskon;
        if (isset($data['charge']['jumlah'])) {
            $sisa += $data['charge']['jumlah'];
        }

        $showR = "";
        if ($this->userData['id_toko'] == 1) {
            if ($countProduksi == 0) {
                $showR = "display:none";
            }
        }
        ?>
    </table>
    <table style="width: 100%;border-collapse:collapse">
        <tr>
            <td colspan="3" style="height: 20px;"></td>
        </tr>
        <tr>
            <td valign=top style="vertical-align:top">
                <?php if ((($dibayar + $xtraDiskon) > 0)) { ?>
                    <small style="<?= $showR ?>">Riwayat Pembayaran:</small>
                    <table style="<?= $showR ?>"><?= $showMutasi ?></table><br style="<?= $showR ?>">
                <?php } ?>
                <small><i>Barang yang sudah dibeli tidak dapat ditukar atau dikembalikan</i></small>
            </td>
            <td align="right" style="padding-right: 0; vertical-align:top">
                <table style="padding-right: 0;border-collapse:collapse">
                    <tr>
                        <td style="text-align:right">Total : </td>
                        <td style="text-align:right">
                            <?php if ($countBarang > 0) { ?>
                                Rp<?= number_format($total - $total_disc) ?>
                            <?php } else { ?>
                                Rp<?= number_format($total) ?>
                            <?php } ?>
                        </td>
                    </tr>
                    <?php if ($total_disc > 0) {
                        $diskPct = ($total > 0) ? (int)round(($total_disc / $total) * 100) : 0;
                    ?>
                        <tr style="<?= $showR ?>">
                            <td style="text-align:right">Diskon<?= $diskPct > 0 ? ' ' . $diskPct . '%' : '' ?> : </td>
                            <td style="text-align:right">-Rp<?= number_format($total_disc) ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($total_charge > 0) { ?>
                        <tr style="<?= $showR ?>">
                            <td style="text-align:right">Trx. Charge : </td>
                            <td style="text-align:right">Rp<?= number_format($total_charge) ?></td>
                        </tr>
                    <?php } ?>
                    <?php if (isset($data['charge']['jumlah'])) { ?>
                        <tr style="<?= $showR ?>">
                            <td style="text-align:right">Admin Fee : </td>
                            <td style="text-align:right">Rp<?= number_format($data['charge']['jumlah']) ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($xtraDiskon > 0) {
                        $xtraPct = ($orderSubtotal > 0) ? (int)round(($xtraDiskon / $orderSubtotal) * 100) : 0;
                    ?>
                        <tr style="<?= $showR ?>">
                            <td style="text-align:right">Extra Diskon<?= $xtraPct > 0 ? ' ' . $xtraPct . '%' : '' ?> : </td>
                            <td style="text-align:right">-Rp<?= number_format($xtraDiskon) ?></td>
                        </tr>
                    <?php } ?>
                    <tr style="<?= $showR ?>">
                        <td style="text-align:right">Dibayar : </td>
                        <td style="text-align:right">-Rp<?= number_format($dibayar + $total_charge) ?></td>
                    </tr>
                    <tr style="<?= $showR ?>">
                        <td style="text-align:right"><b>Sisa : </b></td>
                        <td style="text-align:right"><b>Rp<?= number_format($sisa - $total_disc) ?></b></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>

<?php if (!empty($data['preview'])) { ?>
<div id="previewToolbar" style="position:fixed; bottom:0; left:0; right:0; z-index:9999; background:#f8f9fa; border-top:1px solid #dee2e6; padding:12px 16px; font-family:system-ui; text-align:center;">
    <?php if ((int)($data['printed'] ?? 0) >= 1) { ?>
        <div style="background:#fff3cd; border:1px solid #ffecb5; color:#664d03; padding:8px 12px; border-radius:4px; font-size:13px; margin:0 auto 10px; max-width:720px; text-align:center;">
            Cetak Nota sudah lebih dari 1x, pastikan tidak berdampak pada double order produksi.
        </div>
    <?php } ?>
    <button type="button" id="btnConfirmPrintOrder" style="background:#0d6efd; color:#fff; border:0; border-radius:4px; padding:8px 16px; font-size:14px; cursor:pointer;">Cetak</button>
</div>
<style>
    @media print {
        #previewToolbar {
            display: none !important;
        }
    }
</style>
<?php } ?>

<script src="<?= PV::ASSETS_URL ?>js/jquery-3.7.0.min.js"></script>
<script>
    $(document).ready(function() {
        var isPreview = <?= !empty($data['preview']) ? 'true' : 'false' ?>;

        if (!isPreview) {
            window.print();
            setTimeout(function() {
                self.close();
            }, 300000);
        }

        if (isPreview) {
            setTimeout(function() {
                window.close();
            }, 300000);

            $('#btnConfirmPrintOrder').on('click', function() {
                var $btn = $(this);
                $btn.prop('disabled', true);
                $.ajax({
                    url: '<?= PV::BASE_URL ?>Data_Operasi/mark_print',
                    type: 'POST',
                    data: {
                        ref: '<?= $data['parse'] ?>',
                        reprint_reason: ''
                    },
                    success: function(res) {
                        $btn.prop('disabled', false);
                        if (res == 0) {
                            window.print();
                        } else {
                            alert(res);
                        }
                    },
                    error: function() {
                        $btn.prop('disabled', false);
                        alert('Gagal mencatat cetak');
                    }
                });
            });
        }

        $(".hilang").dblclick(function() {
            $(this).css("display", "none");
        });
    });
</script>
