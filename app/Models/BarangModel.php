<?php

namespace App\Models;

use CodeIgniter\Model;

class BarangModel extends Model
{
    protected $table         = 'barang';
    protected $primaryKey    = 'id_barang';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $allowedFields = ['nama_barang', 'kategori', 'ukuran', 'warna', 'harga', 'diskon', 'harga_beli', 'stok', 'foto'];

    /**
     * Query daftar barang + jumlah unit terjual (hanya transaksi yang tidak dibatalkan).
     * Mengembalikan model itu sendiri agar bisa langsung dipanggil ->paginate().
     */
    public function withStats(string $q = '', string $kategori = ''): static
    {
        $this->select("barang.*, (SELECT COALESCE(SUM(d.jumlah),0) FROM detail_transaksi d
                JOIN transaksi t ON t.nomor = d.nomor
                WHERE d.id_barang = barang.id_barang AND t.status = 'selesai') AS terjual", false);

        if ($q !== '') {
            $this->groupStart()
                ->like('nama_barang', $q)->orLike('kategori', $q)->orLike('warna', $q)
                ->groupEnd();
        }
        if ($kategori !== '') {
            $this->where('kategori', $kategori);
        }

        return $this->orderBy('nama_barang', 'ASC');
    }

    /** Daftar kategori yang sudah dipakai (untuk filter & saran isian). */
    public function daftarKategori(): array
    {
        $rows = $this->db->query("SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND kategori <> '' ORDER BY kategori")->getResultArray();

        return array_column($rows, 'kategori');
    }

    public function stokMenipis(int $batas, int $limit = 6): array
    {
        return $this->where('stok <=', $batas)->orderBy('stok', 'ASC')->orderBy('nama_barang', 'ASC')->findAll($limit);
    }
}
