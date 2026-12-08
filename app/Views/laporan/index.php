<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $q = http_build_query(['dari' => $dari, 'sampai' => $sampai]); ?>
<div class="card-x mb-3 no-print">
    <form method="get" class="d-flex flex-wrap gap-3 align-items-end">
        <div>
            <label class="form-label" for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="<?= esc($dari) ?>" class="form-control" required>
        </div>
        <div>
            <label class="form-label" for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" value="<?= esc($sampai) ?>" class="form-control" required>
        </div>
        <button class="btn btn-primary-x"><i class="bi bi-funnel-fill me-1"></i>Tampilkan</button>
        <div class="ms-auto d-flex gap-2">
            <a href="<?= site_url('laporan/csv?' . $q) ?>" class="btn btn-soft"><i class="bi bi-file-earmark-spreadsheet-fill me-1 text-success"></i>Ekspor Excel (CSV)</a>
            <button type="button" class="btn btn-soft" onclick="window.print()"><i class="bi bi-printer-fill me-1"></i>Cetak / PDF</button>
        </div>
    </form>
</div>

<div class="d-none d-print-block mb-3">
    <h4 class="fw-bold mb-0"><?= esc($toko->nama) ?> — Laporan Penjualan</h4>
    <div class="text-secondary">Periode <?= tgl_indo($dari) ?> s/d <?= tgl_indo($sampai) ?></div>
</div>

<div class="row g-3 mb-3">
    <?php foreach ([
        ['Omzet (penjualan)', rupiah($ringkas['omzet']), 'bi-cash-stack', 'g-violet', ''],
        ['Laba Kotor', rupiah($ringkas['laba']), 'bi-graph-up-arrow', 'g-green', 'Margin ' . persen($ringkas['margin']) . '% · omzet − modal ' . rupiah($ringkas['hpp'])],
        ['Belanja Stok', rupiah($belanjaStok), 'bi-box-arrow-in-down', 'g-blue', 'Total stok masuk periode ini'],
        ['Transaksi', (int) $ringkas['jml_transaksi'], 'bi-receipt', 'g-pink', ''],
        ['Barang Terjual', (int) $ringkas['qty'] . ' pcs', 'bi-bag-check-fill', 'g-blue', ''],
        ['Belum Lunas', rupiah($belumLunas), 'bi-hourglass-split', 'g-orange', ''],
    ] as [$label, $nilai, $icon, $grad, $ket]): ?>
        <div class="col-6 col-xl-4">
            <div class="card-x stat">
                <div class="stat-icon <?= $grad ?>"><i class="bi <?= $icon ?>"></i></div>
                <div>
                    <div class="stat-label"><?= $label ?></div>
                    <div class="stat-value"><?= $nilai ?></div>
                    <?php if ($ket): ?><small class="text-secondary"><?= esc($ket) ?></small><?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php if ($tanpaModal > 0): ?>
    <div class="alert alert-x alert-warning-x alert-persist no-print">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span><?= $tanpaModal ?> barang yang terjual pada periode ini belum punya <strong>harga beli</strong>, sehingga labanya terlihat terlalu besar.
        Isi di menu <a href="<?= site_url('barang') ?>" class="fw-bold">Barang</a> (kolom Modal) atau catat <a href="<?= site_url('pembelian/create') ?>" class="fw-bold">Stok Masuk</a>. Penjualan lama tidak ikut berubah.</span>
    </div>
<?php endif; ?>
<?php if ($dibatalkan > 0): ?>
    <div class="text-secondary small mb-3"><i class="bi bi-info-circle me-1"></i><?= $dibatalkan ?> transaksi dibatalkan pada periode ini dan tidak dihitung.</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card-x h-100">
            <div class="card-head"><h5>Penjualan per Barang</h5></div>
            <div class="table-responsive">
                <table class="table table-x align-middle mb-0">
                    <thead><tr><th>Barang</th><th>Kategori</th><th class="text-center">Terjual</th><th class="text-end">Omzet</th><th class="text-end">Laba</th></tr></thead>
                    <tbody>
                    <?php foreach ($perBarang as $r): ?>
                        <tr><td><strong><?= esc($r['nama_barang']) ?></strong></td><td><?= esc($r['kategori'] ?: '-') ?></td>
                            <td class="text-center"><?= (int) $r['qty'] ?></td><td class="text-end"><?= rupiah($r['omzet']) ?></td><td class="text-end fw-bold <?= $r['laba'] < 0 ? 'text-danger' : '' ?>"><?= rupiah($r['laba']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($perBarang)): ?><tr><td colspan="5" class="empty">Tidak ada penjualan pada periode ini.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-x h-100">
            <div class="card-head"><h5>Per Metode Pembayaran</h5></div>
            <div class="table-responsive">
                <table class="table table-x align-middle mb-0">
                    <thead><tr><th>Metode</th><th class="text-center">Transaksi</th><th class="text-end">Omzet</th></tr></thead>
                    <tbody>
                    <?php foreach ($perMetode as $r): ?>
                        <tr><td><?= esc(label_metode($r['metode_bayar'])) ?></td><td class="text-center"><?= (int) $r['jml'] ?></td><td class="text-end fw-bold"><?= rupiah($r['omzet']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($perMetode)): ?><tr><td colspan="3" class="empty">-</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card-x">
    <div class="card-head"><h5>Daftar Transaksi</h5><span class="chip"><?= count($transaksi) ?> transaksi</span></div>
    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Customer</th><th>Kasir</th><th>Bayar</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php foreach ($transaksi as $t): ?>
                <tr>
                    <td><a href="<?= site_url('transaksi/detail/' . $t['nomor']) ?>" class="badge-no"><?= esc($t['nomor']) ?></a></td>
                    <td><?= tgl_indo($t['tanggal']) ?></td>
                    <td><?= esc($t['nama_customer']) ?></td>
                    <td><?= esc($t['kasir'] ?: '-') ?></td>
                    <td><?= esc(label_metode($t['metode_bayar'])) ?> · <?= $t['status_bayar'] === 'lunas' ? 'Lunas' : '<span class="text-warning fw-bold">Belum</span>' ?></td>
                    <td class="text-end fw-bold"><?= rupiah($t['grand_total']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($transaksi)): ?><tr><td colspan="6" class="empty">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
