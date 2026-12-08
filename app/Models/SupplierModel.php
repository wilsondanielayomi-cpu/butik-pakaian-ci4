<?php

namespace App\Models;

use CodeIgniter\Model;

class SupplierModel extends Model
{
    protected $table         = 'supplier';
    protected $primaryKey    = 'id_supplier';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $allowedFields = ['nama_supplier', 'alamat', 'hp'];

    /** Daftar supplier + jumlah & total pembelian (yang tidak dibatalkan). Siap di-paginate. */
    public function withStats(string $q = ''): static
    {
        $this->select("supplier.*,
            (SELECT COUNT(*) FROM pembelian p WHERE p.id_supplier = supplier.id_supplier AND p.status = 'selesai') AS jml_pembelian,
            (SELECT COALESCE(SUM(dp.total),0) FROM detail_pembelian dp JOIN pembelian p ON p.id_pembelian = dp.id_pembelian
              WHERE p.id_supplier = supplier.id_supplier AND p.status = 'selesai') AS total_beli", false);

        if ($q !== '') {
            $this->groupStart()->like('nama_supplier', $q)->orLike('alamat', $q)->orLike('hp', $q)->groupEnd();
        }

        return $this->orderBy('nama_supplier', 'ASC');
    }
}
