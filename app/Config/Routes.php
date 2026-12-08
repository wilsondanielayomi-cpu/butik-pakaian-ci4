<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Peran: 'admin' = semua fitur, 'kasir' = transaksi + customer + lihat barang.
 * Rute bertanda ['filter' => 'role:admin'] hanya boleh diakses admin.
 */
$admin = ['filter' => 'role:admin'];

// Autentikasi
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::attempt');
$routes->match(['get', 'post'], 'logout', 'Auth::logout');

// Dashboard
$routes->get('/', 'Home::index');

// Akun sendiri (ganti password)
$routes->get('akun/password', 'Akun::password');
$routes->post('akun/password', 'Akun::simpanPassword');

// Customer
$routes->group('customer', static function ($routes) use ($admin) {
    $routes->get('/', 'Customer::index');
    $routes->get('create', 'Customer::create');
    $routes->post('store', 'Customer::store');
    $routes->get('edit/(:num)', 'Customer::edit/$1');
    $routes->post('update/(:num)', 'Customer::update/$1');
    $routes->post('delete/(:num)', 'Customer::delete/$1', $admin);
});

// Barang (kasir hanya boleh melihat)
$routes->group('barang', static function ($routes) use ($admin) {
    $routes->get('/', 'Barang::index');
    $routes->get('create', 'Barang::create', $admin);
    $routes->post('store', 'Barang::store', $admin);
    $routes->get('edit/(:num)', 'Barang::edit/$1', $admin);
    $routes->post('update/(:num)', 'Barang::update/$1', $admin);
    $routes->post('delete/(:num)', 'Barang::delete/$1', $admin);
});

// Transaksi (nomor transaksi mengandung "/", jadi pakai (:any))
$routes->group('transaksi', static function ($routes) use ($admin) {
    $routes->get('/', 'Transaksi::index');
    $routes->get('create', 'Transaksi::create');
    $routes->post('store', 'Transaksi::store');
    $routes->get('detail/(:any)', 'Transaksi::detail/$1');
    $routes->get('cetak/(:any)', 'Transaksi::cetak/$1');
    $routes->get('edit/(:any)', 'Transaksi::edit/$1');
    $routes->post('update/(:any)', 'Transaksi::update/$1');
    $routes->post('lunas/(:any)', 'Transaksi::lunas/$1');
    $routes->post('batal/(:any)', 'Transaksi::batal/$1', $admin);
    $routes->post('delete/(:any)', 'Transaksi::delete/$1', $admin);
});

// Supplier & Stok Masuk (admin)
$routes->group('supplier', $admin, static function ($routes) {
    $routes->get('/', 'Supplier::index');
    $routes->get('create', 'Supplier::create');
    $routes->post('store', 'Supplier::store');
    $routes->get('edit/(:num)', 'Supplier::edit/$1');
    $routes->post('update/(:num)', 'Supplier::update/$1');
    $routes->post('delete/(:num)', 'Supplier::delete/$1');
});
$routes->group('pembelian', $admin, static function ($routes) {
    $routes->get('/', 'Pembelian::index');
    $routes->get('create', 'Pembelian::create');
    $routes->post('store', 'Pembelian::store');
    $routes->get('detail/(:num)', 'Pembelian::detail/$1');
    $routes->post('batal/(:num)', 'Pembelian::batal/$1');
    $routes->post('delete/(:num)', 'Pembelian::delete/$1');
});

// Laporan (admin)
$routes->get('laporan', 'Laporan::index', $admin);
$routes->get('laporan/csv', 'Laporan::csv', $admin);

// Manajemen pengguna (admin)
$routes->group('pengguna', $admin, static function ($routes) {
    $routes->get('/', 'Pengguna::index');
    $routes->get('create', 'Pengguna::create');
    $routes->post('store', 'Pengguna::store');
    $routes->get('edit/(:num)', 'Pengguna::edit/$1');
    $routes->post('update/(:num)', 'Pengguna::update/$1');
    $routes->post('delete/(:num)', 'Pengguna::delete/$1');
});
