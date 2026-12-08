<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailTransaksiModel extends Model
{
    protected $table         = 'detail_transaksi';
    protected $primaryKey    = 'id_detail';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $allowedFields = ['nomor', 'id_barang', 'jumlah', 'harga_satuan', 'diskon', 'harga_beli', 'total'];

    /**
     * Rincian untuk satu nomor transaksi.
     * Harga & diskon diambil dari SNAPSHOT saat transaksi (bukan harga barang sekarang).
     */
    public function byNomor(string $nomor): array
    {
        return $this->select('detail_transaksi.*, detail_transaksi.harga_satuan AS harga, barang.nama_barang, barang.kategori, barang.ukuran, barang.warna')
            ->join('barang', 'barang.id_barang = detail_transaksi.id_barang')
            ->where('detail_transaksi.nomor', $nomor)
            ->orderBy('detail_transaksi.id_detail', 'ASC')
            ->findAll();
    }
}
