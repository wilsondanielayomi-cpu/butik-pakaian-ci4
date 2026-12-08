<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerModel extends Model
{
    protected $table         = 'customer';
    protected $primaryKey    = 'id_customer';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $allowedFields = ['nama_customer', 'alamat', 'hp'];

    /** Daftar customer + jumlah transaksi (tidak termasuk yang dibatalkan). Siap di-paginate. */
    public function withStats(string $q = ''): static
    {
        $this->select("customer.*, (SELECT COUNT(*) FROM transaksi t WHERE t.id_customer = customer.id_customer AND t.status = 'selesai') AS jml_transaksi", false);

        if ($q !== '') {
            $this->groupStart()
                ->like('nama_customer', $q)->orLike('alamat', $q)->orLike('hp', $q)
                ->groupEnd();
        }

        return $this->orderBy('nama_customer', 'ASC');
    }
}
