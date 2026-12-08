<?php $batal = $header['status'] === 'batal'; $kode = kode_pembelian($header['id_pembelian']); ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 no-print">
    <a href="<?= site_url('pembelian') ?>" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('pembelian/create') ?>" class="btn btn-soft"><i class="bi bi-plus-lg me-1"></i>Catat Lagi</a>
        <?php if (! $batal): ?>
            <button type="button" class="btn btn-danger-soft" data-bs-toggle="modal" data-bs-target="#batalModal"><i class="bi bi-x-octagon-fill me-1"></i>Batalkan</button>
        <?php else: ?>
            <button type="button" class="btn btn-danger-soft"
                    data-confirm-action="<?= site_url('pembelian/delete/' . $header['id_pembelian']) ?>"
                    data-confirm-text="<?= $kode ?> yang sudah dibatalkan akan dihapus permanen."><i class="bi bi-trash3-fill me-1"></i>Hapus Permanen</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($batal): ?>
    <div class="alert alert-x alert-danger-x alert-persist align-items-start">
        <i class="bi bi-x-octagon-fill"></i>
        <div>
            <strong>Stok masuk ini DIBATALKAN</strong> pada <?= esc(date('d/m/Y H:i', strtotime($header['dibatalkan_pada']))) ?>. Stok barang sudah dikurangi kembali.
            <div class="fw-normal">Alasan: <?= esc($header['alasan_batal'] ?: '-') ?></div>
        </div>
    </div>
<?php endif; ?>

<div class="card-x invoice <?= $batal ? 'is-batal' : '' ?>">
    <div class="invoice-head">
        <div>
            <div class="brand-inline"><span class="brand-icon"><i class="bi bi-box-arrow-in-down"></i></span><strong>Stok Masuk</strong></div>
            <div class="text-secondary small mt-1">No. faktur supplier: <?= esc($header['no_faktur'] ?: '-') ?></div>
        </div>
        <div class="text-end">
            <div class="badge-no big"><?= $kode ?></div>
            <div class="text-secondary small mt-1"><?= tgl_indo($header['tanggal']) ?></div>
        </div>
    </div>

    <div class="invoice-cust">
        <span class="avatar lg av-<?= warna_avatar($header['nama_supplier']) ?>"><?= esc(inisial($header['nama_supplier'])) ?></span>
        <div class="flex-grow-1">
            <div class="small text-secondary">Supplier</div>
            <strong><?= esc($header['nama_supplier']) ?></strong>
            <div class="small text-secondary"><?= esc($header['alamat'] ?: '-') ?> · <?= esc($header['hp'] ?: '-') ?></div>
        </div>
        <div class="text-end small">
            <span class="chip <?= $batal ? 'chip-out' : 'chip-ok' ?>"><?= $batal ? 'Dibatalkan' : 'Selesai' ?></span>
            <div class="text-secondary mt-1">Dicatat oleh: <?= esc($header['petugas'] ?: '-') ?></div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>#</th><th>Barang</th><th class="text-end">Harga Beli</th><th class="text-center">Jumlah</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php foreach ($items as $i => $it): ?>
                <tr>
                    <td class="text-secondary"><?= $i + 1 ?></td>
                    <td>
                        <strong><?= esc($it['nama_barang']) ?></strong>
                        <?php $meta = array_filter([$it['ukuran'] ? 'Ukuran ' . $it['ukuran'] : null, $it['warna']]); if ($meta): ?>
                            <div class="small text-secondary"><?= esc(implode(' · ', $meta)) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= rupiah($it['harga_beli']) ?></td>
                    <td class="text-center"><?= $it['jumlah'] ?></td>
                    <td class="text-end fw-bold"><?= rupiah($it['total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (! empty($header['catatan'])): ?>
        <div class="small text-secondary mt-3"><i class="bi bi-chat-left-text me-1"></i>Catatan: <?= esc($header['catatan']) ?></div>
    <?php endif; ?>

    <div class="invoice-total">
        <div><span>Total barang masuk</span><strong><?= $totalQty ?> pcs</strong></div>
        <div class="grand-line"><span>Total Pembelian</span><strong><?= rupiah($grandTotal) ?></strong></div>
    </div>
</div>

<?php if (! $batal): ?>
<div class="modal fade no-print" id="batalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-x">
            <form method="post" action="<?= site_url('pembelian/batal/' . $header['id_pembelian']) ?>">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="confirm-icon"><i class="bi bi-x-octagon-fill"></i></div>
                    <h5 class="fw-bold text-center mb-1">Batalkan <?= $kode ?>?</h5>
                    <p class="text-secondary small text-center mb-3">Stok barang akan dikurangi sebanyak yang tercatat masuk dan harga beli dikembalikan. Pembatalan ditolak bila sebagian barangnya sudah terjual.</p>
                    <label class="form-label" for="alasan">Alasan pembatalan <span class="text-danger">*</span></label>
                    <input type="text" name="alasan" id="alasan" class="form-control" minlength="3" maxlength="200" placeholder="Contoh: salah input jumlah" required>
                    <div class="d-flex gap-2 mt-4">
                        <button type="button" class="btn btn-soft flex-fill" data-bs-dismiss="modal">Kembali</button>
                        <button type="submit" class="btn btn-danger flex-fill">Ya, batalkan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
