<main>
    <div class="px-2 ms-3 me-3 bg-white">
        <div class="row border-bottom py-1">
            <div class="col">
                <span class="fw-bold">Return Barang</span>
                <small class="text-muted ms-2">Pengajuan kasir → checking → approval finance/tax</small>
            </div>
        </div>

        <?php
        $labels = [
            0 => ['Menunggu Checking', 'secondary'],
            1 => ['Menunggu Approval', 'warning'],
            2 => ['Ditolak', 'danger'],
            3 => ['Selesai', 'success'],
        ];
        ?>

        <?php if (count($data['return']) == 0) { ?>
            <div class="p-3 text-muted">Belum ada pengajuan return.</div>
        <?php } else { ?>
            <table class="table table-sm table-hover text-sm align-middle mt-1">
                <thead>
                    <tr class="text-muted">
                        <th>#</th>
                        <th>Tanggal</th>
                        <th>Ref</th>
                        <th>Pelanggan</th>
                        <th>Produk</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Nilai</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['return'] as $r) {
                        $od = $data['order'][$r['id_order_data']] ?? [];
                        $nama = $data['pelanggan'][$r['id_pelanggan']]['nama'] ?? '-';
                        $st = $labels[(int) $r['status']] ?? ['-', 'secondary'];
                    ?>
                        <tr>
                            <td>#<?= $r['id_return'] ?></td>
                            <td><?= date('d/m/y H:i', strtotime($r['insertTime'])) ?></td>
                            <td><?= htmlspecialchars($r['ref']) ?></td>
                            <td><?= strtoupper(htmlspecialchars($nama)) ?></td>
                            <td>
                                <?= strtoupper(htmlspecialchars((string) ($od['produk'] ?? '-'))) ?>
                                <small class="text-muted">(<?= (int) ($od['jumlah'] ?? 0) ?> item)</small>
                            </td>
                            <td class="text-end"><?= (int) $r['qty'] ?></td>
                            <td class="text-end">Rp<?= number_format((float) $r['jumlah']) ?></td>
                            <td><?= ((int) $r['metode'] === 1) ? 'Tunai' : 'Non Tunai' ?></td>
                            <td>
                                <span class="badge bg-<?= $st[1] ?>"><?= $st[0] ?></span>
                                <?php if ((int) $r['status'] === 2 && $r['reject_note'] !== '') { ?>
                                    <small class="d-block text-danger"><?= htmlspecialchars($r['reject_note']) ?></small>
                                <?php } ?>
                                <?php if ($r['note'] !== '') { ?>
                                    <small class="d-block text-muted"><?= htmlspecialchars($r['note']) ?></small>
                                <?php } ?>
                            </td>
                            <td class="text-end">
                                <?php if ((int) $r['status'] === 0) { ?>
                                    <form action="<?= PV::BASE_URL ?>Return_Barang/check" method="POST" class="d-inline">
                                        <input type="hidden" name="id" value="<?= (int) $r['id_return'] ?>">
                                        <button class="btn btn-sm btn-primary py-0">Check</button>
                                    </form>
                                <?php } ?>
                                <?php if ((int) $r['status'] === 1) { ?>
                                    <form action="<?= PV::BASE_URL ?>Return_Barang/approve" method="POST" class="d-inline">
                                        <input type="hidden" name="id" value="<?= (int) $r['id_return'] ?>">
                                        <button class="btn btn-sm btn-success py-0">Approve</button>
                                    </form>
                                <?php } ?>
                                <?php if (in_array((int) $r['status'], [0, 1], true)) { ?>
                                    <form action="<?= PV::BASE_URL ?>Return_Barang/reject" method="POST" class="d-inline" onsubmit="this.note.value = prompt('Alasan penolakan:') || ''; return this.note.value !== '';">
                                        <input type="hidden" name="id" value="<?= (int) $r['id_return'] ?>">
                                        <input type="hidden" name="note" value="">
                                        <button class="btn btn-sm btn-outline-danger py-0">Tolak</button>
                                    </form>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
</main>
