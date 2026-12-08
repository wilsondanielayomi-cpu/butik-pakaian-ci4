<?php
/** @var \CodeIgniter\Pager\Pager $pager */
$total = $pager->getTotal();
$per   = $pager->getPerPage();
$cur   = $pager->getCurrentPage();
$dari  = $total ? (($cur - 1) * $per) + 1 : 0;
$ke    = min($cur * $per, $total);
?>
<div class="paging-bar no-print">
    <small class="text-secondary">Menampilkan <strong><?= $dari ?>–<?= $ke ?></strong> dari <strong><?= $total ?></strong> data</small>
    <?= $pager->links('default', 'bootstrap') ?>
</div>
