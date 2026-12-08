<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data contoh. Jalankan:  php spark db:seed PakaianSeeder
 * Akun awal: admin / admin123  (segera ganti setelah login pertama).
 */
class PakaianSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('barang')->countAllResults() > 0 || $this->db->table('users')->countAllResults() > 0) {
            echo "Data sudah ada, seeder dilewati.\n";

            return;
        }

        $this->db->table('users')->insert([
            'nama'     => 'Administrator',
            'username' => 'admin',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'role'     => 'admin',
        ]);

        $this->db->table('customer')->insertBatch([
            ['id_customer' => 1, 'nama_customer' => 'Daniel Ayomi',   'alamat' => 'Dok V',                 'hp' => '0821xxx'],
            ['id_customer' => 2, 'nama_customer' => 'Siti Rahma',     'alamat' => 'Jl. Ahmad Yani No. 12', 'hp' => '081234567801'],
            ['id_customer' => 3, 'nama_customer' => 'Yohanis Wenda',  'alamat' => 'Entrop',                'hp' => '081344556602'],
            ['id_customer' => 4, 'nama_customer' => 'Maria Kogoya',   'alamat' => 'Abepura',               'hp' => '085244778803'],
            ['id_customer' => 5, 'nama_customer' => 'Rizky Pratama',  'alamat' => 'Hamadi',                'hp' => '082199001104'],
            ['id_customer' => 6, 'nama_customer' => 'Natalia Tabuni', 'alamat' => 'Waena',                 'hp' => '081255667705'],
        ]);

        // foto = nama file di public/uploads/barang (taruh foto hasil generate di sana; bila belum ada, tampil ikon)
        $this->db->table('barang')->insertBatch([
            ['id_barang' => 1, 'nama_barang' => 'Atasan Wanita',        'kategori' => 'Atasan',  'ukuran' => 'S, M, L',      'warna' => 'Dusty Pink',   'harga' => 150000, 'diskon' => 0,  'harga_beli' => 90000, 'stok' => 40, 'foto' => 'atasan-wanita.jpg'],
            ['id_barang' => 2, 'nama_barang' => 'Celana Panjang Denim', 'kategori' => 'Bawahan', 'ukuran' => '28 - 34',      'warna' => 'Indigo',       'harga' => 200000, 'diskon' => 0,  'harga_beli' => 120000, 'stok' => 35, 'foto' => 'celana-denim.jpg'],
            ['id_barang' => 3, 'nama_barang' => 'Blouse Lengan Pendek', 'kategori' => 'Atasan',  'ukuran' => 'S, M, L',      'warna' => 'Ivory',        'harga' => 120000, 'diskon' => 0,  'harga_beli' => 70000, 'stok' => 30, 'foto' => 'blouse-lengan-pendek.jpg'],
            ['id_barang' => 4, 'nama_barang' => 'Rok Panjang Hitam',    'kategori' => 'Bawahan', 'ukuran' => 'All Size',     'warna' => 'Hitam',        'harga' => 100000, 'diskon' => 0,  'harga_beli' => 55000, 'stok' => 25, 'foto' => 'rok-panjang-hitam.jpg'],
            ['id_barang' => 5, 'nama_barang' => 'Kemeja Flanel Pria',   'kategori' => 'Atasan',  'ukuran' => 'M, L, XL',     'warna' => 'Merah Navy',   'harga' => 175000, 'diskon' => 10, 'harga_beli' => 100000, 'stok' => 30, 'foto' => 'kemeja-flanel-pria.jpg'],
            ['id_barang' => 6, 'nama_barang' => 'Kaos Polos Oversize',  'kategori' => 'Atasan',  'ukuran' => 'All Size',     'warna' => 'Off White',    'harga' => 85000,  'diskon' => 0,  'harga_beli' => 45000, 'stok' => 60, 'foto' => 'kaos-polos-oversize.jpg'],
            ['id_barang' => 7, 'nama_barang' => 'Jaket Hoodie Fleece',  'kategori' => 'Outer',   'ukuran' => 'M, L, XL',     'warna' => 'Charcoal',     'harga' => 250000, 'diskon' => 15, 'harga_beli' => 150000, 'stok' => 4,  'foto' => 'jaket-hoodie-fleece.jpg'],
            ['id_barang' => 8, 'nama_barang' => 'Gamis Modern Premium', 'kategori' => 'Gamis',   'ukuran' => 'S, M, L, XL',  'warna' => 'Sage Green',   'harga' => 320000, 'diskon' => 5,  'harga_beli' => 190000, 'stok' => 15, 'foto' => 'gamis-modern-premium.jpg'],
        ]);

        // nomor = urutan/bulan transaksi. Total = harga_satuan x (1 - diskon/100) x jumlah
        $trx = [
            ['0001/05', '2021-05-20', 1, 'tunai',    'lunas'],
            ['0002/04', '2026-04-11', 2, 'transfer', 'lunas'],
            ['0003/05', '2026-05-23', 3, 'qris',     'lunas'],
            ['0004/06', '2026-06-08', 4, 'tunai',    'lunas'],
            ['0005/07', '2026-07-15', 5, 'transfer', 'lunas'],
            ['0006/08', '2026-08-19', 6, 'debit',    'lunas'],
            ['0007/09', '2026-09-05', 2, 'tunai',    'lunas'],
            ['0008/10', '2026-10-02', 3, 'transfer', 'belum'],
        ];
        $this->db->table('transaksi')->insertBatch(array_map(static fn ($t) => [
            'nomor' => $t[0], 'tanggal' => $t[1], 'id_customer' => $t[2], 'id_user' => 1,
            'status' => 'selesai', 'metode_bayar' => $t[3], 'status_bayar' => $t[4],
        ], $trx));

        // [nomor, id_barang, jumlah, harga_satuan, diskon]
        $detail = [
            ['0001/05', 1, 1, 150000, 0], ['0001/05', 2, 2, 200000, 0], ['0001/05', 3, 4, 120000, 0], ['0001/05', 4, 3, 100000, 0],
            ['0002/04', 5, 2, 175000, 10], ['0002/04', 6, 3, 85000, 0],
            ['0003/05', 7, 1, 250000, 15], ['0003/05', 2, 1, 200000, 0],
            ['0004/06', 1, 2, 150000, 0], ['0004/06', 3, 2, 120000, 0], ['0004/06', 6, 1, 85000, 0],
            ['0005/07', 8, 1, 320000, 5], ['0005/07', 4, 2, 100000, 0],
            ['0006/08', 5, 1, 175000, 10], ['0006/08', 7, 2, 250000, 15],
            ['0007/09', 6, 4, 85000, 0], ['0007/09', 1, 1, 150000, 0],
            ['0008/10', 2, 2, 200000, 0], ['0008/10', 8, 2, 320000, 5],
        ];
        $modal = [1 => 90000, 2 => 120000, 3 => 70000, 4 => 55000, 5 => 100000, 6 => 45000, 7 => 150000, 8 => 190000];   // modal per unit saat terjual
        $this->db->table('detail_transaksi')->insertBatch(array_map(static fn ($d) => [
            'nomor' => $d[0], 'id_barang' => $d[1], 'jumlah' => $d[2], 'harga_satuan' => $d[3], 'diskon' => $d[4],
            'harga_beli' => $modal[$d[1]], 'total' => hitung_total($d[3], $d[4], $d[2]),
        ], $detail));

        // supplier & contoh stok masuk (stok barang di atas sudah angka terkini, jadi tidak ditambah lagi di sini)
        $this->db->table('supplier')->insertBatch([
            ['id_supplier' => 1, 'nama_supplier' => 'CV Sandang Jaya',   'alamat' => 'Jl. Pasar Baru No. 8', 'hp' => '081211223301'],
            ['id_supplier' => 2, 'nama_supplier' => 'UD Mode Nusantara', 'alamat' => 'Pasar Youtefa',        'hp' => '081355667702'],
            ['id_supplier' => 3, 'nama_supplier' => 'Konveksi Cahaya',   'alamat' => 'Waena',                'hp' => '085277889903'],
        ]);
        $this->db->table('pembelian')->insertBatch([
            ['id_pembelian' => 1, 'tanggal' => '2026-09-01', 'id_supplier' => 1, 'id_user' => 1, 'no_faktur' => 'INV-0901',   'status' => 'selesai'],
            ['id_pembelian' => 2, 'tanggal' => '2026-10-05', 'id_supplier' => 2, 'id_user' => 1, 'no_faktur' => 'MN/10/021', 'status' => 'selesai'],
        ]);
        $this->db->table('detail_pembelian')->insertBatch([
            ['id_pembelian' => 1, 'id_barang' => 1, 'jumlah' => 20, 'harga_beli' => 90000,  'total' => 1800000],
            ['id_pembelian' => 1, 'id_barang' => 6, 'jumlah' => 30, 'harga_beli' => 45000,  'total' => 1350000],
            ['id_pembelian' => 2, 'id_barang' => 8, 'jumlah' => 10, 'harga_beli' => 190000, 'total' => 1900000],
            ['id_pembelian' => 2, 'id_barang' => 7, 'jumlah' => 10, 'harga_beli' => 150000, 'total' => 1500000],
        ]);
    }
}
