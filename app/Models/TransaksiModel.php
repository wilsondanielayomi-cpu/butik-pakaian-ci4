<?php

namespace App\Models;

use CodeIgniter\Model;

class TransaksiModel extends Model
{
    protected $table         = 'transaksi';
    protected $primaryKey    = 'nomor';
    protected $useAutoIncrement = false;   // PK berupa string, mis. 0001/01
    protected $returnType    = 'array';
    protected $allowedFields = [
        'nomor', 'tanggal', 'id_customer', 'id_user', 'status', 'metode_bayar',
        'status_bayar', 'catatan', 'dibatalkan_pada', 'alasan_batal',
    ];

    /**
     * Query daftar transaksi + nama customer + kasir + jumlah item + total.
     * Filter: q, status (selesai|batal), bayar (lunas|belum), dari, sampai.
     * Mengembalikan model itu sendiri agar bisa langsung ->paginate() / ->findAll().
     */
    public function filtered(array $f = []): static
    {
        $this->select("transaksi.nomor, transaksi.tanggal, transaksi.status, transaksi.status_bayar, transaksi.metode_bayar,
                customer.id_customer, customer.nama_customer, users.nama AS kasir,
                (SELECT COUNT(*) FROM detail_transaksi d WHERE d.nomor = transaksi.nomor) AS jml_item,
                (SELECT COALESCE(SUM(d.total),0) FROM detail_transaksi d WHERE d.nomor = transaksi.nomor) AS grand_total", false)
            ->join('customer', 'customer.id_customer = transaksi.id_customer')
            ->join('users', 'users.id_user = transaksi.id_user', 'left');

        if (! empty($f['q'])) {
            $this->groupStart()->like('transaksi.nomor', $f['q'])->orLike('customer.nama_customer', $f['q'])->groupEnd();
        }
        if (! empty($f['status'])) {
            $this->where('transaksi.status', $f['status']);
        }
        if (! empty($f['bayar'])) {
            $this->where('transaksi.status_bayar', $f['bayar']);
        }
        if (! empty($f['dari'])) {
            $this->where('transaksi.tanggal >=', $f['dari']);
        }
        if (! empty($f['sampai'])) {
            $this->where('transaksi.tanggal <=', $f['sampai']);
        }

        return $this->orderBy('transaksi.tanggal', 'DESC')->orderBy('transaksi.nomor', 'DESC');
    }

    /** N transaksi terbaru yang tidak dibatalkan (untuk dashboard). */
    public function terbaru(int $limit = 5): array
    {
        return $this->filtered(['status' => 'selesai'])->findAll($limit);
    }

    /** Header transaksi + data customer + nama kasir. */
    public function header(string $nomor): ?array
    {
        return $this->select('transaksi.*, customer.nama_customer, customer.alamat, customer.hp, users.nama AS kasir')
            ->join('customer', 'customer.id_customer = transaksi.id_customer')
            ->join('users', 'users.id_user = transaksi.id_user', 'left')
            ->where('transaksi.nomor', $nomor)
            ->first();
    }

    /** Nomor otomatis: urutan berikutnya + bulan dari TANGGAL transaksi, contoh 0009/10. */
    public function buatNomor(?string $tanggal = null): string
    {
        $row = $this->db->query("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(nomor,'/',1) AS UNSIGNED)),0) AS maks FROM transaksi")->getRow();

        return nomor_transaksi(((int) $row->maks) + 1, $tanggal);
    }
}
