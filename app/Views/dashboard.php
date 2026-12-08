<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="hero mb-4">
    <div>
        <span class="hero-tag"><i class="bi bi-lightning-charge-fill"></i> Ringkasan Toko</span>
        <h2>Halo, <?= esc(explode(' ', session('nama') ?? 'Admin')[0]) ?>! 👋</h2>
        <p>Pantau penjualan, customer, dan stok katalog pakaian Anda dalam satu tampilan.</p>
    </div>
    <a href="<?= site_url('transaksi/create') ?>" class="btn btn-light btn-lg fw-semibold hero-btn">
        <i class="bi bi-plus-circle-fill me-2"></i>Buat Transaksi
    </a>
</div>

<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['Total Omzet',  rupiah($omzet),       'bi-cash-stack',    'g-violet'],
        ['Transaksi',    $totalTransaksi,      'bi-receipt',       'g-pink'],
        ['Customer',     $totalCustomer,       'bi-people-fill',   'g-blue'],
        ['Jenis Barang', $totalBarang,         'bi-bag-heart-fill','g-orange'],
    ];
    foreach ($stats as [$label, $nilai, $icon, $grad]): ?>
        <div class="col-6 col-xl-3">
            <div class="card-x stat">
                <div class="stat-icon <?= $grad ?>"><i class="bi <?= $icon ?>"></i></div>
                <div>
                    <div class="stat-label"><?= $label ?></div>
                    <div class="stat-value"><?= $nilai ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card-x h-100">
            <div class="card-head"><h5>Omzet per Bulan</h5><span class="chip">6 bulan terakhir</span></div>
            <div class="chart-wrap"><canvas id="chartOmzet"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-x h-100">
            <div class="card-head"><h5>Barang Terlaris</h5><span class="chip">unit</span></div>
            <div class="chart-wrap"><canvas id="chartTerlaris"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card-x h-100">
            <div class="card-head">
                <h5><i class="bi bi-box-seam-fill me-2 text-warning"></i>Stok Menipis</h5>
                <span class="chip">≤ <?= (int) $batasStok ?> unit</span>
            </div>
            <?php if (empty($stokMenipis)): ?>
                <div class="empty py-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Semua stok aman.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach ($stokMenipis as $b): ?>
                        <li>
                            <span><?= esc($b['nama_barang']) ?></span>
                            <span class="chip <?= (int) $b['stok'] === 0 ? 'chip-out' : 'chip-hot' ?>"><?= (int) $b['stok'] === 0 ? 'Habis' : (int) $b['stok'] . ' unit' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (is_admin()): ?><a href="<?= site_url('pembelian/create') ?>" class="link-x d-inline-block mt-2">Catat stok masuk <i class="bi bi-arrow-right"></i></a><?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-x h-100">
            <div class="card-head">
                <h5><i class="bi bi-hourglass-split me-2 text-danger"></i>Belum Lunas</h5>
                <span class="chip"><?= (int) $belumLunas['jml'] ?> transaksi</span>
            </div>
            <div class="stat-value mb-1"><?= rupiah($belumLunas['nominal']) ?></div>
            <small class="text-secondary d-block mb-2">Total tagihan yang belum dibayar customer.</small>
            <a href="<?= site_url('transaksi?bayar=belum&status=selesai') ?>" class="link-x">Lihat daftar <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>

<div class="card-x">
    <div class="card-head">
        <h5>Transaksi Terbaru</h5>
        <a href="<?= site_url('transaksi') ?>" class="link-x">Lihat semua <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Customer</th><th class="text-center">Item</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php foreach ($terbaru as $t): ?>
                <tr class="row-link" data-href="<?= site_url('transaksi/detail/' . $t['nomor']) ?>">
                    <td><span class="badge-no"><?= esc($t['nomor']) ?></span></td>
                    <td><?= tgl_indo($t['tanggal'], true) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar av-<?= warna_avatar($t['nama_customer']) ?>"><?= esc(inisial($t['nama_customer'])) ?></span>
                            <?= esc($t['nama_customer']) ?>
                        </div>
                    </td>
                    <td class="text-center"><?= $t['jml_item'] ?></td>
                    <td class="text-end fw-bold"><?= rupiah($t['grand_total']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($terbaru)): ?>
                <tr><td colspan="5" class="empty">Belum ada transaksi.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script>
const bulanNama = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
const dataBulanan = <?= json_encode($bulanan) ?>;
const dataTerlaris = <?= json_encode($terlaris) ?>;
const css = getComputedStyle(document.documentElement);
const gridColor = 'rgba(148,163,184,.18)';
const textColor = '#94a3b8';

const ctx1 = document.getElementById('chartOmzet').getContext('2d');
const grad = ctx1.createLinearGradient(0, 0, 0, 300);
grad.addColorStop(0, 'rgba(99,102,241,.55)');
grad.addColorStop(1, 'rgba(139,92,246,.05)');

new Chart(ctx1, {
    type: 'line',
    data: {
        labels: dataBulanan.map(r => { const [y,m] = r.bulan.split('-'); return bulanNama[+m-1] + ' ' + y; }),
        datasets: [{
            label: 'Omzet',
            data: dataBulanan.map(r => +r.omzet),
            borderColor: '#6366f1', backgroundColor: grad, fill: true, tension: .4,
            borderWidth: 3, pointRadius: 5, pointBackgroundColor: '#fff', pointBorderColor: '#6366f1', pointBorderWidth: 3
        }]
    },
    options: {
        maintainAspectRatio: false,
        plugins: { legend: { display: false },
            tooltip: { callbacks: { label: c => 'Rp ' + c.parsed.y.toLocaleString('id-ID') } } },
        scales: {
            x: { grid: { display: false }, ticks: { color: textColor } },
            y: { beginAtZero: true, grid: { color: gridColor }, border: { display: false },
                 ticks: { color: textColor, callback: v => v >= 1e6 ? (v/1e6) + ' jt' : (v/1e3) + ' rb' } }
        }
    }
});

new Chart(document.getElementById('chartTerlaris'), {
    type: 'doughnut',
    data: {
        labels: dataTerlaris.map(r => r.nama_barang),
        datasets: [{
            data: dataTerlaris.map(r => +r.qty),
            backgroundColor: ['#6366f1','#ec4899','#06b6d4','#f59e0b','#10b981'],
            borderWidth: 0, hoverOffset: 8
        }]
    },
    options: {
        maintainAspectRatio: false, cutout: '68%',
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, color: textColor, padding: 14 } } }
    }
});
</script>
<?= $this->endSection() ?>
