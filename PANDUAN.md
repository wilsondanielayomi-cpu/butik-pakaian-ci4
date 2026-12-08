# db_pakaian — Panduan Singkat

Aplikasi toko pakaian (CodeIgniter 4 + MariaDB): katalog barang dengan stok & foto, customer, transaksi
(edit, batal, nota cetak), laporan, dan manajemen pengguna dengan peran **admin** dan **kasir**.

## 1. Pemasangan

Pilih **salah satu**:

**A. Pasang baru (belum punya data)**
1. HeidiSQL → *File → Run SQL file…* → pilih `database/db_pakaian.sql`.
   *(Atau lewat terminal: `php spark migrate` lalu `php spark db:seed PakaianSeeder`.)*
2. Cek `.env`: `database.default.*` (hostname, username, password) sudah sesuai.

**B. Sudah punya database `db_pakaian` berisi data**
1. **Backup dulu** (HeidiSQL → Export).
2. Jalankan `database/upgrade_dari_versi_lama.sql`. Data lama tidak dihapus dan skrip aman dijalankan ulang.
3. Barang lama diberi **stok awal 100** → buka menu *Barang* dan sesuaikan dengan stok sebenarnya.
4. Pengguna lama otomatis menjadi **admin**.

Lalu jalankan: `php spark serve` dan buka <http://localhost:8080> .
Akun awal (pasang baru): **admin / admin123** — segera ganti lewat klik nama Anda di pojok kanan atas.

## 2. Peran

| | Admin | Kasir |
|---|:---:|:---:|
| Dashboard, Transaksi (buat/edit/cetak/tandai lunas), Customer (tambah/edit) | ✔ | ✔ |
| Lihat Barang | ✔ | ✔ |
| Tambah/edit/hapus Barang, hapus Customer | ✔ | ✘ |
| Batalkan / hapus transaksi | ✔ | ✘ |
| Laporan, Pengguna | ✔ | ✘ |

## 3. Cara kerja fitur penting

- **Stok**: berkurang otomatis saat transaksi disimpan, dikembalikan saat transaksi dibatalkan, dan disesuaikan saat transaksi diedit. Transaksi ditolak bila stok tidak cukup.
- **Harga tersimpan di transaksi (snapshot)**: mengubah harga/diskon barang tidak mengubah nota lama.
- **Batal vs hapus**: transaksi dibatalkan (alasan wajib) → tetap tercatat sebagai riwayat, stok kembali, tidak dihitung omzet. Hanya transaksi yang sudah batal yang boleh dihapus permanen.
- **Nomor transaksi**: `urutan/bulan`, bulan mengikuti *tanggal transaksi* (contoh `0009/10`).
- **Nota**: Transaksi → ikon printer → *Cetak / Simpan PDF* (pakai fitur cetak browser).
- **Laporan**: pilih periode; ekspor **CSV** (langsung terbuka di Excel) atau cetak/simpan PDF.
- **Foto produk**: unggah di form Barang (JPG/PNG/WEBP, maks. 2 MB), atau salin file ke `public/uploads/barang/` (lihat `README.txt` di sana).
- **Offline**: Bootstrap, ikon, font, dan Chart.js sudah lokal di `public/assets/vendor` — tidak butuh internet.

## 4. Pengaturan toko
Edit `app/Config/Toko.php`: nama, alamat, telepon (tampil di nota), batas stok menipis, jumlah baris per halaman.

## 5. Tes otomatis
```
CREATE DATABASE db_pakaian_test;        -- sekali saja (di HeidiSQL)
php vendor/bin/phpunit
```
Butuh ekstensi PHP `dom`/`xml`. Tes mencakup perhitungan harga, stok, batal, edit, snapshot harga, dan pembatasan peran.

## 6. Sebelum dipakai sungguhan (produksi)
1. `.env` → `CI_ENVIRONMENT = production` (menyembunyikan pesan error teknis).
2. Jangan pakai `root` tanpa password. Buat user khusus, lalu isi di `.env`:
   ```sql
   CREATE USER 'butik'@'localhost' IDENTIFIED BY 'PASSWORD_KUAT';
   GRANT SELECT, INSERT, UPDATE, DELETE ON db_pakaian.* TO 'butik'@'localhost';
   ```
3. Ganti password admin, pakai HTTPS, dan jadwalkan backup database rutin.
4. Jangan bagikan file `.env`.

## 7. Batasan yang perlu diketahui
- Stok dihitung **per barang**, bukan per ukuran/warna. Bila ukuran punya stok sendiri-sendiri, buat barang terpisah (mis. "Kaos Polos — L").
- "Excel" berupa **CSV** (angka dibulatkan ke rupiah), bukan file `.xlsx`.
- Belum ada: retur/refund parsial, pembayaran cicilan, banyak cabang toko.
