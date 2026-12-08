<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $adaFilter = $filter['q'] !== '' || $filter['status'] !== ''; ?>
<div class="card-x">
    <div class="card-head flex-wrap gap-2">
        <div>
            <h5>Riwayat Stok Masuk</h5>
            <small class="text-secondary"><?= $pager->getTotal() ?> catatan<?= $adaFilter ? ' (hasil filter)' : '' ?></small>
        </div>
        <form method="get" class="d-flex gap-2 align-items-center flex-wrap">
            <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" value="<?= esc($filter['q']) ?>" class="form-control" placeholder="Cari supplier / faktur…"></div>
            <select name="status" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <option value="selesai" <?= $filter['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="batal" <?= $filter['status'] === 'batal' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
            <button class="btn btn-soft"><i class="bi bi-funnel-fill me-1"></i>Cari</button>
            <a href="<?= site_url('pembelian/create') ?>" class="btn btn-primary-x"><i class="bi bi-plus-lg me-1"></i>Catat Stok Masuk</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>Kode</th><th>Tanggal</th><th>Supplier</th><th>No. Faktur</th><th class="text-center">Barang</th><th class="text-end">Total</th><th class="text-center">Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($pembelian as $p): $batal = $p['status'] === 'batal'; ?>
                <tr class="<?= $batal ? 'row-batal' : '' ?>">
                    <td><a href="<?= site_url('pembelian/detail/' . $p['id_pembelian']) ?>" class="badge-no"><?= kode_pembelian($p['id_pembelian']) ?></a></td>
                    <td><?= tgl_indo($p['tanggal']) ?></td>
                    <td><?= esc($p['nama_supplier']) ?></td>
                    <td><?= esc($p['no_faktur'] ?: '-') ?></td>
                    <td class="text-center"><span class="chip"><?= (int) $p['jml_item'] ?> jenis · <?= (int) $p['total_qty'] ?> pcs</span></td>
                    <td class="text-end fw-bold amount"><?= rupiah($p['grand_total']) ?></td>
                    <td class="text-center"><span class="chip <?= $batal ? 'chip-out' : 'chip-ok' ?>"><?= $batal ? 'Batal' : 'Selesai' ?></span></td>
                    <td class="text-end"><a href="<?= site_url('pembelian/detail/' . $p['id_pembelian']) ?>" class="btn-icon" title="Lihat"><i class="bi bi-eye-fill"></i></a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($pembelian)): ?>
                <tr><td colspan="8" class="empty"><?= $adaFilter ? 'Tidak ada data yang cocok.' : 'Belum ada stok masuk yang dicatat.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= view('partials/paging', ['pager' => $pager]) ?>
</div>
<?= $this->endSection() ?>
