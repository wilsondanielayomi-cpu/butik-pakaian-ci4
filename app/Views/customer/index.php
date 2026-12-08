<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="card-x">
    <div class="card-head flex-wrap gap-2">
        <div>
            <h5>Daftar Customer</h5>
            <small class="text-secondary"><?= $pager->getTotal() ?> customer<?= $q !== '' ? ' cocok dengan pencarian' : ' terdaftar' ?></small>
        </div>
        <form method="get" class="d-flex gap-2 align-items-center">
            <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari nama / alamat / HP…"></div>
            <button class="btn btn-soft"><i class="bi bi-funnel-fill me-1"></i>Cari</button>
            <a href="<?= site_url('customer/create') ?>" class="btn btn-primary-x"><i class="bi bi-plus-lg me-1"></i>Tambah</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>#</th><th>Customer</th><th>Alamat</th><th>No. HP</th><th class="text-center">Transaksi</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td class="text-secondary"><?= $c['id_customer'] ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar lg av-<?= warna_avatar($c['nama_customer']) ?>"><?= esc(inisial($c['nama_customer'])) ?></span>
                            <strong><?= esc($c['nama_customer']) ?></strong>
                        </div>
                    </td>
                    <td><i class="bi bi-geo-alt text-secondary me-1"></i><?= esc($c['alamat'] ?: '-') ?></td>
                    <td><i class="bi bi-telephone text-secondary me-1"></i><?= esc($c['hp'] ?: '-') ?></td>
                    <td class="text-center"><span class="chip"><?= $c['jml_transaksi'] ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= site_url('customer/edit/' . $c['id_customer']) ?>" class="btn-icon" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                        <?php if (is_admin()): ?>
                        <button type="button" class="btn-icon danger" title="Hapus"
                                data-confirm-action="<?= site_url('customer/delete/' . $c['id_customer']) ?>"
                                data-confirm-text="Customer “<?= esc($c['nama_customer'], 'attr') ?>” akan dihapus."><i class="bi bi-trash3-fill"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($customers)): ?>
                <tr><td colspan="6" class="empty"><?= $q !== '' ? 'Tidak ada customer yang cocok.' : 'Belum ada customer.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= view('partials/paging', ['pager' => $pager]) ?>
</div>
<?= $this->endSection() ?>
