<?php

namespace App\Libraries;

use App\Models\TransaksiModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Seluruh logika transaksi penjualan di satu tempat:
 *  - stok barang dikunci (FOR UPDATE), dicek, lalu dikurangi
 *  - harga & diskon disimpan sebagai SNAPSHOT di detail_transaksi
 *  - nomor transaksi dibuat dalam kunci (GET_LOCK) agar tidak bentrok antar-kasir
 *  - batal = stok dikembalikan, data tetap tersimpan
 * Semua operasi memakai transaksi database: gagal sebagian = dibatalkan semua.
 */
class TransaksiService
{
    private BaseConnection $db;
    private TransaksiModel $transaksi;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db        = $db ?? db_connect();
        $this->transaksi = new TransaksiModel();
    }

    /** Gabungkan baris barang yang sama => [id_barang => jumlah total]. Baris tak valid dibuang. */
    public static function gabung(array $items): array
    {
        $hasil = [];
        foreach ($items as $item) {
            $id  = (int) ($item['id_barang'] ?? 0);
            $qty = (int) ($item['jumlah'] ?? 0);
            if ($id > 0 && $qty > 0) {
                $hasil[$id] = ($hasil[$id] ?? 0) + $qty;
            }
        }

        return $hasil;
    }

    /** @return array{ok:bool, nomor?:string, error?:string} */
    public function simpan(array $head, array $items, ?int $idUser): array
    {
        $jumlah = self::gabung($items);
        if (! $jumlah) {
            return $this->gagal('Tambahkan minimal satu barang dengan jumlah lebih dari 0.');
        }

        $this->db->query("SELECT GET_LOCK('pakaian_nomor', 10)");

        try {
            $this->db->transBegin();

            $barang = $this->kunciBarang(array_keys($jumlah));
            if ($err = $this->cekStok($barang, $jumlah)) {
                $this->db->transRollback();

                return $this->gagal($err);
            }

            $nomor = $this->transaksi->buatNomor($head['tanggal']);
            $this->transaksi->insert([
                'nomor'        => $nomor,
                'tanggal'      => $head['tanggal'],
                'id_customer'  => $head['id_customer'],
                'id_user'      => $idUser,
                'status'       => 'selesai',
                'metode_bayar' => $head['metode_bayar'],
                'status_bayar' => $head['status_bayar'],
                'catatan'      => ($head['catatan'] ?? '') !== '' ? $head['catatan'] : null,
            ]);

            $this->db->table('detail_transaksi')->insertBatch($this->barisDetail($nomor, $jumlah, $barang, []));
            foreach ($jumlah as $id => $qty) {
                $this->db->query('UPDATE barang SET stok = stok - ? WHERE id_barang = ?', [$qty, $id]);
            }

            $this->db->transCommit();

            return ['ok' => true, 'nomor' => $nomor];
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Gagal menyimpan transaksi: ' . $e->getMessage());

            return $this->gagal('Transaksi gagal disimpan. Silakan coba lagi.');
        } finally {
            $this->db->query("SELECT RELEASE_LOCK('pakaian_nomor')");
        }
    }

    /** Edit transaksi (hanya yang berstatus selesai). Stok disesuaikan dengan selisihnya. */
    public function update(string $nomor, array $head, array $items): array
    {
        $jumlah = self::gabung($items);
        if (! $jumlah) {
            return $this->gagal('Tambahkan minimal satu barang dengan jumlah lebih dari 0.');
        }

        try {
            $this->db->transBegin();

            $trx = $this->db->query('SELECT * FROM transaksi WHERE nomor = ? FOR UPDATE', [$nomor])->getRowArray();
            if (! $trx) {
                $this->db->transRollback();

                return $this->gagal('Transaksi tidak ditemukan.');
            }
            if ($trx['status'] !== 'selesai') {
                $this->db->transRollback();

                return $this->gagal('Transaksi yang sudah dibatalkan tidak bisa diedit.');
            }

            $lama     = $this->db->table('detail_transaksi')->where('nomor', $nomor)->get()->getResultArray();
            $qtyLama  = array_map('intval', array_column($lama, 'jumlah', 'id_barang'));
            $snapLama = array_column($lama, null, 'id_barang');
            $ids      = array_values(array_unique(array_merge(array_keys($jumlah), array_keys($qtyLama))));

            $barang = $this->kunciBarang($ids);
            if ($err = $this->cekStok($barang, $jumlah, $qtyLama)) {
                $this->db->transRollback();

                return $this->gagal($err);
            }

            foreach ($ids as $id) {
                $selisih = ($qtyLama[$id] ?? 0) - ($jumlah[$id] ?? 0);   // + = stok kembali, - = stok keluar
                if ($selisih !== 0) {
                    $this->db->query('UPDATE barang SET stok = stok + ? WHERE id_barang = ?', [$selisih, $id]);
                }
            }

            $this->db->table('detail_transaksi')->where('nomor', $nomor)->delete();
            $this->db->table('detail_transaksi')->insertBatch($this->barisDetail($nomor, $jumlah, $barang, $snapLama));

            $this->db->table('transaksi')->where('nomor', $nomor)->update([
                'tanggal'      => $head['tanggal'],
                'id_customer'  => $head['id_customer'],
                'metode_bayar' => $head['metode_bayar'],
                'status_bayar' => $head['status_bayar'],
                'catatan'      => ($head['catatan'] ?? '') !== '' ? $head['catatan'] : null,
            ]);

            $this->db->transCommit();

            return ['ok' => true, 'nomor' => $nomor];
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Gagal mengubah transaksi: ' . $e->getMessage());

            return $this->gagal('Perubahan gagal disimpan. Silakan coba lagi.');
        }
    }

    /** Batalkan transaksi: stok dikembalikan, data & alasan tetap tersimpan. */
    public function batal(string $nomor, string $alasan): array
    {
        try {
            $this->db->transBegin();

            $trx = $this->db->query('SELECT * FROM transaksi WHERE nomor = ? FOR UPDATE', [$nomor])->getRowArray();
            if (! $trx || $trx['status'] !== 'selesai') {
                $this->db->transRollback();

                return $this->gagal('Transaksi tidak ditemukan atau sudah dibatalkan.');
            }

            $detail = $this->db->table('detail_transaksi')->where('nomor', $nomor)->get()->getResultArray();
            if ($detail) {
                $this->kunciBarang(array_map('intval', array_column($detail, 'id_barang')));
                foreach ($detail as $d) {
                    $this->db->query('UPDATE barang SET stok = stok + ? WHERE id_barang = ?', [(int) $d['jumlah'], (int) $d['id_barang']]);
                }
            }

            $this->db->table('transaksi')->where('nomor', $nomor)->update([
                'status'          => 'batal',
                'dibatalkan_pada' => date('Y-m-d H:i:s'),
                'alasan_batal'    => mb_substr($alasan, 0, 200),
            ]);

            $this->db->transCommit();

            return ['ok' => true, 'nomor' => $nomor];
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Gagal membatalkan transaksi: ' . $e->getMessage());

            return $this->gagal('Pembatalan gagal. Silakan coba lagi.');
        }
    }

    /** Hapus permanen: hanya untuk transaksi yang sudah dibatalkan (stok sudah dikembalikan). */
    public function hapus(string $nomor): array
    {
        $trx = $this->transaksi->find($nomor);
        if (! $trx) {
            return $this->gagal('Transaksi tidak ditemukan.');
        }
        if ($trx['status'] !== 'batal') {
            return $this->gagal('Transaksi yang masih aktif harus dibatalkan dulu sebelum dihapus.');
        }
        $this->transaksi->delete($nomor);

        return ['ok' => true, 'nomor' => $nomor];
    }

    public function tandaiLunas(string $nomor): bool
    {
        $this->db->table('transaksi')->where('nomor', $nomor)->where('status', 'selesai')->update(['status_bayar' => 'lunas']);

        return $this->db->affectedRows() > 0;
    }

    /* ---------------------------------------------------------------- */

    private function kunciBarang(array $ids): array
    {
        $ph   = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->query("SELECT * FROM barang WHERE id_barang IN ($ph) FOR UPDATE", array_values($ids))->getResultArray();

        return array_column($rows, null, 'id_barang');
    }

    /** @param array<int,int> $kembali stok yang "dikembalikan" (dipakai saat edit) */
    private function cekStok(array $barang, array $jumlah, array $kembali = []): ?string
    {
        foreach ($jumlah as $id => $qty) {
            if (! isset($barang[$id])) {
                return 'Ada barang yang tidak ditemukan.';
            }
            $tersedia = (int) $barang[$id]['stok'] + (int) ($kembali[$id] ?? 0);
            if ($qty > $tersedia) {
                return 'Stok “' . $barang[$id]['nama_barang'] . '” tidak cukup (tersedia ' . $tersedia . ', diminta ' . $qty . ').';
            }
        }

        return null;
    }

    /** Susun baris detail. Barang yang sudah ada di transaksi lama mempertahankan harga/diskon lamanya. */
    private function barisDetail(string $nomor, array $jumlah, array $barang, array $snapLama): array
    {
        $baris = [];
        foreach ($jumlah as $id => $qty) {
            $harga  = isset($snapLama[$id]) ? $snapLama[$id]['harga_satuan'] : $barang[$id]['harga'];
            $diskon = isset($snapLama[$id]) ? $snapLama[$id]['diskon'] : $barang[$id]['diskon'];
            $modal  = isset($snapLama[$id]) ? $snapLama[$id]['harga_beli'] : $barang[$id]['harga_beli'];   // modal per unit saat terjual
            $baris[] = [
                'nomor'        => $nomor,
                'id_barang'    => $id,
                'jumlah'       => $qty,
                'harga_satuan' => $harga,
                'diskon'       => $diskon,
                'harga_beli'   => $modal,
                'total'        => hitung_total($harga, $diskon, $qty),
            ];
        }

        return $baris;
    }

    private function gagal(string $pesan): array
    {
        return ['ok' => false, 'error' => $pesan];
    }
}
