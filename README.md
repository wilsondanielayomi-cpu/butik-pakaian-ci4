# 👗 Butik Pakaian — CodeIgniter 4 + MariaDB

Aplikasi web manajemen toko pakaian (topik **db_pakaian**, basis data ternormalisasi hingga **3NF**).
Mencakup login berbasis peran, pengelolaan barang dan stok, customer, supplier, transaksi penjualan,
pembelian (stok masuk), laporan laba/rugi, dashboard, dan nota cetak.

> Tugas Mata Kuliah **Pemrograman Web II** — Kelas 3TPWB

## Fitur

| Modul | Keterangan |
|---|---|
| **Login & peran** | Dua peran: `admin` dan `kasir`. Akses halaman dibatasi lewat filter peran. |
| **Dashboard** | Kartu statistik, grafik omzet bulanan, barang terlaris, transaksi terbaru, peringatan stok menipis. |
| **Barang** | CRUD dengan kategori, ukuran, warna, harga jual, diskon, harga beli, stok, dan foto produk. |
| **Customer** | CRUD customer dengan pencarian cepat. |
| **Supplier** | CRUD supplier (khusus admin). |
| **Transaksi** | Banyak barang per nota, subtotal dan grand total real-time, nomor otomatis, metode bayar (tunai/transfer/QRIS/debit), status lunas/belum, edit, batal (dengan alasan), cetak nota. |
| **Pembelian** | Mencatat stok masuk dari supplier; harga beli dihitung rata-rata tertimbang (khusus admin). |
| **Laporan** | Laporan per periode, ekspor **CSV**, dan cetak/simpan PDF (khusus admin). |
| **Pengguna** | Kelola akun admin/kasir dan ganti password (khusus admin). |

Keamanan dan kualitas: CSRF aktif, validasi form, password di-hash, harga dan total dihitung di server
(bukan dari input form), serta data yang masih dipakai relasi tidak bisa dihapus.
Tema terang/gelap dan tampilan responsif untuk HP. Seluruh aset (Bootstrap, ikon, font, Chart.js)
tersimpan lokal sehingga **tidak butuh internet** saat dijalankan.

## Kebutuhan

- PHP **8.1+** dengan ekstensi `intl`, `mbstring`, `mysqli` (sudah ada di XAMPP/Laragon)
- [Composer](https://getcomposer.org/)
- MariaDB / MySQL (mis. dari XAMPP atau Laragon) dan HeidiSQL atau phpMyAdmin

## Cara menjalankan

```bash
# 1. Unduh proyek
git clone https://github.com/wilsondanielayomi-cpu/butik-pakaian-ci4.git
cd butik-pakaian-ci4

# 2. Pasang dependensi (folder vendor/ tidak disertakan di repository)
composer install
```

**3. Siapkan file `.env`**

Salin file contoh `env` menjadi `.env`:

```bash
# Windows (CMD)
copy env .env
# Linux / macOS
cp env .env
```

Buka `.env`, hapus tanda `#` di depan baris berikut, lalu sesuaikan dengan MariaDB Anda:

```ini
database.default.hostname = localhost
database.default.database = db_pakaian
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port     = 3306
```

**4. Buat database dan isi data contoh** (pilih salah satu)

```bash
# A. Lewat file SQL (paling mudah)
#    HeidiSQL : File > Run SQL file... > pilih database/db_pakaian.sql
#    atau CLI : mariadb -u root -p < database/db_pakaian.sql

# B. Lewat migration + seeder (buat dulu database kosong bernama db_pakaian)
php spark migrate
php spark db:seed PakaianSeeder
```

> ⚠️ `database/db_pakaian.sql` menghapus dan membuat ulang semua tabel (`DROP TABLE`).
> Jika sudah punya data lama, pakai `database/upgrade_dari_versi_lama.sql`.

**5. Jalankan server**

```bash
php spark serve
```

Buka **http://localhost:8080** lalu login.

> Jika memakai Apache/XAMPP, arahkan DocumentRoot ke folder `public/` dan isi `app.baseURL` di `.env`.

## Akun login contoh

| Username | Password | Peran |
|---|---|---|
| `admin` | `admin123` | admin |

Segera ganti password setelah login pertama (klik nama pengguna di pojok kanan atas).
Akun kasir dibuat oleh admin lewat menu **Pengguna**.

## Hak akses peran

| Fitur | Admin | Kasir |
|---|:---:|:---:|
| Dashboard, buat/edit/cetak transaksi, tandai lunas | ✔ | ✔ |
| Customer: lihat, tambah, ubah | ✔ | ✔ |
| Barang: lihat | ✔ | ✔ |
| Barang: tambah/ubah/hapus, Customer: hapus | ✔ | ✘ |
| Batalkan/hapus transaksi | ✔ | ✘ |
| Supplier, Pembelian, Laporan, Pengguna | ✔ | ✘ |

## Struktur database

```
customer (1) ──< transaksi (1) ──< detail_transaksi >── (1) barang
                     │                                       │
                  users (kasir)                  detail_pembelian >──(1) pembelian >── (1) supplier
```

| Tabel | Isi utama |
|---|---|
| `users` | id_user, nama, username, password (hash), role (admin/kasir) |
| `customer` | id_customer, nama_customer, alamat, hp |
| `barang` | id_barang, nama_barang, kategori, ukuran, warna, harga, diskon, harga_beli, stok, foto |
| `transaksi` | nomor (PK), tanggal, id_customer, id_user, status, metode_bayar, status_bayar, catatan |
| `detail_transaksi` | id_detail, nomor, id_barang, jumlah, harga/diskon tersimpan, total |
| `supplier` | data pemasok barang |
| `pembelian` | id_pembelian, tanggal, id_supplier, id_user, no_faktur, status |
| `detail_pembelian` | rincian barang yang dibeli per faktur |

Harga dan diskon disimpan di tiap baris transaksi (*snapshot*), jadi mengubah harga barang tidak mengubah nota lama.
Total dihitung di server: `total = harga × (1 − diskon/100) × jumlah`.

## Struktur folder penting

```
app/Config/Routes.php      daftar route dan pembatasan peran
app/Config/Toko.php        nama toko, alamat, telepon, batas stok menipis
app/Controllers/           Auth, Akun, Home, Customer, Barang, Supplier,
                           Transaksi, Pembelian, Laporan, Pengguna
app/Filters/               AuthFilter (wajib login), RoleFilter (batas peran)
app/Libraries/             TransaksiService, PembelianService (logika stok & harga)
app/Models/                model tiap tabel
app/Database/              Migrations dan Seeds
app/Views/                 tampilan (layout, dashboard, dan tiap modul)
database/                  db_pakaian.sql, upgrade_dari_versi_lama.sql
public/assets/             CSS, JS, dan pustaka lokal (Bootstrap, Chart.js, dll.)
tests/                     tes otomatis PHPUnit
```

## Tes otomatis

```bash
# Buat database db_pakaian_test sekali saja, lalu:
php vendor/bin/phpunit
```

Tes mencakup perhitungan harga, stok, pembatalan, edit transaksi, snapshot harga,
rata-rata harga beli, dan pembatasan akses peran. Butuh ekstensi PHP `dom`/`xml`.

## Catatan

- Stok dihitung **per barang**, bukan per ukuran/warna. Jika tiap ukuran punya stok sendiri, buat barang terpisah (mis. "Kaos Polos — L").
- Ekspor laporan berupa **CSV** (bisa dibuka di Excel), bukan `.xlsx`.
- Foto produk contoh tidak disertakan di repository. Unggah lewat form Barang (JPG/PNG/WEBP, maks. 2 MB).
- Panduan lebih rinci (termasuk pengaturan produksi) ada di [`PANDUAN.md`](PANDUAN.md).
- File `.env` (berisi password database) sengaja **tidak** disertakan di repository.
