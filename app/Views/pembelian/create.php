<?php
$itemsAwal = old('items') ? array_values((array) old('items')) : $items;
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php if (empty($suppliers)): ?>
    <div class="alert alert-x alert-warning-x alert-persist">
        <i class="bi bi-info-circle-fill"></i>
        <span>Belum ada supplier. <a href="<?= site_url('supplier/create') ?>" class="fw-bold">Tambah supplier</a> dulu, lalu kembali ke sini.</span>
    </div>
<?php endif; ?>
<form method="post" action="<?= site_url('pembelian/store') ?>" id="formPembelian">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-x">
                <div class="card-head">
                    <h5><i class="bi bi-box-arrow-in-down me-2 text-primary"></i>Barang yang Masuk</h5>
                    <button type="button" class="btn btn-soft btn-sm" id="addRow"><i class="bi bi-plus-lg me-1"></i>Tambah Baris</button>
                </div>
                <div class="row-head d-none d-lg-grid text-secondary small fw-semibold px-3 mb-1">
                    <span>Barang</span><span>Jumlah</span><span>Harga beli / unit</span><span class="text-end">Subtotal</span><span></span>
                </div>
                <div id="rows"></div>
                <div class="text-secondary small mt-2">
                    <i class="bi bi-info-circle me-1"></i>Stok barang bertambah otomatis. Harga beli barang dihitung <strong>rata-rata</strong> dari stok lama dan stok baru, dan dipakai sebagai modal untuk laporan laba.
                    Isian harga beli sudah terisi dari harga beli saat ini, ubah sesuai faktur supplier.
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card-x sticky-card">
                <div class="card-head"><h5><i class="bi bi-receipt me-2 text-primary"></i>Info Pembelian</h5></div>
                <div class="mb-3">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= esc(old('tanggal', date('Y-m-d'))) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Supplier</label>
                    <select name="id_supplier" id="selSupplier" class="form-select" required>
                        <option value="">— Pilih supplier —</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id_supplier'] ?>"
                                    data-sub="<?= esc(trim(($s['alamat'] ?: '') . (($s['alamat'] && $s['hp']) ? ' · ' : '') . ($s['hp'] ?: '')), 'attr') ?>"
                                    data-cari="<?= esc(($s['alamat'] ?? '') . ' ' . ($s['hp'] ?? ''), 'attr') ?>"
                                    <?= (string) old('id_supplier') === (string) $s['id_supplier'] ? 'selected' : '' ?>><?= esc($s['nama_supplier']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">No. Faktur Supplier <small class="fw-normal">(opsional)</small></label>
                    <input type="text" name="no_faktur" class="form-control" maxlength="50" value="<?= esc(old('no_faktur')) ?>" placeholder="Contoh: INV-2026/10/045">
                </div>
                <div class="mb-3">
                    <label class="form-label">Catatan <small class="fw-normal">(opsional)</small></label>
                    <input type="text" name="catatan" class="form-control" maxlength="200" value="<?= esc(old('catatan')) ?>">
                </div>
                <div class="summary">
                    <div class="d-flex justify-content-between"><span>Total barang masuk</span><strong id="sumQty">0</strong></div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Total Pembelian</span><span class="grand" id="sumTotal">Rp 0</span>
                    </div>
                </div>
                <button class="btn btn-primary-x w-100 mt-3 py-2"><i class="bi bi-check2-circle me-1"></i>Simpan Stok Masuk</button>
                <a href="<?= site_url('pembelian') ?>" class="btn btn-soft w-100 mt-2">Batal</a>
            </div>
        </div>
    </div>
</form>

<template id="rowTemplate">
    <div class="item-row item-row-beli">
        <div class="sel-wrap">
            <select class="form-select sel-barang" required>
                <option value="" data-hb="0" data-stok="0">— Pilih barang —</option>
                <?php foreach ($barangs as $b): ?>
                    <option value="<?= $b['id_barang'] ?>" data-hb="<?= (float) $b['harga_beli'] ?>" data-stok="<?= (int) $b['stok'] ?>"
                            data-nama="<?= esc($b['nama_barang'], 'attr') ?>"
                            data-cari="<?= esc(trim(($b['kategori'] ?? '') . ' ' . ($b['ukuran'] ?? '') . ' ' . ($b['warna'] ?? '')), 'attr') ?>">
                        <?= esc($b['nama_barang']) ?> · stok <?= (int) $b['stok'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="number" class="form-control inp-qty" min="1" step="1" value="1" required>
        <div class="input-group"><span class="input-group-text">Rp</span><input type="number" class="form-control inp-hb" min="0" step="any" value="0" required></div>
        <div class="subtotal">Rp 0</div>
        <button type="button" class="btn-icon danger btn-del" title="Hapus baris"><i class="bi bi-x-lg"></i></button>
    </div>
</template>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/vendor/select2/select2.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/vendor/select2/select2-bootstrap-5-theme.min.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/select2/select2.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/select2/id.js') ?>"></script>
<script>const oldItems = <?= json_encode($itemsAwal) ?>;</script>
<script src="<?= base_url('assets/js/pembelian.js') ?>"></script>
<?= $this->endSection() ?>
