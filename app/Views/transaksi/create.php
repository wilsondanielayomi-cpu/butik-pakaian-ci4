<?php
$edit   = ! empty($transaksi);
$nilai  = static fn (string $k, $bawaan = '') => old($k, $edit ? ($transaksi[$k] ?? $bawaan) : $bawaan);
$tanggal = $nilai('tanggal', date('Y-m-d'));
$itemsAwal = old('items')
    ? array_values((array) old('items'))
    : array_map(static fn ($i) => ['id_barang' => $i['id_barang'], 'jumlah' => $i['jumlah']], $items);
$metode = $nilai('metode_bayar', 'tunai');
$bayar  = $nilai('status_bayar', 'lunas');
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<form method="post" action="<?= site_url($edit ? 'transaksi/update/' . $transaksi['nomor'] : 'transaksi/store') ?>" id="formTransaksi">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-x">
                <div class="card-head">
                    <h5><i class="bi bi-bag-check-fill me-2 text-primary"></i>Barang yang Dibeli</h5>
                    <button type="button" class="btn btn-soft btn-sm" id="addRow"><i class="bi bi-plus-lg me-1"></i>Tambah Baris</button>
                </div>
                <div id="rows"></div>
                <div id="stokWarn" class="alert alert-x alert-danger-x alert-persist d-none mt-2"><i class="bi bi-exclamation-triangle-fill"></i><span></span></div>
                <div class="text-secondary small mt-2">
                    <i class="bi bi-info-circle me-1"></i>Harga &amp; diskon diambil otomatis dari data barang<?= $edit ? ' (barang yang sudah ada di nota ini tetap memakai harga saat transaksi dibuat)' : '' ?>.
                    Barang yang sama akan digabung. Stok berkurang otomatis saat disimpan.
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card-x sticky-card">
                <div class="card-head"><h5><i class="bi bi-receipt me-2 text-primary"></i>Info Transaksi</h5></div>
                <div class="mb-3">
                    <label class="form-label">Nomor</label>
                    <input type="text" id="nomorPreview" class="form-control" value="<?= esc($edit ? $transaksi['nomor'] : $nomor) ?>" readonly>
                    <?php if (! $edit): ?><div class="form-text">Dibuat otomatis saat disimpan (urutan + bulan tanggal transaksi).</div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" id="tanggal" class="form-control" value="<?= esc($tanggal) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Customer</label>
                    <select name="id_customer" id="selCustomer" class="form-select" required>
                        <option value="">— Pilih customer —</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id_customer'] ?>"
                                    data-sub="<?= esc(trim(($c['alamat'] ?: '') . (($c['alamat'] && $c['hp']) ? ' · ' : '') . ($c['hp'] ?: '')), 'attr') ?>"
                                    data-cari="<?= esc(($c['alamat'] ?? '') . ' ' . ($c['hp'] ?? ''), 'attr') ?>"
                                    <?= (string) $nilai('id_customer') === (string) $c['id_customer'] ? 'selected' : '' ?>><?= esc($c['nama_customer']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Metode bayar</label>
                        <select name="metode_bayar" class="form-select">
                            <?php foreach (['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'debit' => 'Kartu Debit'] as $v => $l): ?>
                                <option value="<?= $v ?>" <?= $metode === $v ? 'selected' : '' ?>><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Pembayaran</label>
                        <select name="status_bayar" class="form-select">
                            <option value="lunas" <?= $bayar === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                            <option value="belum" <?= $bayar === 'belum' ? 'selected' : '' ?>>Belum lunas</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Catatan <small class="fw-normal">(opsional)</small></label>
                    <input type="text" name="catatan" class="form-control" maxlength="200" value="<?= esc($nilai('catatan')) ?>" placeholder="Contoh: kirim ke alamat kantor">
                </div>
                <div class="summary">
                    <div class="d-flex justify-content-between"><span>Total item</span><strong id="sumQty">0</strong></div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Grand Total</span><span class="grand" id="sumTotal">Rp 0</span>
                    </div>
                </div>
                <button class="btn btn-primary-x w-100 mt-3 py-2"><i class="bi bi-check2-circle me-1"></i><?= $edit ? 'Simpan Perubahan' : 'Simpan Transaksi' ?></button>
                <a href="<?= site_url($edit ? 'transaksi/detail/' . $transaksi['nomor'] : 'transaksi') ?>" class="btn btn-soft w-100 mt-2">Batal</a>
            </div>
        </div>
    </div>
</form>

<template id="rowTemplate">
    <div class="item-row">
        <div class="sel-wrap">
            <select class="form-select sel-barang" required>
                <option value="" data-harga="0" data-diskon="0" data-stok="0">— Pilih barang —</option>
                <?php foreach ($barangs as $b): ?>
                    <option value="<?= $b['id_barang'] ?>" data-harga="<?= (float) $b['harga'] ?>" data-diskon="<?= (float) $b['diskon'] ?>" data-stok="<?= (int) $b['stok'] ?>"
                            data-nama="<?= esc($b['nama_barang'], 'attr') ?>"
                            data-cari="<?= esc(trim(($b['kategori'] ?? '') . ' ' . ($b['ukuran'] ?? '') . ' ' . ($b['warna'] ?? '')), 'attr') ?>">
                        <?= esc($b['nama_barang']) ?> — <?= rupiah($b['harga']) ?><?= $b['diskon'] > 0 ? ' (-' . persen($b['diskon']) . '%)' : '' ?> · stok <?= (int) $b['stok'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="number" class="form-control inp-qty" min="1" value="1" required>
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
<script>
const oldItems  = <?= json_encode($itemsAwal) ?>;
const snapshot  = <?= json_encode((object) array_map(static fn ($i) => ['harga' => (float) $i['harga'], 'diskon' => (float) $i['diskon']], array_column($items, null, 'id_barang'))) ?>;   // harga saat transaksi dibuat (mode edit)
const stokExtra = <?= json_encode((object) $stokExtra) ?>;   // saat edit: stok yang dikembalikan dari nota ini
const urutBerikut = <?= (int) $urutBerikut ?>;
const modeEdit  = <?= $edit ? 'true' : 'false' ?>;
</script>
<script src="<?= base_url('assets/js/transaksi.js') ?>"></script>
<?= $this->endSection() ?>
