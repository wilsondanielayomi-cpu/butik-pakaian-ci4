<?php
$batal   = $header['status'] === 'batal';
$belum   = $header['status_bayar'] === 'belum';
$toko    = config('Toko');
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 no-print">
    <a href="<?= site_url('transaksi') ?>" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('transaksi/cetak/' . $header['nomor']) ?>" target="_blank" rel="noopener" class="btn btn-soft"><i class="bi bi-printer-fill me-1"></i>Cetak Nota</a>
        <?php if (! $batal): ?>
            <?php if ($belum): ?>
                <form method="post" action="<?= site_url('transaksi/lunas/' . $header['nomor']) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button class="btn btn-soft text-success"><i class="bi bi-cash-coin me-1"></i>Tandai Lunas</button>
                </form>
            <?php endif; ?>
            <a href="<?= site_url('transaksi/edit/' . $header['nomor']) ?>" class="btn btn-soft"><i class="bi bi-pencil-fill me-1"></i>Edit</a>
            <?php if (is_admin()): ?>
                <button type="button" class="btn btn-danger-soft" data-bs-toggle="modal" data-bs-target="#batalModal"><i class="bi bi-x-octagon-fill me-1"></i>Batalkan</button>
            <?php endif; ?>
        <?php elseif (is_admin()): ?>
            <button type="button" class="btn btn-danger-soft"
                    data-confirm-action="<?= site_url('transaksi/delete/' . $header['nomor']) ?>"
                    data-confirm-text="Transaksi <?= esc($header['nomor'], 'attr') ?> yang sudah dibatalkan akan dihapus permanen."><i class="bi bi-trash3-fill me-1"></i>Hapus Permanen</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($batal): ?>
    <div class="alert alert-x alert-danger-x alert-persist align-items-start">
        <i class="bi bi-x-octagon-fill"></i>
        <div>
            <strong>Transaksi ini DIBATALKAN</strong> pada <?= esc(date('d/m/Y H:i', strtotime($header['dibatalkan_pada']))) ?>.
            Stok barang sudah dikembalikan dan transaksi tidak dihitung di omzet.
            <div class="fw-normal">Alasan: <?= esc($header['alasan_batal'] ?: '-') ?></div>
        </div>
    </div>
<?php endif; ?>

<div class="card-x invoice <?= $batal ? 'is-batal' : '' ?>">
    <div class="invoice-head">
        <div>
            <div class="brand-inline"><span class="brand-icon"><i class="bi bi-handbag-fill"></i></span><strong><?= esc($toko->nama) ?></strong></div>
            <div class="text-secondary small mt-1">Nota Penjualan</div>
        </div>
        <div class="text-end">
            <div class="badge-no big"><?= esc($header['nomor']) ?></div>
            <div class="text-secondary small mt-1"><?= tgl_indo($header['tanggal']) ?></div>
        </div>
    </div>

    <div class="invoice-cust">
        <span class="avatar lg av-<?= warna_avatar($header['nama_customer']) ?>"><?= esc(inisial($header['nama_customer'])) ?></span>
        <div class="flex-grow-1">
            <div class="small text-secondary">Ditagihkan kepada</div>
            <strong><?= esc($header['nama_customer']) ?></strong>
            <div class="small text-secondary"><?= esc($header['alamat'] ?: '-') ?> · <?= esc($header['hp'] ?: '-') ?></div>
        </div>
        <div class="text-end small">
            <div class="mb-1">
                <?php if ($batal): ?><span class="chip chip-out">Dibatalkan</span>
                <?php elseif ($belum): ?><span class="chip chip-hot">Belum lunas</span>
                <?php else: ?><span class="chip chip-ok">Lunas</span><?php endif; ?>
            </div>
            <span class="text-secondary"><?= esc(label_metode($header['metode_bayar'])) ?> · Kasir: <?= esc($header['kasir'] ?: '-') ?></span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>#</th><th>Barang</th><th class="text-end">Harga</th><th class="text-center">Diskon</th><th class="text-center">Jumlah</th><th class="text-end">Total</th></tr></thead>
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
                    <td class="text-end"><?= rupiah($it['harga']) ?></td>
                    <td class="text-center"><?= $it['diskon'] > 0 ? '<span class="chip chip-hot">-' . persen($it['diskon']) . '%</span>' : '-' ?></td>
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
        <div><span>Total barang</span><strong><?= $totalQty ?> pcs</strong></div>
        <div class="grand-line"><span>Grand Total</span><strong><?= rupiah($grandTotal) ?></strong></div>
    </div>
</div>

<?php if (is_admin() && ! $batal): ?>
<div class="modal fade no-print" id="batalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-x">
            <form method="post" action="<?= site_url('transaksi/batal/' . $header['nomor']) ?>">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="confirm-icon"><i class="bi bi-x-octagon-fill"></i></div>
                    <h5 class="fw-bold text-center mb-1">Batalkan transaksi <?= esc($header['nomor']) ?>?</h5>
                    <p class="text-secondary small text-center mb-3">Stok barang akan dikembalikan dan transaksi tidak dihitung di omzet. Data tetap tersimpan sebagai riwayat.</p>
                    <label class="form-label" for="alasan">Alasan pembatalan <span class="text-danger">*</span></label>
                    <input type="text" name="alasan" id="alasan" class="form-control" minlength="3" maxlength="200" placeholder="Contoh: customer membatalkan pesanan" required>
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
