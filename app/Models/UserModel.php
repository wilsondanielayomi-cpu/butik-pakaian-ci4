<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    public const ROLES = ['admin' => 'Admin', 'kasir' => 'Kasir'];

    protected $table            = 'users';
    protected $primaryKey       = 'id_user';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['nama', 'username', 'password', 'role'];

    public function findByUsername(string $username): ?array
    {
        return $this->where('username', $username)->first();
    }

    public function jumlahAdmin(): int
    {
        return $this->where('role', 'admin')->countAllResults();
    }

    /** Daftar pengguna + jumlah transaksi yang diinput masing-masing. */
    public function withStats(): array
    {
        return $this->select('users.*, (SELECT COUNT(*) FROM transaksi t WHERE t.id_user = users.id_user) AS jml_transaksi', false)
            ->orderBy('nama', 'ASC')
            ->findAll();
    }
}
