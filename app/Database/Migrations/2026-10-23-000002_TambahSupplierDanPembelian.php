<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Supplier, Stok Masuk (pembelian), dan harga beli (modal) untuk menghitung laba.
 */
class TambahSupplierDanPembelian extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS supplier (
    id_supplier    INT          NOT NULL AUTO_INCREMENT,
    nama_supplier  VARCHAR(100) NOT NULL,
    alamat         VARCHAR(150) NULL,
    hp             VARCHAR(20)  NULL,
    PRIMARY KEY (id_supplier)
) ENGINE=InnoDB
SQL);

        // harga beli rata-rata per barang (dihitung otomatis saat stok masuk)
        $this->db->query('ALTER TABLE barang ADD COLUMN IF NOT EXISTS harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER diskon');
        // modal per unit saat barang terjual (snapshot, seperti harga jual)
        $this->db->query('ALTER TABLE detail_transaksi ADD COLUMN IF NOT EXISTS harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER diskon');

        $this->db->query(<<<'SQL'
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
) ENGINE=InnoDB
SQL);

        $this->db->query(<<<'SQL'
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
) ENGINE=InnoDB
SQL);
    }

    public function down(): void
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['detail_pembelian', 'pembelian', 'supplier'] as $tabel) {
            $this->db->query("DROP TABLE IF EXISTS {$tabel}");
        }
        $this->db->query('ALTER TABLE detail_transaksi DROP COLUMN IF EXISTS harga_beli');
        $this->db->query('ALTER TABLE barang DROP COLUMN IF EXISTS harga_beli');
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
