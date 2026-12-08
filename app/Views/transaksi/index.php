<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $adaFilter = $filter['q'] !== '' || $filter['status'] !== '' || $filter['bayar'] !== ''; ?>
<div class="card-x">
    <div class="card-head flex-wrap gap-2">
        <div>
            <h5>Riwayat Transaksi</h5>
            <small class="text-secondary"><?= $pager->getTotal() ?> transaksi<?= $adaFilter ? ' (hasil filter)' : ' tercatat' ?></small>
        </div>
        <form method="get" class="d-flex gap-2 align-items-center flex-wrap">
            <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" value="<?= esc($filter['q']) ?>" class="form-control" placeholder="Cari nomor / customer…"></div>
            <select name="status" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <option value="selesai" <?= $filter['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="batal" <?= $filter['status'] === 'batal' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
            <select name="bayar" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">Semua pembayaran</option>
                <option value="lunas" <?= $filter['bayar'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                <option value="belum" <?= $filter['bayar'] === 'belum' ? 'selected' : '' ?>>Belum lunas</option>
            </select>
            <button class="btn btn-soft"><i class="bi bi-funnel-fill me-1"></i>Cari</button>
            <a href="<?= site_url('transaksi/create') ?>" class="btn btn-primary-x"><i class="bi bi-plus-lg me-1"></i>Transaksi Baru</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Customer</th><th class="text-center">Item</th><th class="text-end">Total</th><th class="text-center">Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($transaksi as $t): $batal = $t['status'] === 'batal'; ?>
                <tr class="<?= $batal ? 'row-batal' : '' ?>">
                    <td><a href="<?= site_url('transaksi/detail/' . $t['nomor']) ?>" class="badge-no"><?= esc($t['nomor']) ?></a></td>
                    <td><?= tgl_indo($t['tanggal']) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar av-<?= warna_avatar($t['nama_customer']) ?>"><?= esc(inisial($t['nama_customer'])) ?></span>
                            <?= esc($t['nama_customer']) ?>
                        </div>
                    </td>
                    <td class="text-center"><span class="chip"><?= $t['jml_item'] ?> item</span></td>
                    <td class="text-end fw-bold amount"><?= rupiah($t['grand_total']) ?></td>
                    <td class="text-center">
                        <?php if ($batal): ?>
                            <span class="chip chip-out">Batal</span>
                        <?php elseif ($t['status_bayar'] === 'belum'): ?>
                            <span class="chip chip-hot">Belum lunas</span>
                        <?php else: ?>
                            <span class="chip chip-ok">Lunas</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="<?= site_url('transaksi/detail/' . $t['nomor']) ?>" class="btn-icon" title="Lihat"><i class="bi bi-eye-fill"></i></a>
                        <a href="<?= site_url('transaksi/cetak/' . $t['nomor']) ?>" class="btn-icon" title="Cetak nota" target="_blank" rel="noopener"><i class="bi bi-printer-fill"></i></a>
                        <?php if (! $batal): ?>
                            <a href="<?= site_url('transaksi/edit/' . $t['nomor']) ?>" class="btn-icon" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($transaksi)): ?>
                <tr><td colspan="7" class="empty"><?= $adaFilter ? 'Tidak ada transaksi yang cocok.' : 'Belum ada transaksi.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= view('partials/paging', ['pager' => $pager]) ?>
</div>
<?= $this->endSection() ?>
