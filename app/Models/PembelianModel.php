<?php

namespace App\Models;

use CodeIgniter\Model;

class PembelianModel extends Model
{
    protected $table         = 'pembelian';
    protected $primaryKey    = 'id_pembelian';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $allowedFields = ['tanggal', 'id_supplier', 'id_user', 'no_faktur', 'catatan', 'status', 'dibatalkan_pada', 'alasan_batal'];

    /** Daftar stok masuk. Filter: q (faktur/supplier/catatan), status. Siap di-paginate. */
    public function filtered(array $f = []): static
    {
        $this->select("pembelian.*, supplier.nama_supplier, users.nama AS petugas,
                (SELECT COUNT(*) FROM detail_pembelian d WHERE d.id_pembelian = pembelian.id_pembelian) AS jml_item,
                (SELECT COALESCE(SUM(d.jumlah),0) FROM detail_pembelian d WHERE d.id_pembelian = pembelian.id_pembelian) AS total_qty,
                (SELECT COALESCE(SUM(d.total),0) FROM detail_pembelian d WHERE d.id_pembelian = pembelian.id_pembelian) AS grand_total", false)
            ->join('supplier', 'supplier.id_supplier = pembelian.id_supplier')
            ->join('users', 'users.id_user = pembelian.id_user', 'left');

        if (! empty($f['q'])) {
            $this->groupStart()
                ->like('pembelian.no_faktur', $f['q'])->orLike('supplier.nama_supplier', $f['q'])->orLike('pembelian.catatan', $f['q'])
                ->groupEnd();
        }
        if (! empty($f['status'])) {
            $this->where('pembelian.status', $f['status']);
        }

        return $this->orderBy('pembelian.tanggal', 'DESC')->orderBy('pembelian.id_pembelian', 'DESC');
    }

    public function header(int $id): ?array
    {
        return $this->select('pembelian.*, supplier.nama_supplier, supplier.alamat, supplier.hp, users.nama AS petugas')
            ->join('supplier', 'supplier.id_supplier = pembelian.id_supplier')
            ->join('users', 'users.id_user = pembelian.id_user', 'left')
            ->where('pembelian.id_pembelian', $id)
            ->first();
    }
}
