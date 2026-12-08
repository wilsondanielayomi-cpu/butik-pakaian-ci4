<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Stok masuk dari supplier.
 *  - stok barang bertambah
 *  - harga beli barang = RATA-RATA TERTIMBANG (moving average), dipakai sebagai modal saat barang terjual
 *  - pembatalan mengurangi stok & mengembalikan rata-rata (ditolak bila barangnya sudah terjual/terpakai)
 * Semua dalam satu transaksi database.
 */
class PembelianService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Gabungkan baris barang yang sama. Harga beli digabung secara tertimbang.
     * @return array<int, array{jumlah:int, harga_beli:float, total:float}>
     */
    public static function gabung(array $items): array
    {
        $qty = $nilai = [];
        foreach ($items as $it) {
            $id = (int) ($it['id_barang'] ?? 0);
            $q  = (int) ($it['jumlah'] ?? 0);
            $hb = max(0.0, (float) ($it['harga_beli'] ?? 0));
            if ($id > 0 && $q > 0) {
                $qty[$id]   = ($qty[$id] ?? 0) + $q;
                $nilai[$id] = ($nilai[$id] ?? 0.0) + ($q * $hb);
            }
        }
        $hasil = [];
        foreach ($qty as $id => $q) {
            $hasil[$id] = ['jumlah' => $q, 'harga_beli' => round($nilai[$id] / $q, 2), 'total' => round($nilai[$id], 2)];
        }

        return $hasil;
    }

    /** Harga beli rata-rata baru setelah barang masuk. */
    public static function rataRata(int $stokLama, float $hbLama, int $qty, float $hbBaru): float
    {
        $stokLama = max(0, $stokLama);
        $total    = $stokLama + $qty;

        return $total <= 0 ? $hbBaru : round((($stokLama * $hbLama) + ($qty * $hbBaru)) / $total, 2);
    }

    /** @return array{ok:bool, id?:int, error?:string} */
    public function simpan(array $head, array $items, ?int $idUser): array
    {
        $baris = self::gabung($items);
        if (! $baris) {
            return $this->gagal('Tambahkan minimal satu barang dengan jumlah lebih dari 0.');
        }

        try {
            $this->db->transBegin();

            $barang = $this->kunciBarang(array_keys($baris));
            foreach (array_keys($baris) as $id) {
                if (! isset($barang[$id])) {
                    $this->db->transRollback();

                    return $this->gagal('Ada barang yang tidak ditemukan.');
                }
            }

            $this->db->table('pembelian')->insert([
                'tanggal'     => $head['tanggal'],
                'id_supplier' => $head['id_supplier'],
                'id_user'     => $idUser,
                'no_faktur'   => ($head['no_faktur'] ?? '') !== '' ? $head['no_faktur'] : null,
                'catatan'     => ($head['catatan'] ?? '') !== '' ? $head['catatan'] : null,
                'status'      => 'selesai',
            ]);
            $idPembelian = (int) $this->db->insertID();

            $detail = [];
            foreach ($baris as $id => $b) {
                $baru = self::rataRata((int) $barang[$id]['stok'], (float) $barang[$id]['harga_beli'], $b['jumlah'], $b['harga_beli']);
                $this->db->query('UPDATE barang SET stok = stok + ?, harga_beli = ? WHERE id_barang = ?', [$b['jumlah'], $baru, $id]);
                $detail[] = ['id_pembelian' => $idPembelian, 'id_barang' => $id, 'jumlah' => $b['jumlah'], 'harga_beli' => $b['harga_beli'], 'total' => $b['total']];
            }
            $this->db->table('detail_pembelian')->insertBatch($detail);

            $this->db->transCommit();

            return ['ok' => true, 'id' => $idPembelian];
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Gagal menyimpan stok masuk: ' . $e->getMessage());

            return $this->gagal('Stok masuk gagal disimpan. Silakan coba lagi.');
        }
    }

    /** Batalkan stok masuk: stok dikurangi & rata-rata harga beli dikembalikan. */
    public function batal(int $id, string $alasan): array
    {
        try {
            $this->db->transBegin();

            $p = $this->db->query('SELECT * FROM pembelian WHERE id_pembelian = ? FOR UPDATE', [$id])->getRowArray();
            if (! $p || $p['status'] !== 'selesai') {
                $this->db->transRollback();

                return $this->gagal('Stok masuk tidak ditemukan atau sudah dibatalkan.');
            }

            $detail = $this->db->table('detail_pembelian')->where('id_pembelian', $id)->get()->getResultArray();
            $barang = $detail ? $this->kunciBarang(array_map('intval', array_column($detail, 'id_barang'))) : [];

            foreach ($detail as $d) {
                $b = $barang[(int) $d['id_barang']] ?? null;
                if (! $b || (int) $b['stok'] < (int) $d['jumlah']) {
                    $this->db->transRollback();
                    $sisa = $b ? (int) $b['stok'] : 0;

                    return $this->gagal('Tidak bisa dibatalkan: stok “' . ($b['nama_barang'] ?? 'barang') . '” tinggal ' . $sisa . ' (kurang dari ' . (int) $d['jumlah'] . ' yang masuk) karena sebagian sudah terjual.');
                }
            }

            foreach ($detail as $d) {
                $b         = $barang[(int) $d['id_barang']];
                $stokSisa  = (int) $b['stok'] - (int) $d['jumlah'];
                $nilaiSisa = ((int) $b['stok'] * (float) $b['harga_beli']) - ((int) $d['jumlah'] * (float) $d['harga_beli']);
                $hbBaru    = $stokSisa > 0 ? max(0.0, round($nilaiSisa / $stokSisa, 2)) : (float) $b['harga_beli'];
                $this->db->query('UPDATE barang SET stok = ?, harga_beli = ? WHERE id_barang = ?', [$stokSisa, $hbBaru, (int) $d['id_barang']]);
            }

            $this->db->table('pembelian')->where('id_pembelian', $id)->update([
                'status'          => 'batal',
                'dibatalkan_pada' => date('Y-m-d H:i:s'),
                'alasan_batal'    => mb_substr($alasan, 0, 200),
            ]);

            $this->db->transCommit();

            return ['ok' => true, 'id' => $id];
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Gagal membatalkan stok masuk: ' . $e->getMessage());

            return $this->gagal('Pembatalan gagal. Silakan coba lagi.');
        }
    }

    /** Hapus permanen: hanya yang sudah dibatalkan (stok sudah dikoreksi). */
    public function hapus(int $id): array
    {
        $p = $this->db->table('pembelian')->where('id_pembelian', $id)->get()->getRowArray();
        if (! $p) {
            return $this->gagal('Stok masuk tidak ditemukan.');
        }
        if ($p['status'] !== 'batal') {
            return $this->gagal('Stok masuk yang masih aktif harus dibatalkan dulu sebelum dihapus.');
        }
        $this->db->table('pembelian')->where('id_pembelian', $id)->delete();

        return ['ok' => true, 'id' => $id];
    }

    private function kunciBarang(array $ids): array
    {
        $ph   = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->query("SELECT * FROM barang WHERE id_barang IN ($ph) FOR UPDATE", array_values($ids))->getResultArray();

        return array_column($rows, null, 'id_barang');
    }

    private function gagal(string $pesan): array
    {
        return ['ok' => false, 'error' => $pesan];
    }
}
