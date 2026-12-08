# 👗 Butik Pakaian — CodeIgniter 4 + MariaDB

Aplikasi web untuk topik **db_pakaian** (hasil normalisasi 1NF → 3NF):
CRUD **Customer**, CRUD **Barang**, serta **Transaksi** (header + detail) lengkap dengan dashboard, grafik, nota cetak, dan mode gelap.

## Kebutuhan
- PHP **8.1+** dengan ekstensi `intl`, `mbstring`, `mysqli` (default di XAMPP/Laragon)
- Composer
- MariaDB / MySQL (mis. dari XAMPP atau HeidiSQL)
- Koneksi internet (Bootstrap, ikon, font, dan Chart.js dimuat dari CDN)

## Cara menjalankan
```bash
# 1. Masuk ke folder proyek lalu pasang CodeIgniter 4
composer install

# 2. Buat database + isi data contoh
#    HeidiSQL  : File > Run SQL file... > pilih database/db_pakaian.sql
#    atau CLI  : mariadb -u root -p < database/db_pakaian.sql

# 3. Cek koneksi di file .env (username/password MariaDB Anda)

# 4. Jalankan server
php spark serve
```
Buka **http://localhost:8080**

> Jika memakai Apache/XAMPP, arahkan DocumentRoot ke folder `public/`
> dan ubah `app.baseURL` di `.env`.

## Relasi database
```
customer (1) ──< transaksi (1) ──< detail_transaksi >── (1) barang
 id_customer       nomor (PK)        id_detail (PK)        id_barang
                   id_customer (FK)  nomor (FK, CASCADE)
                                     id_barang (FK)
```
| Tabel | Kolom |
|---|---|
| customer | id_customer, nama_customer, alamat, hp |
| barang | id_barang, nama_barang, harga, diskon |
| transaksi | nomor, tanggal, id_customer |
| detail_transaksi | id_detail, nomor, id_barang, jumlah, total |

`total = harga × (1 − diskon/100) × jumlah` — dihitung di server, bukan dari input form.

## Struktur penting
```
app/Config/Routes.php          daftar route
app/Controllers/               Home, Customer, Barang, Transaksi
app/Models/                    CustomerModel, BarangModel, TransaksiModel, DetailTransaksiModel
app/Helpers/pakaian_helper.php rupiah(), tgl_indo(), inisial()
app/Views/                     layouts/main + dashboard, customer, barang, transaksi
public/assets/css/app.css      tema modern (light/dark)
public/assets/js/              app.js, transaksi.js (form dinamis)
database/db_pakaian.sql        skema + data contoh
```

## Fitur
- Dashboard: kartu statistik, grafik omzet bulanan, barang terlaris, transaksi terbaru, Stok menipis
- Customer & Barang: tambah, ubah, hapus, pencarian cepat
- Transaksi: banyak barang per nota, subtotal & grand total real-time, nomor otomatis, cetak nota
- Perlindungan: CSRF, validasi form, data yang masih dipakai relasi tidak bisa dihapus
- Tema terang/gelap (tersimpan di browser) & responsif untuk HP
