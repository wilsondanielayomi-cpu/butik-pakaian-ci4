<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Skema lengkap db_pakaian (3NF) untuk pemasangan baru:
 *   php spark migrate
 *   php spark db:seed PakaianSeeder
 */
class BuatSkemaPakaian extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id_user     INT          NOT NULL AUTO_INCREMENT,
    nama        VARCHAR(100) NOT NULL,
    username    VARCHAR(50)  NOT NULL,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB
SQL);

        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS customer (
    id_customer    INT          NOT NULL AUTO_INCREMENT,
    nama_customer  VARCHAR(100) NOT NULL,
    alamat         VARCHAR(150) NULL,
    hp             VARCHAR(20)  NULL,
    PRIMARY KEY (id_customer)
) ENGINE=InnoDB
SQL);

        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS barang (
    id_barang    INT           NOT NULL AUTO_INCREMENT,
    nama_barang  VARCHAR(100)  NOT NULL,
    kategori     VARCHAR(50)   NULL,
    ukuran       VARCHAR(50)   NULL,
    warna        VARCHAR(50)   NULL,
    harga        DECIMAL(12,2) NOT NULL,
    diskon       DECIMAL(5,2)  NOT NULL DEFAULT 0,
    stok         INT           NOT NULL DEFAULT 0,
    foto         VARCHAR(150)  NULL,
    PRIMARY KEY (id_barang)
) ENGINE=InnoDB
SQL);

        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS transaksi (
    nomor            VARCHAR(10) NOT NULL,
    tanggal          DATE        NOT NULL,
    id_customer      INT         NOT NULL,
    id_user          INT         NULL,
    status           ENUM('selesai','batal') NOT NULL DEFAULT 'selesai',
    metode_bayar     ENUM('tunai','transfer','qris','debit') NOT NULL DEFAULT 'tunai',
    status_bayar     ENUM('lunas','belum') NOT NULL DEFAULT 'lunas',
    catatan          VARCHAR(200) NULL,
    dibatalkan_pada  DATETIME    NULL,
    alasan_batal     VARCHAR(200) NULL,
    PRIMARY KEY (nomor),
    KEY idx_transaksi_tanggal (tanggal),
    KEY idx_transaksi_status (status, status_bayar),
    CONSTRAINT fk_transaksi_customer FOREIGN KEY (id_customer)
        REFERENCES customer (id_customer) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_transaksi_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB
SQL);

        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS detail_transaksi (
    id_detail     INT           NOT NULL AUTO_INCREMENT,
    nomor         VARCHAR(10)   NOT NULL,
    id_barang     INT           NOT NULL,
    jumlah        INT           NOT NULL,
    harga_satuan  DECIMAL(12,2) NOT NULL,
    diskon        DECIMAL(5,2)  NOT NULL DEFAULT 0,
    total         DECIMAL(14,2) NOT NULL,
    PRIMARY KEY (id_detail),
    CONSTRAINT fk_detail_transaksi FOREIGN KEY (nomor)
        REFERENCES transaksi (nomor) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_barang FOREIGN KEY (id_barang)
        REFERENCES barang (id_barang) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB
SQL);
    }

    public function down(): void
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['detail_transaksi', 'transaksi', 'barang', 'customer', 'users'] as $tabel) {
            $this->db->query("DROP TABLE IF EXISTS {$tabel}");
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
