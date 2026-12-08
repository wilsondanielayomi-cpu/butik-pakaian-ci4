<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailPembelianModel extends Model
{
    protected $table         = 'detail_pembelian';
    protected $primaryKey    = 'id_detail';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $allowedFields = ['id_pembelian', 'id_barang', 'jumlah', 'harga_beli', 'total'];

    public function byPembelian(int $id): array
    {
        return $this->select('detail_pembelian.*, barang.nama_barang, barang.kategori, barang.ukuran, barang.warna')
            ->join('barang', 'barang.id_barang = detail_pembelian.id_barang')
            ->where('detail_pembelian.id_pembelian', $id)
            ->orderBy('detail_pembelian.id_detail', 'ASC')
            ->findAll();
    }
}
