<form action="<?= PV::BASE_URL; ?>Data_Order/ambil_semua" method="POST">
    <div class="modal" id="exampleModal3">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pengambilan Semua</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label">Karyawan</label>
                                <input type="hidden" name="ambil_ref">
                                <select class="form-select tize" name="id_karyawan" required>
                                    <option></option>
                                    <?php foreach ($this->dKaryawan_cs as $k) { ?>
                                        <option value="<?= $k['id_karyawan'] ?>"><?= ucwords($k['nama']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class=" form-label">Driver</label>
                                <select class="form-select tize" name="id_driver" required>
                                    <option value="0" selected>-</option>
                                    <?php foreach ($this->dKaryawan_driver as $k) { ?>
                                        <option value="<?= $k['id_karyawan'] ?>"><?= ucwords($k['nama']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-primary bg-gradient w-100">Ambil Semua</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Order/ambil" method="POST">
    <div class="modal" id="exampleModal4">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pengambilan</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col">
                                <label class=" form-label">Karyawan</label>
                                <input type="hidden" name="ambil_id">
                                <select class="form-select tize" name="id_karyawan" required>
                                    <option></option>
                                    <?php foreach ($this->dKaryawan_cs as $k) { ?>
                                        <option value="<?= $k['id_karyawan'] ?>"><?= ucwords($k['nama']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class=" form-label">Driver</label>
                                <select class="form-select tize" name="id_driver" required>
                                    <option value="0" selected>-</option>
                                    <?php foreach ($this->dKaryawan_driver as $k) { ?>
                                        <option value="<?= $k['id_karyawan'] ?>"><?= ucwords($k['nama']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-primary bg-gradient w-100">Ambil</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Order/cancel" method="POST">
    <div class="modal" id="exampleModalCancel">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="modal-title text-white">Pembatalan!</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label">Karyawan</label>
                                <input type="hidden" name="cancel_id">
                                <input type="hidden" name="tb">
                                <select class="form-select tize" name="id_karyawan" required>
                                    <option></option>
                                    <?php foreach ($this->dKaryawan_cs as $k) { ?>
                                        <option value="<?= $k['id_karyawan'] ?>"><?= $k['nama'] ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Alasan Cancel</label>
                                <input type="text" name="reason" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-danger">Cancel Order</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Order/tukarSN" method="POST">
    <div class="modal" id="exampleModalTukarSN">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h5 class="modal-title text-white">Penukaran SN Barang</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label" id="tukarSN_sn_label">Serial Number (SN) Baru</label>
                                <input type="text" name="sn_baru" id="tukarSN_input" class="form-control form-control-sm" required>
                                <select class="form-select form-select-sm" name="sn_baru" id="tukarSN_select" style="display:none;" required>
                                    <option value="">Pilih SN</option>
                                </select>
                                <input type="hidden" name="tukarSN_id">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Alasan Tukar SN</label>
                                <input type="text" name="reason" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">PIN Supervisor <small class="text-muted">(4 digit)</small></label>
                                <input type="password" name="pin" class="form-control form-control-sm" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" minlength="4" required autocomplete="off" placeholder="Masukkan PIN Supervisor">
                                <div class="form-text text-muted">Aksi ini membutuhkan <strong>PIN Supervisor</strong>.</div>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-success">Tukar SN</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Order/tukarBarang" method="POST">
    <div class="modal" id="exampleModalTukarBarang">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title text-white">Penukaran Barang</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <input type="hidden" name="tukarBarang_id">
                        <input type="hidden" id="tukarBarang_id_sumber" value="0">
                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label">ID Barang Baru</label>
                                <input type="text" name="id_baru" id="tukarBarang_id_baru" class="form-control form-control-sm" required>
                            </div>
                            <div class="col">
                                <label class="form-label">SN</label>
                                <input type="text" name="sn_baru" id="tukarBarang_sn" class="form-control form-control-sm">
                            </div>
                            <div class="col">
                                <label class="form-label">SDS</label>
                                <select name="sds_baru" id="tukarBarang_sds" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="0">Tidak</option>
                                    <option value="1">Ya</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <button type="button" id="btnCekBarangTukar" class="btn btn-outline-primary btn-sm w-100">
                                    <i class="fas fa-search me-1"></i> Cek Ketersediaan Barang
                                </button>
                            </div>
                        </div>
                        <div class="tukar-barang-cek-result mb-2 d-none" aria-live="polite"></div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Alasan Tukar Barang</label>
                                <input type="text" name="reason" id="tukarBarang_reason" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">PIN Supervisor <small class="text-muted">(4 digit)</small></label>
                                <input type="password" name="pin" class="form-control form-control-sm" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" minlength="4" required autocomplete="off" placeholder="Masukkan PIN Supervisor">
                                <div class="form-text text-muted">Aksi ini membutuhkan <strong>PIN Supervisor</strong>.</div>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" id="btnTukarBarang" class="btn btn-primary" disabled>Tukar Barang</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Order/cancel_diskon" method="POST">
    <div class="modal" id="modalCancelDiskon">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="modal-title text-white">Pembatalan Diskon!</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Alasan Cancel</label>
                                <input type="hidden" name="cancel_id_diskon">
                                <input type="text" name="reason" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-danger">Cancel Diskon</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Return_Barang/submit" method="POST">
    <div class="modal" id="modalReturn">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title text-white">Return Barang</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label">Qty Return</label>
                                <input type="number" name="qty" min="1" class="form-control form-control-sm text-end" required>
                                <input type="hidden" name="id_order_data">
                                <small class="text-muted" id="returnSisa">Sisa qty: -</small>
                            </div>
                            <div class="col">
                                <label class="form-label">Metode</label>
                                <select class="form-select form-select-sm" name="metode" required>
                                    <option selected></option>
                                    <option value="1">Tunai Kas Kasir</option>
                                    <option value="2">Non Tunai (Finance)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Alasan Return</label>
                                <input type="text" name="note" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" class="btn btn-primary">Ajukan Return</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Operasi/xtraDiskon" method="POST" novalidate>
    <div class="modal" id="exampleModalDiskon">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h5 class="modal-title text-white">Extra Diskon</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label">Extra Diskon</label>
                                <div class="input-group">
                                    <input type="number" min="0" step="any" class="form-control form-control-sm text-end diskon_value" placeholder="0" required>
                                    <select class="form-select form-select-sm diskon_mode" style="max-width: 80px;">
                                        <option value="rp">Rp</option>
                                        <option value="percent">%</option>
                                    </select>
                                </div>
                                <input type="hidden" name="diskon" class="diskon_hidden">
                                <input name="ref_diskon" type="hidden">
                                <input name="max_diskon" type="hidden">
                                <input type="hidden" class="harga_acuan">
                                <div class="form-text diskon_hint"></div>
                            </div>
                        </div>

                        <div class="row mb-2 <?= $this->userData['id_toko'] <> 1 ? "d-none" : "" ?>">
                            <div class="col">
                                <label class="form-label">Akun</label>
                                <select name="sds" class="form-select" required>
                                    <option selected value="0">TOKO</option>
                                    <option value="1">SDS</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Note</label>
                                <input type="text" name="note" class="form-control form-control-sm text-end">
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" class="btn btn-success">Tambah</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Operasi/refundCash" method="POST">
    <div class="modal" id="exampleModalRefundCash">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="modal-title text-white">Refund</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label">Refund Rp</label>
                                <input type="number" name="refund" class="form-control form-control-sm text-end" required>
                                <input name="ref_refund" type="hidden" required>
                                <input name="id_client" type="hidden" required>
                            </div>
                        </div>

                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label">Metode Refund</label>
                                <select name="metode" class="form-select" required>
                                    <option selected value="1">TUNAI</option>
                                    <option value="2">NON-TUNAI</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-2 <?= $this->userData['id_toko'] <> 1 ? "d-none" : "" ?>">
                            <div class="col">
                                <label class="form-label">Sumbar Dana</label>
                                <select name="sds" class="form-select" required>
                                    <option selected value="0">TOKO</option>
                                    <option value="1">SDS</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Note</label>
                                <input type="text" name="note" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-danger">Refund</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>



<form action="<?= PV::BASE_URL; ?>Data_Order/cancel_charge" method="POST">
    <div class="modal" id="modalCancelCharge">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="modal-title text-white">Pembatalan Surcharge!</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Alasan Cancel</label>
                                <input type="hidden" name="cancel_id_charge">
                                <input type="text" name="reason" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-danger">Cancel Surcharge</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Operasi/charge" method="POST">
    <div class="modal" id="exampleModalCharge">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title text-white">Surcharge</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Surcharge Rp</label>
                                <input type="number" name="charge" class="form-control form-control-sm text-end" required>
                                <input name="ref_charge" type="hidden">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Note</label>
                                <input type="text" name="note" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-primary">Tambah</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Operasi/mark" method="POST">
    <div class="modal" id="exampleModalMark">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title text-white">Mark</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-3">
                            <div class="col">
                                <input type="text" name="mark" class="form-control form-control-sm" required>
                                <input name="ref_mark" type="hidden" required>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-primary">Mark</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL ?>Data_Order/bayar" method="POST">
    <div class="modal" id="exampleModal2">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title text-white">Pembayaran</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <label class="form-label">Jumlah Bill (Rp)</label>
                                <input type="number" name="bill" class="form-control bill text-end" readonly>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Metode</label>
                                <select name="method" class="form-select metodeBayar" required>
                                    <?php if (in_array($this->userData['user_tipe'], PV::PRIV[2])) { ?>
                                        <option value="1">Tunai</option>
                                    <?php } ?>
                                    <option value="2">Non Tunai</option>
                                    <option value="3">Afiliasi</option>
                                    <?php if ($data['saldo'] > 0) { ?>
                                        <option selected value="4">Saldo [ <?= number_format($data['saldo']) ?> ]</option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <label class="form-label">Bayar (Rp) <small><span style="cursor: pointer;" class="bayarPas text-danger">Bayar Pas (Click)</span></small></label>
                                <input type="text" inputmode="numeric" name="jumlah" class="form-control dibayar money-input text-end" required>
                                <input type="hidden" name="ref" id="refBayar" required>
                                <input type="hidden" name="client" id="client" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Kembalian (Rp)</label>
                                <input type="text" name="kembalian" class="form-control kembalian money-display text-end" readonly>
                            </div>
                        </div>
                        <div class="row mb-2" id="noteBayar">
                            <div class="col">
                                <label class="form-label"><span class="text-danger">Catatan Transaksi</span></label>
                                <input type="text" name="note" class="form-control border border-danger">
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6 pt-3">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-primary">Bayar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Produksi/ready" class="ajax" method="POST">
    <div class="modal" id="exampleModal11">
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
                                    <?php foreach ($this->dKaryawan_cs as $k) { ?>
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

<div class="modal fade" id="modalFixBayar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning py-2">
                <h6 class="modal-title mb-0">Perbaikan Pembayaran Berlebih</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="fixBayarRef">
                <input type="hidden" id="fixBayarKasId">
                <input type="hidden" id="fixBayarLebih">
                <p class="small mb-2" id="fixBayarInfo"></p>

                <div class="border rounded p-2 mb-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="fix_bayar_mode" id="fixBayarModeSplit" value="split" checked>
                        <label class="form-check-label small" for="fixBayarModeSplit">
                            <b>Split Bayar</b> — sisa pembayaran berlebih dialihkan ke tagihan lain (metode &amp; note sama)
                        </label>
                    </div>
                    <div id="fixBayarSplitWrap" class="ms-4">
                        <p class="small text-muted mb-1">Pilih ref tujuan pembayaran:</p>
                        <div id="fixBayarTargetList" class="small"></div>
                    </div>
                </div>

                <div class="border rounded p-2">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="fix_bayar_mode" id="fixBayarModeAdjust" value="adjust">
                        <label class="form-check-label small" for="fixBayarModeAdjust">
                            <b>Ubah Jumlah Bayar</b> — sesuaikan jumlah pembayaran dengan tagihan ref ini
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-sm btn-warning" id="btnConfirmFixBayar">Proses</button>
            </div>
        </div>
    </div>
</div>

<form action="<?= PV::BASE_URL; ?>Data_Order/batal_ambil" method="POST">
    <div class="modal" id="modalBatalAmbil">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">Batal Ambil</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Alasan Batal Ambil</label>
                                <input type="hidden" name="batal_ambil_ref">
                                <input type="text" name="reason" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-warning">Batal Ambil</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<form action="<?= PV::BASE_URL; ?>Data_Operasi/ubahPelanggan" method="POST">
    <div class="modal" id="modalUbahPelanggan">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <h5 class="modal-title text-white">Ubah Pelanggan</h5>
                </div>
                <div class="modal-body">
                    <div class="container">
                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">Pelanggan Baru</label>
                                <input type="hidden" name="ubah_ref">
                                <input type="hidden" name="pelanggan_lama">
                                <select class="form-select tize ajax-pelanggan-ubah" name="id_pelanggan_baru" required data-options='<?= $data['pelanggan_ubah_init'] ?? "[]" ?>' data-pelanggan-jenis=""></select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-sm-6">
                                <button type="submit" data-bs-dismiss="modal" class="btn btn-info text-white">Ubah Pelanggan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="modal fade" id="modalAnalisaNota" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title mb-0">Analisa Nota <span id="analisaNotaRefLabel" class="fw-normal text-white-50"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-sm" id="analisaNotaBody">
                <div class="text-muted small py-3 text-center">Memuat analisa...</div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
