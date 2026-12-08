<?php
$role = session('role') ?? 'kasir';
$toko = config('Toko');
// [label, ikon, url, peran yang boleh melihat]
$menu = [
    'dashboard' => ['Dashboard', 'bi-grid-1x2-fill',   '/',          ['admin', 'kasir']],
    'transaksi' => ['Transaksi', 'bi-receipt-cutoff',  '/transaksi', ['admin', 'kasir']],
    'customer'  => ['Customer',  'bi-people-fill',     '/customer',  ['admin', 'kasir']],
    'barang'    => ['Barang',    'bi-bag-heart-fill',  '/barang',    ['admin', 'kasir']],
    'pembelian' => ['Stok Masuk', 'bi-box-arrow-in-down', '/pembelian', ['admin']],
    'supplier'  => ['Supplier',  'bi-truck',           '/supplier',  ['admin']],
    'laporan'   => ['Laporan',   'bi-bar-chart-line-fill', '/laporan',   ['admin']],
    'pengguna'  => ['Pengguna',  'bi-person-gear',     '/pengguna',  ['admin']],
];
$errors = session()->getFlashdata('errors') ?? [];
$namaUser = session('nama') ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? $toko->nama) ?> · <?= esc($toko->nama) ?></title>
    <script>document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');</script>
    <link href="<?= base_url('assets/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a href="<?= site_url('/') ?>" class="brand">
            <span class="brand-icon"><i class="bi bi-handbag-fill"></i></span>
            <span><strong><?= esc($toko->nama) ?></strong><small>db_pakaian</small></span>
        </a>
        <div class="nav-label">Menu</div>
        <nav class="nav flex-column">
            <?php foreach ($menu as $key => [$label, $icon, $url, $boleh]): ?>
                <?php if (! in_array($role, $boleh, true)) { continue; } ?>
                <a class="nav-link-x <?= ($active ?? '') === $key ? 'active' : '' ?>" href="<?= site_url($url) ?>">
                    <i class="bi <?= $icon ?>"></i><span><?= $label ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-card">
            <i class="bi bi-stars"></i>
            <strong>Kasir cepat</strong>
            <small>Catat penjualan, stok berkurang otomatis</small>
            <a href="<?= site_url('transaksi/create') ?>" class="btn btn-light btn-sm w-100 mt-2 fw-semibold">
                <i class="bi bi-plus-lg me-1"></i>Transaksi Baru
            </a>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="backdrop"></div>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn d-lg-none" id="menuToggle" aria-label="Menu"><i class="bi bi-list"></i></button>
            <div>
                <h1 class="page-title"><?= esc($title ?? '') ?></h1>
                <div class="page-sub"><i class="bi bi-calendar3 me-1"></i><?= tgl_indo(date('Y-m-d')) ?></div>
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <button class="icon-btn" id="themeToggle" aria-label="Ganti tema"><i class="bi bi-moon-stars-fill"></i></button>
                <a href="<?= site_url('akun/password') ?>" class="user-chip text-decoration-none" title="Ganti password">
                    <span class="avatar av-<?= warna_avatar($namaUser) ?>"><?= esc(inisial($namaUser)) ?></span>
                    <span class="d-none d-md-inline lh-sm">
                        <?= esc($namaUser) ?><br><small class="text-secondary fw-semibold"><?= $role === 'admin' ? 'Admin' : 'Kasir' ?></small>
                    </span>
                </a>
                <form method="post" action="<?= site_url('logout') ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar"><i class="bi bi-box-arrow-right"></i></button>
                </form>
            </div>
        </header>

        <main class="content">
            <?php if (session('default_pw')): ?>
                <div class="alert alert-x alert-warning-x alert-persist">
                    <i class="bi bi-shield-exclamation"></i>
                    <span>Anda masih memakai password bawaan. <a href="<?= site_url('akun/password') ?>" class="fw-bold">Ganti sekarang</a> demi keamanan.</span>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-x alert-success-x"><i class="bi bi-check-circle-fill"></i><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-x alert-danger-x"><i class="bi bi-exclamation-triangle-fill"></i><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>
            <?php if (! empty($errors)): ?>
                <div class="alert alert-x alert-danger-x align-items-start">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </main>
        <footer class="footer">© <?= date('Y') ?> <?= esc($toko->nama) ?> · CodeIgniter <?= \CodeIgniter\CodeIgniter::CI_VERSION ?> · PHP <?= PHP_VERSION ?></footer>
    </div>
</div>

<!-- Modal konfirmasi hapus (dipakai semua halaman) -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content modal-x text-center">
            <div class="modal-body p-4">
                <div class="confirm-icon"><i class="bi bi-trash3-fill"></i></div>
                <h5 class="fw-bold mb-1">Hapus data?</h5>
                <p class="text-secondary small mb-4" id="confirmText">Data yang dihapus tidak dapat dikembalikan.</p>
                <form method="post" id="confirmForm" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <button type="button" class="btn btn-soft flex-fill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger flex-fill">Ya, hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
