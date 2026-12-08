<?php

/**
 * Helper khusus aplikasi db_pakaian.
 */

if (! function_exists('rupiah')) {
    function rupiah($angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}

if (! function_exists('tgl_indo')) {
    function tgl_indo(?string $tanggal, bool $pendek = false): string
    {
        if (empty($tanggal)) {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $t = strtotime($tanggal);
        $nama = $bulan[(int) date('n', $t)];
        if ($pendek) {
            $nama = substr($nama, 0, 3);
        }

        return date('j', $t) . ' ' . $nama . ' ' . date('Y', $t);
    }
}

if (! function_exists('inisial')) {
    function inisial(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama));
        $hasil = mb_strtoupper(mb_substr($kata[0] ?? '', 0, 1));
        if (count($kata) > 1) {
            $hasil .= mb_strtoupper(mb_substr($kata[count($kata) - 1], 0, 1));
        }

        return $hasil;
    }
}

if (! function_exists('warna_avatar')) {
    function warna_avatar(string $nama): int
    {
        return abs(crc32($nama)) % 6;
    }
}

/* ===================== Tambahan: harga, nomor, foto, peran ===================== */

if (! function_exists('harga_akhir')) {
    /** Harga satuan setelah diskon (persen). */
    function harga_akhir($harga, $diskon): float
    {
        return (float) $harga * (1 - ((float) $diskon / 100));
    }
}

if (! function_exists('hitung_total')) {
    /** Total baris transaksi = harga x (1 - diskon/100) x jumlah. */
    function hitung_total($harga, $diskon, int $qty): float
    {
        return round(harga_akhir($harga, $diskon) * $qty, 2);
    }
}

if (! function_exists('persen')) {
    /** 10.00 -> "10", 7.50 -> "7,5" */
    function persen($angka): string
    {
        return rtrim(rtrim(number_format((float) $angka, 2, ',', ''), '0'), ',');
    }
}

if (! function_exists('nomor_transaksi')) {
    /** Urutan 4 digit + "/" + bulan transaksi, contoh 0009/10. */
    function nomor_transaksi(int $urut, ?string $tanggal = null): string
    {
        return str_pad((string) $urut, 4, '0', STR_PAD_LEFT) . '/' . date('m', strtotime($tanggal ?: 'now'));
    }
}

if (! function_exists('foto_url')) {
    /** URL foto barang, atau null bila belum ada / file tidak ditemukan. */
    function foto_url(?string $foto): ?string
    {
        if (empty($foto)) {
            return null;
        }
        $foto = basename($foto);

        return is_file(FCPATH . 'uploads/barang/' . $foto) ? base_url('uploads/barang/' . $foto) : null;
    }
}

if (! function_exists('is_admin')) {
    function is_admin(): bool
    {
        return session('role') === 'admin';
    }
}

if (! function_exists('label_metode')) {
    function label_metode(?string $metode): string
    {
        return ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'debit' => 'Kartu Debit'][$metode] ?? '-';
    }
}

if (! function_exists('kode_pembelian')) {
    /** 7 -> "PB-0007" */
    function kode_pembelian($id): string
    {
        return 'PB-' . str_pad((string) (int) $id, 4, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('margin_persen')) {
    /** Laba dibagi omzet, dalam persen (0 bila omzet 0). */
    function margin_persen($laba, $omzet): float
    {
        return (float) $omzet > 0 ? round(((float) $laba / (float) $omzet) * 100, 1) : 0.0;
    }
}
