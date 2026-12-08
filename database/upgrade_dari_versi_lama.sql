-- =====================================================================
--  UPGRADE db_pakaian: dari versi mana pun -> versi terbaru
--  Untuk Anda yang SUDAH punya database db_pakaian berisi data
--  (versi paling awal maupun versi sebelum fitur Stok Masuk/Supplier).
--  Data lama TIDAK dihapus. Aman dijalankan lebih dari sekali.
--  Cara: HeidiSQL > File > Run SQL file...
--
--  Yang dilakukan skrip ini:
--   * users      : tambah kolom role (pengguna lama dijadikan admin)
--   * barang     : tambah kategori, ukuran, warna, stok, foto
--                  (stok awal barang lama = 100 -> SESUAIKAN dengan stok asli!)
--   * transaksi  : tambah kasir, status (selesai/batal), metode & status bayar, catatan
--   * detail     : tambah harga_satuan & diskon (snapshot saat transaksi),
--                  diisi dari total lama sehingga rincian lama tetap cocok
--   * supplier, pembelian, detail_pembelian : tabel baru untuk fitur Stok Masuk
--   * barang.harga_beli & detail_transaksi.harga_beli : modal untuk laporan laba
--                  (BELUM terisi untuk data lama -> isi modal barang di menu Barang;
--                   penjualan lama tetap bermodal 0 sehingga labanya tampak penuh)
-- =====================================================================
USE db_pakaian;

-- ---------- 1. users ----------
CREATE TABLE IF NOT EXISTS users (
    id_user     INT          NOT NULL AUTO_INCREMENT,
    nama        VARCHAR(100) NOT NULL,
    username    VARCHAR(50)  NOT NULL,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('admin','kasir') NOT NULL DEFAULT 'kasir' AFTER password;

-- jika belum ada satu pun admin, semua pengguna lama dijadikan admin
UPDATE users SET role = 'admin'
WHERE (SELECT c FROM (SELECT COUNT(*) AS c FROM users WHERE role = 'admin') x) = 0;

-- jika tabel users masih kosong, buat akun awal  admin / admin123  (WAJIB diganti setelah login)
INSERT INTO users (nama, username, password, role)
SELECT 'Administrator', 'admin', '$2y$10$EaJJhEp71xCRntzGg6RmwuDIJXDwKUfZ0zr7mXkLl9cfYc0.x4V8u', 'admin'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users);

-- ---------- 2. barang ----------
ALTER TABLE barang
    ADD COLUMN IF NOT EXISTS kategori VARCHAR(50)  NULL AFTER nama_barang,
    ADD COLUMN IF NOT EXISTS ukuran   VARCHAR(50)  NULL AFTER kategori,
    ADD COLUMN IF NOT EXISTS warna    VARCHAR(50)  NULL AFTER ukuran,
    ADD COLUMN IF NOT EXISTS stok     INT NOT NULL DEFAULT 100 AFTER diskon,   -- barang lama diberi stok 100
    ADD COLUMN IF NOT EXISTS foto     VARCHAR(150) NULL AFTER stok;
ALTER TABLE barang ALTER COLUMN stok SET DEFAULT 0;                             -- barang baru: bawaan 0

-- isi kategori/ukuran/warna/foto untuk 8 barang contoh (hanya yang masih kosong)
UPDATE barang b JOIN (
    SELECT 'Atasan Wanita' n, 'Atasan' k, 'S, M, L' u, 'Dusty Pink' w, 'atasan-wanita.jpg' f
    UNION ALL SELECT 'Celana Panjang Denim', 'Bawahan', '28 - 34', 'Indigo', 'celana-denim.jpg'
    UNION ALL SELECT 'Blouse Lengan Pendek', 'Atasan', 'S, M, L', 'Ivory', 'blouse-lengan-pendek.jpg'
    UNION ALL SELECT 'Rok Panjang Hitam', 'Bawahan', 'All Size', 'Hitam', 'rok-panjang-hitam.jpg'
    UNION ALL SELECT 'Kemeja Flanel Pria', 'Atasan', 'M, L, XL', 'Merah Navy', 'kemeja-flanel-pria.jpg'
    UNION ALL SELECT 'Kaos Polos Oversize', 'Atasan', 'All Size', 'Off White', 'kaos-polos-oversize.jpg'
    UNION ALL SELECT 'Jaket Hoodie Fleece', 'Outer', 'M, L, XL', 'Charcoal', 'jaket-hoodie-fleece.jpg'
    UNION ALL SELECT 'Gamis Modern Premium', 'Gamis', 'S, M, L, XL', 'Sage Green', 'gamis-modern-premium.jpg'
) s ON s.n = b.nama_barang
SET b.kategori = s.k, b.ukuran = s.u, b.warna = s.w, b.foto = s.f
WHERE b.kategori IS NULL AND b.ukuran IS NULL AND b.warna IS NULL AND b.foto IS NULL;

-- ---------- 3. transaksi ----------
ALTER TABLE transaksi
    ADD COLUMN IF NOT EXISTS id_user         INT          NULL AFTER id_customer,
    ADD COLUMN IF NOT EXISTS status          ENUM('selesai','batal') NOT NULL DEFAULT 'selesai' AFTER id_user,
    ADD COLUMN IF NOT EXISTS metode_bayar    ENUM('tunai','transfer','qris','debit') NOT NULL DEFAULT 'tunai' AFTER status,
    ADD COLUMN IF NOT EXISTS status_bayar    ENUM('lunas','belum') NOT NULL DEFAULT 'lunas' AFTER metode_bayar,
    ADD COLUMN IF NOT EXISTS catatan         VARCHAR(200) NULL AFTER status_bayar,
    ADD COLUMN IF NOT EXISTS dibatalkan_pada DATETIME     NULL AFTER catatan,
    ADD COLUMN IF NOT EXISTS alasan_batal    VARCHAR(200) NULL AFTER dibatalkan_pada,
    ADD INDEX IF NOT EXISTS idx_transaksi_tanggal (tanggal),
    ADD INDEX IF NOT EXISTS idx_transaksi_status (status, status_bayar);

ALTER TABLE transaksi
    ADD FOREIGN KEY IF NOT EXISTS fk_transaksi_user (id_user)
        REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE SET NULL;

-- ---------- 4. detail_transaksi ----------
ALTER TABLE detail_transaksi
    ADD COLUMN IF NOT EXISTS harga_satuan DECIMAL(12,2) NULL AFTER jumlah,
    ADD COLUMN IF NOT EXISTS diskon       DECIMAL(5,2)  NOT NULL DEFAULT 0 AFTER harga_satuan;

-- isi snapshot dari data lama: diskon = diskon barang; harga_satuan dihitung mundur dari total
-- (sehingga harga x (1-diskon) x jumlah = total lama, walau harga barang sudah berubah)
UPDATE detail_transaksi d JOIN barang b ON b.id_barang = d.id_barang
SET d.diskon = b.diskon,
    d.harga_satuan = IF(b.diskon >= 100 OR d.jumlah = 0, b.harga, ROUND(d.total / d.jumlah / (1 - b.diskon / 100), 2))
WHERE d.harga_satuan IS NULL;

ALTER TABLE detail_transaksi MODIFY harga_satuan DECIMAL(12,2) NOT NULL;

-- ---------- 5. supplier, stok masuk, harga beli (modal) ----------
CREATE TABLE IF NOT EXISTS supplier (
    id_supplier    INT          NOT NULL AUTO_INCREMENT,
    nama_supplier  VARCHAR(100) NOT NULL,
    alamat         VARCHAR(150) NULL,
    hp             VARCHAR(20)  NULL,
    PRIMARY KEY (id_supplier)
) ENGINE=InnoDB;

ALTER TABLE barang           ADD COLUMN IF NOT EXISTS harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER diskon;
ALTER TABLE detail_transaksi ADD COLUMN IF NOT EXISTS harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER diskon;

CREATE TABLE IF NOT EXISTS pembelian (
    id_pembelian     INT          NOT NULL AUTO_INCREMENT,
    tanggal          DATE         NOT NULL,
    id_supplier      INT          NOT NULL,
    id_user          INT          NULL,
    no_faktur        VARCHAR(50)  NULL,
    catatan          VARCHAR(200) NULL,
    status           ENUM('selesai','batal') NOT NULL DEFAULT 'selesai',
    dibatalkan_pada  DATETIME     NULL,
    alasan_batal     VARCHAR(200) NULL,
    PRIMARY KEY (id_pembelian),
    KEY idx_pembelian_tanggal (tanggal),
    CONSTRAINT fk_pembelian_supplier FOREIGN KEY (id_supplier)
        REFERENCES supplier (id_supplier) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pembelian_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detail_pembelian (
    id_detail     INT           NOT NULL AUTO_INCREMENT,
    id_pembelian  INT           NOT NULL,
    id_barang     INT           NOT NULL,
    jumlah        INT           NOT NULL,
    harga_beli    DECIMAL(12,2) NOT NULL,
    total         DECIMAL(14,2) NOT NULL,
    PRIMARY KEY (id_detail),
    CONSTRAINT fk_dpembelian_pembelian FOREIGN KEY (id_pembelian)
        REFERENCES pembelian (id_pembelian) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_dpembelian_barang FOREIGN KEY (id_barang)
        REFERENCES barang (id_barang) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

SELECT 'Upgrade selesai.' AS status;
