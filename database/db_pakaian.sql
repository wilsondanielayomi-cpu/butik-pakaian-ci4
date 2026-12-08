-- =====================================================
--  db_pakaian  -  PASANG BARU (MariaDB)  |  3NF + stok, foto, kasir, status transaksi, supplier & stok masuk, modal/laba
--  Import lewat HeidiSQL: File > Run SQL file...
--
--  PERHATIAN: file ini MENGHAPUS & membuat ulang semua tabel (DROP TABLE).
--  Bila Anda sudah punya data, pakai  upgrade_dari_versi_lama.sql  saja.
--
--  Akun awal:  username admin  |  password admin123  (WAJIB diganti setelah login)
-- =====================================================

CREATE DATABASE IF NOT EXISTS db_pakaian
    CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_pakaian;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL AUTO_INCREMENT,
  `nama_barang` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `ukuran` varchar(50) DEFAULT NULL,
  `warna` varchar(50) DEFAULT NULL,
  `harga` decimal(12,2) NOT NULL,
  `diskon` decimal(5,2) NOT NULL DEFAULT 0.00,
  `harga_beli` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `foto` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id_barang`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `barang` DISABLE KEYS */;
INSERT INTO `barang` (`id_barang`, `nama_barang`, `kategori`, `ukuran`, `warna`, `harga`, `diskon`, `harga_beli`, `stok`, `foto`) VALUES (1,'Atasan Wanita','Atasan','S, M, L','Dusty Pink',150000.00,0.00,90000.00,40,'atasan-wanita.jpg');
INSERT INTO `barang` (`id_barang`, `nama_barang`, `kategori`, `ukuran`, `warna`, `harga`, `diskon`, `harga_beli`, `stok`, `foto`) VALUES (2,'Celana Panjang Denim','Bawahan','28 - 34','Indigo',200000.00,0.00,120000.00,35,'celana-denim.jpg');
INSERT INTO `barang` (`id_barang`, `nama_barang`, `kategori`, `ukuran`, `warna`, `harga`, `diskon`, `harga_beli`, `stok`, `foto`) VALUES (3,'Blouse Lengan Pendek','Atasan','S, M, L','Ivory',120000.00,0.00,70000.00,30,'blouse-lengan-pendek.jpg');
INSERT INTO `barang` (`id_barang`, `nama_barang`, `kategori`, `ukuran`, `warna`, `harga`, `diskon`, `harga_beli`, `stok`, `foto`) VALUES (4,'Rok Panjang Hitam','Bawahan','All Size','Hitam',100000.00,0.00,55000.00,25,'rok-panjang-hitam.jpg');
INSERT INTO `barang` (`id_barang`, `nama_barang`, `kategori`, `ukuran`, `warna`, `harga`, `diskon`, `harga_beli`, `stok`, `foto`) VALUES (5,'Kemeja Flanel Pria','Atasan','M, L, XL','Merah Navy',175000.00,10.00,100000.00,30,'kemeja-flanel-pria.jpg');
INSERT INTO `barang` (`id_barang`, `nama_barang`, `kategori`, `ukuran`, `warna`, `harga`, `diskon`, `harga_beli`, `stok`, `foto`) VALUES (6,'Kaos Polos Oversize','Atasan','All Size','Off White',85000.00,0.00,45000.00,60,'kaos-polos-oversize.jpg');
INSERT INTO `barang` (`id_barang`, `nama_barang`, `kategori`, `ukuran`, `warna`, `harga`, `diskon`, `harga_beli`, `stok`, `foto`) VALUES (7,'Jaket Hoodie Fleece','Outer','M, L, XL','Charcoal',250000.00,15.00,150000.00,4,'jaket-hoodie-fleece.jpg');
INSERT INTO `barang` (`id_barang`, `nama_barang`, `kategori`, `ukuran`, `warna`, `harga`, `diskon`, `harga_beli`, `stok`, `foto`) VALUES (8,'Gamis Modern Premium','Gamis','S, M, L, XL','Sage Green',320000.00,5.00,190000.00,15,'gamis-modern-premium.jpg');
/*!40000 ALTER TABLE `barang` ENABLE KEYS */;
DROP TABLE IF EXISTS `customer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer` (
  `id_customer` int(11) NOT NULL AUTO_INCREMENT,
  `nama_customer` varchar(100) NOT NULL,
  `alamat` varchar(150) DEFAULT NULL,
  `hp` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_customer`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `customer` DISABLE KEYS */;
INSERT INTO `customer` (`id_customer`, `nama_customer`, `alamat`, `hp`) VALUES (1,'Daniel Ayomi','Dok V','0821xxx');
INSERT INTO `customer` (`id_customer`, `nama_customer`, `alamat`, `hp`) VALUES (2,'Siti Rahma','Jl. Ahmad Yani No. 12','081234567801');
INSERT INTO `customer` (`id_customer`, `nama_customer`, `alamat`, `hp`) VALUES (3,'Yohanis Wenda','Entrop','081344556602');
INSERT INTO `customer` (`id_customer`, `nama_customer`, `alamat`, `hp`) VALUES (4,'Maria Kogoya','Abepura','085244778803');
INSERT INTO `customer` (`id_customer`, `nama_customer`, `alamat`, `hp`) VALUES (5,'Rizky Pratama','Hamadi','082199001104');
INSERT INTO `customer` (`id_customer`, `nama_customer`, `alamat`, `hp`) VALUES (6,'Natalia Tabuni','Waena','081255667705');
/*!40000 ALTER TABLE `customer` ENABLE KEYS */;
DROP TABLE IF EXISTS `detail_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_pembelian` (
  `id_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_pembelian` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  `total` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `fk_dpembelian_pembelian` (`id_pembelian`),
  KEY `fk_dpembelian_barang` (`id_barang`),
  CONSTRAINT `fk_dpembelian_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  CONSTRAINT `fk_dpembelian_pembelian` FOREIGN KEY (`id_pembelian`) REFERENCES `pembelian` (`id_pembelian`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `detail_pembelian` DISABLE KEYS */;
INSERT INTO `detail_pembelian` (`id_detail`, `id_pembelian`, `id_barang`, `jumlah`, `harga_beli`, `total`) VALUES (1,1,1,20,90000.00,1800000.00);
INSERT INTO `detail_pembelian` (`id_detail`, `id_pembelian`, `id_barang`, `jumlah`, `harga_beli`, `total`) VALUES (2,1,6,30,45000.00,1350000.00);
INSERT INTO `detail_pembelian` (`id_detail`, `id_pembelian`, `id_barang`, `jumlah`, `harga_beli`, `total`) VALUES (3,2,8,10,190000.00,1900000.00);
INSERT INTO `detail_pembelian` (`id_detail`, `id_pembelian`, `id_barang`, `jumlah`, `harga_beli`, `total`) VALUES (4,2,7,10,150000.00,1500000.00);
/*!40000 ALTER TABLE `detail_pembelian` ENABLE KEYS */;
DROP TABLE IF EXISTS `detail_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_transaksi` (
  `id_detail` int(11) NOT NULL AUTO_INCREMENT,
  `nomor` varchar(10) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `diskon` decimal(5,2) NOT NULL DEFAULT 0.00,
  `harga_beli` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `fk_detail_transaksi` (`nomor`),
  KEY `fk_detail_barang` (`id_barang`),
  CONSTRAINT `fk_detail_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`nomor`) REFERENCES `transaksi` (`nomor`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `detail_transaksi` DISABLE KEYS */;
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (1,'0001/05',1,1,150000.00,0.00,90000.00,150000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (2,'0001/05',2,2,200000.00,0.00,120000.00,400000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (3,'0001/05',3,4,120000.00,0.00,70000.00,480000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (4,'0001/05',4,3,100000.00,0.00,55000.00,300000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (5,'0002/04',5,2,175000.00,10.00,100000.00,315000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (6,'0002/04',6,3,85000.00,0.00,45000.00,255000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (7,'0003/05',7,1,250000.00,15.00,150000.00,212500.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (8,'0003/05',2,1,200000.00,0.00,120000.00,200000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (9,'0004/06',1,2,150000.00,0.00,90000.00,300000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (10,'0004/06',3,2,120000.00,0.00,70000.00,240000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (11,'0004/06',6,1,85000.00,0.00,45000.00,85000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (12,'0005/07',8,1,320000.00,5.00,190000.00,304000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (13,'0005/07',4,2,100000.00,0.00,55000.00,200000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (14,'0006/08',5,1,175000.00,10.00,100000.00,157500.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (15,'0006/08',7,2,250000.00,15.00,150000.00,425000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (16,'0007/09',6,4,85000.00,0.00,45000.00,340000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (17,'0007/09',1,1,150000.00,0.00,90000.00,150000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (18,'0008/10',2,2,200000.00,0.00,120000.00,400000.00);
INSERT INTO `detail_transaksi` (`id_detail`, `nomor`, `id_barang`, `jumlah`, `harga_satuan`, `diskon`, `harga_beli`, `total`) VALUES (19,'0008/10',8,2,320000.00,5.00,190000.00,608000.00);
/*!40000 ALTER TABLE `detail_transaksi` ENABLE KEYS */;
DROP TABLE IF EXISTS `pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembelian` (
  `id_pembelian` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `id_supplier` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `no_faktur` varchar(50) DEFAULT NULL,
  `catatan` varchar(200) DEFAULT NULL,
  `status` enum('selesai','batal') NOT NULL DEFAULT 'selesai',
  `dibatalkan_pada` datetime DEFAULT NULL,
  `alasan_batal` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id_pembelian`),
  KEY `idx_pembelian_tanggal` (`tanggal`),
  KEY `fk_pembelian_supplier` (`id_supplier`),
  KEY `fk_pembelian_user` (`id_user`),
  CONSTRAINT `fk_pembelian_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembelian_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pembelian` DISABLE KEYS */;
INSERT INTO `pembelian` (`id_pembelian`, `tanggal`, `id_supplier`, `id_user`, `no_faktur`, `catatan`, `status`, `dibatalkan_pada`, `alasan_batal`) VALUES (1,'2026-09-01',1,1,'INV-0901',NULL,'selesai',NULL,NULL);
INSERT INTO `pembelian` (`id_pembelian`, `tanggal`, `id_supplier`, `id_user`, `no_faktur`, `catatan`, `status`, `dibatalkan_pada`, `alasan_batal`) VALUES (2,'2026-10-05',2,1,'MN/10/021',NULL,'selesai',NULL,NULL);
/*!40000 ALTER TABLE `pembelian` ENABLE KEYS */;
DROP TABLE IF EXISTS `supplier`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier` (
  `id_supplier` int(11) NOT NULL AUTO_INCREMENT,
  `nama_supplier` varchar(100) NOT NULL,
  `alamat` varchar(150) DEFAULT NULL,
  `hp` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_supplier`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `supplier` DISABLE KEYS */;
INSERT INTO `supplier` (`id_supplier`, `nama_supplier`, `alamat`, `hp`) VALUES (1,'CV Sandang Jaya','Jl. Pasar Baru No. 8','081211223301');
INSERT INTO `supplier` (`id_supplier`, `nama_supplier`, `alamat`, `hp`) VALUES (2,'UD Mode Nusantara','Pasar Youtefa','081355667702');
INSERT INTO `supplier` (`id_supplier`, `nama_supplier`, `alamat`, `hp`) VALUES (3,'Konveksi Cahaya','Waena','085277889903');
/*!40000 ALTER TABLE `supplier` ENABLE KEYS */;
DROP TABLE IF EXISTS `transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi` (
  `nomor` varchar(10) NOT NULL,
  `tanggal` date NOT NULL,
  `id_customer` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `status` enum('selesai','batal') NOT NULL DEFAULT 'selesai',
  `metode_bayar` enum('tunai','transfer','qris','debit') NOT NULL DEFAULT 'tunai',
  `status_bayar` enum('lunas','belum') NOT NULL DEFAULT 'lunas',
  `catatan` varchar(200) DEFAULT NULL,
  `dibatalkan_pada` datetime DEFAULT NULL,
  `alasan_batal` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`nomor`),
  KEY `idx_transaksi_tanggal` (`tanggal`),
  KEY `idx_transaksi_status` (`status`,`status_bayar`),
  KEY `fk_transaksi_customer` (`id_customer`),
  KEY `fk_transaksi_user` (`id_user`),
  CONSTRAINT `fk_transaksi_customer` FOREIGN KEY (`id_customer`) REFERENCES `customer` (`id_customer`) ON UPDATE CASCADE,
  CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `transaksi` DISABLE KEYS */;
INSERT INTO `transaksi` (`nomor`, `tanggal`, `id_customer`, `id_user`, `status`, `metode_bayar`, `status_bayar`, `catatan`, `dibatalkan_pada`, `alasan_batal`) VALUES ('0001/05','2021-05-20',1,1,'selesai','tunai','lunas',NULL,NULL,NULL);
INSERT INTO `transaksi` (`nomor`, `tanggal`, `id_customer`, `id_user`, `status`, `metode_bayar`, `status_bayar`, `catatan`, `dibatalkan_pada`, `alasan_batal`) VALUES ('0002/04','2026-04-11',2,1,'selesai','transfer','lunas',NULL,NULL,NULL);
INSERT INTO `transaksi` (`nomor`, `tanggal`, `id_customer`, `id_user`, `status`, `metode_bayar`, `status_bayar`, `catatan`, `dibatalkan_pada`, `alasan_batal`) VALUES ('0003/05','2026-05-23',3,1,'selesai','qris','lunas',NULL,NULL,NULL);
INSERT INTO `transaksi` (`nomor`, `tanggal`, `id_customer`, `id_user`, `status`, `metode_bayar`, `status_bayar`, `catatan`, `dibatalkan_pada`, `alasan_batal`) VALUES ('0004/06','2026-06-08',4,1,'selesai','tunai','lunas',NULL,NULL,NULL);
INSERT INTO `transaksi` (`nomor`, `tanggal`, `id_customer`, `id_user`, `status`, `metode_bayar`, `status_bayar`, `catatan`, `dibatalkan_pada`, `alasan_batal`) VALUES ('0005/07','2026-07-15',5,1,'selesai','transfer','lunas',NULL,NULL,NULL);
INSERT INTO `transaksi` (`nomor`, `tanggal`, `id_customer`, `id_user`, `status`, `metode_bayar`, `status_bayar`, `catatan`, `dibatalkan_pada`, `alasan_batal`) VALUES ('0006/08','2026-08-19',6,1,'selesai','debit','lunas',NULL,NULL,NULL);
INSERT INTO `transaksi` (`nomor`, `tanggal`, `id_customer`, `id_user`, `status`, `metode_bayar`, `status_bayar`, `catatan`, `dibatalkan_pada`, `alasan_batal`) VALUES ('0007/09','2026-09-05',2,1,'selesai','tunai','lunas',NULL,NULL,NULL);
INSERT INTO `transaksi` (`nomor`, `tanggal`, `id_customer`, `id_user`, `status`, `metode_bayar`, `status_bayar`, `catatan`, `dibatalkan_pada`, `alasan_batal`) VALUES ('0008/10','2026-10-02',3,1,'selesai','transfer','belum',NULL,NULL,NULL);
/*!40000 ALTER TABLE `transaksi` ENABLE KEYS */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir') NOT NULL DEFAULT 'kasir',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`, `created_at`) VALUES (1,'Administrator','admin','$2y$10$sgUF5J9D7CIVPPbQYfMVte8pVv4hYwDaz4rRBGE2IquSS7my6GqB6','admin','2026-10-23 04:34:19');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

