<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="card-x">
    <div class="card-head flex-wrap gap-2">
        <div>
            <h5>Katalog Barang</h5>
            <small class="text-secondary"><?= $pager->getTotal() ?> jenis pakaian<?= ($q !== '' || $kategori !== '') ? ' (hasil filter)' : '' ?></small>
        </div>
        <form method="get" class="d-flex gap-2 align-items-center flex-wrap">
            <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari nama / warna…"></div>
            <select name="kategori" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                <?php foreach ($daftarKategori as $k): ?>
                    <option value="<?= esc($k, 'attr') ?>" <?= $kategori === $k ? 'selected' : '' ?>><?= esc($k) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-soft"><i class="bi bi-funnel-fill me-1"></i>Cari</button>
            <?php if (is_admin()): ?>
                <a href="<?= site_url('barang/create') ?>" class="btn btn-primary-x"><i class="bi bi-plus-lg me-1"></i>Tambah</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>Barang</th><th class="text-end">Harga</th><th class="text-center">Diskon</th><th class="text-end">Harga Akhir</th><?php if (is_admin()): ?><th class="text-end">Modal</th><?php endif; ?><th class="text-center">Stok</th><th class="text-center">Terjual</th><?php if (is_admin()): ?><th class="text-end">Aksi</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($barangs as $b):
                $akhir = harga_akhir($b['harga'], $b['diskon']);
                $foto  = foto_url($b['foto']);
                $stok  = (int) $b['stok'];
                $meta  = array_filter([$b['kategori'], $b['ukuran'] ? 'Ukuran ' . $b['ukuran'] : null, $b['warna']]); ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <?php if ($foto): ?>
                                <img src="<?= esc($foto) ?>" alt="<?= esc($b['nama_barang'], 'attr') ?>" class="thumb-img" loading="lazy">
                            <?php else: ?>
                                <span class="thumb av-<?= $b['id_barang'] % 6 ?>"><i class="bi bi-handbag-fill"></i></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= esc($b['nama_barang']) ?></strong>
                                <?php if ($meta): ?><div class="small text-secondary"><?= esc(implode(' · ', $meta)) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td class="text-end"><?= rupiah($b['harga']) ?></td>
                    <td class="text-center">
                        <?php if ($b['diskon'] > 0): ?>
                            <span class="chip chip-hot">-<?= persen($b['diskon']) ?>%</span>
                        <?php else: ?><span class="text-secondary">-</span><?php endif; ?>
                    </td>
                    <td class="text-end fw-bold"><?= rupiah($akhir) ?></td>
                    <?php if (is_admin()): $modal = (float) $b['harga_beli']; ?>
                    <td class="text-end">
                        <?php if ($modal > 0): ?>
                            <?= rupiah($modal) ?><div class="small text-secondary">margin <?= persen(margin_persen($akhir - $modal, $akhir)) ?>%</div>
                        <?php else: ?>
                            <span class="chip chip-hot">Belum diisi</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                    <td class="text-center">
                        <span class="chip <?= $stok === 0 ? 'chip-out' : ($stok <= $batasStok ? 'chip-hot' : 'chip-ok') ?>"><?= $stok === 0 ? 'Habis' : $stok . ' unit' ?></span>
                    </td>
                    <td class="text-center"><span class="chip"><?= (int) $b['terjual'] ?> unit</span></td>
                    <?php if (is_admin()): ?>
                    <td class="text-end text-nowrap">
                        <a href="<?= site_url('pembelian/create?barang=' . $b['id_barang']) ?>" class="btn-icon" title="Catat stok masuk"><i class="bi bi-box-arrow-in-down"></i></a>
                        <a href="<?= site_url('barang/edit/' . $b['id_barang']) ?>" class="btn-icon" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                        <button type="button" class="btn-icon danger" title="Hapus"
                                data-confirm-action="<?= site_url('barang/delete/' . $b['id_barang']) ?>"
                                data-confirm-text="Barang “<?= esc($b['nama_barang'], 'attr') ?>” akan dihapus."><i class="bi bi-trash3-fill"></i></button>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($barangs)): ?>
                <tr><td colspan="<?= is_admin() ? 8 : 6 ?>" class="empty"><?= ($q !== '' || $kategori !== '') ? 'Tidak ada barang yang cocok.' : 'Belum ada barang.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= view('partials/paging', ['pager' => $pager]) ?>
</div>
<?= $this->endSection() ?>
