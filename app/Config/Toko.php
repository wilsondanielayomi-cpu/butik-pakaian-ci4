<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Pengaturan toko. Ubah nilainya sesuai toko Anda.
 */
class Toko extends BaseConfig
{
    public string $nama    = 'Butik Pakaian';
    public string $alamat  = '';   // contoh: 'Jl. Contoh No. 1, Jayapura'
    public string $telepon = '';   // contoh: '0812-3456-7890'

    /** Barang dengan stok <= angka ini dianggap "menipis". */
    public int $stokMenipis = 5;

    /** Jumlah baris per halaman pada daftar data. */
    public int $perPage = 10;
}
