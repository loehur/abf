<?php
$t = $data['title'];
$total = (int) $data['lanjut_c'];
?>
<div id="menuPrioritasItems" data-count="<?= $total ?>">
<?php if (!empty($data['show_spk'])) { ?>
    <div class="nav-link py-1 text-muted text-uppercase" style="font-size: 11px; pointer-events: none;">SPK Prioritas</div>
    <?php if ($data['lanjut_c'] > 0) { ?>
        <?php foreach ($data['list_l'] as $sl) {
            if (!isset($this->dDvs[$sl])) {
                continue;
            } ?>
            <a class="nav-link py-1 <?= ($t == "SPK - Lanjutan " . $this->dDvs[$sl]['divisi']) ? 'active' : '' ?>" href="<?= PV::BASE_URL ?>SPK_L/index/<?= $sl ?>"><?= $this->dDvs[$sl]['divisi'] ?></a>
        <?php } ?>
    <?php } else { ?>
        <span class="nav-link py-1 text-muted ps-3">Belum ada SPK prioritas</span>
    <?php } ?>
<?php } ?>
</div>
