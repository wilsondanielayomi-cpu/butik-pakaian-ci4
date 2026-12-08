<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="card-x">
    <div class="card-head flex-wrap gap-2">
        <div>
            <h5>Daftar Supplier</h5>
            <small class="text-secondary"><?= $pager->getTotal() ?> supplier<?= $q !== '' ? ' cocok dengan pencarian' : ' terdaftar' ?></small>
        </div>
        <form method="get" class="d-flex gap-2 align-items-center">
            <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari nama / alamat / HP…"></div>
            <button class="btn btn-soft"><i class="bi bi-funnel-fill me-1"></i>Cari</button>
            <a href="<?= site_url('supplier/create') ?>" class="btn btn-primary-x"><i class="bi bi-plus-lg me-1"></i>Tambah</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>#</th><th>Supplier</th><th>Alamat</th><th>No. HP</th><th class="text-center">Stok Masuk</th><th class="text-end">Total Pembelian</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($suppliers as $s): ?>
                <tr>
                    <td class="text-secondary"><?= $s['id_supplier'] ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar lg av-<?= warna_avatar($s['nama_supplier']) ?>"><?= esc(inisial($s['nama_supplier'])) ?></span>
                            <strong><?= esc($s['nama_supplier']) ?></strong>
                        </div>
                    </td>
                    <td><i class="bi bi-geo-alt text-secondary me-1"></i><?= esc($s['alamat'] ?: '-') ?></td>
                    <td><i class="bi bi-telephone text-secondary me-1"></i><?= esc($s['hp'] ?: '-') ?></td>
                    <td class="text-center"><span class="chip"><?= (int) $s['jml_pembelian'] ?>x</span></td>
                    <td class="text-end fw-bold"><?= rupiah($s['total_beli']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= site_url('pembelian?q=' . urlencode($s['nama_supplier'])) ?>" class="btn-icon" title="Lihat riwayat"><i class="bi bi-clock-history"></i></a>
                        <a href="<?= site_url('supplier/edit/' . $s['id_supplier']) ?>" class="btn-icon" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                        <button type="button" class="btn-icon danger" title="Hapus"
                                data-confirm-action="<?= site_url('supplier/delete/' . $s['id_supplier']) ?>"
                                data-confirm-text="Supplier “<?= esc($s['nama_supplier'], 'attr') ?>” akan dihapus."><i class="bi bi-trash3-fill"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($suppliers)): ?>
                <tr><td colspan="7" class="empty"><?= $q !== '' ? 'Tidak ada supplier yang cocok.' : 'Belum ada supplier. Tambahkan supplier dulu sebelum mencatat stok masuk.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= view('partials/paging', ['pager' => $pager]) ?>
</div>
<?= $this->endSection() ?>
