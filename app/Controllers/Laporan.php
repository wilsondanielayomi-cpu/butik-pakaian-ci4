<?php

namespace App\Controllers;

use App\Models\TransaksiModel;

class Laporan extends BaseController
{
    public function index(): string
    {
        [$dari, $sampai] = $this->periode();
        $db = db_connect();

        // omzet, HPP (modal barang yang terjual), dan laba kotor — hanya transaksi yang tidak dibatalkan
        $ringkas = $db->query(
            "SELECT COUNT(DISTINCT t.nomor) AS jml_transaksi, COALESCE(SUM(d.jumlah),0) AS qty,
                    COALESCE(SUM(d.total),0) AS omzet, COALESCE(SUM(d.harga_beli * d.jumlah),0) AS hpp
             FROM transaksi t JOIN detail_transaksi d ON d.nomor = t.nomor
             WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ?",
            [$dari, $sampai]
        )->getRowArray();
        $ringkas['laba']   = (float) $ringkas['omzet'] - (float) $ringkas['hpp'];
        $ringkas['margin'] = margin_persen($ringkas['laba'], $ringkas['omzet']);

        $tanpaModal = (int) $db->query(
            "SELECT COUNT(DISTINCT d.id_barang) AS n
             FROM detail_transaksi d JOIN transaksi t ON t.nomor = d.nomor
             WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ? AND d.harga_beli = 0",
            [$dari, $sampai]
        )->getRow()->n;

        $belanjaStok = $db->query(
            "SELECT COALESCE(SUM(dp.total),0) AS nominal
             FROM detail_pembelian dp JOIN pembelian p ON p.id_pembelian = dp.id_pembelian
             WHERE p.status = 'selesai' AND p.tanggal BETWEEN ? AND ?",
            [$dari, $sampai]
        )->getRow()->nominal;

        $belumLunas = $db->query(
            "SELECT COALESCE(SUM(d.total),0) AS nominal
             FROM transaksi t JOIN detail_transaksi d ON d.nomor = t.nomor
             WHERE t.status = 'selesai' AND t.status_bayar = 'belum' AND t.tanggal BETWEEN ? AND ?",
            [$dari, $sampai]
        )->getRow()->nominal;

        $dibatalkan = $db->table('transaksi')->where('status', 'batal')->where('tanggal >=', $dari)->where('tanggal <=', $sampai)->countAllResults();

        $perBarang = $db->query(
            "SELECT b.nama_barang, b.kategori, SUM(d.jumlah) AS qty, SUM(d.total) AS omzet,
                    SUM(d.total) - SUM(d.harga_beli * d.jumlah) AS laba
             FROM detail_transaksi d
             JOIN transaksi t ON t.nomor = d.nomor
             JOIN barang b ON b.id_barang = d.id_barang
             WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ?
             GROUP BY b.id_barang, b.nama_barang, b.kategori
             ORDER BY omzet DESC",
            [$dari, $sampai]
        )->getResultArray();

        $perMetode = $db->query(
            "SELECT t.metode_bayar, COUNT(DISTINCT t.nomor) AS jml, SUM(d.total) AS omzet
             FROM transaksi t JOIN detail_transaksi d ON d.nomor = t.nomor
             WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ?
             GROUP BY t.metode_bayar ORDER BY omzet DESC",
            [$dari, $sampai]
        )->getResultArray();

        $transaksi = (new TransaksiModel())->filtered(['status' => 'selesai', 'dari' => $dari, 'sampai' => $sampai])->findAll();

        return view('laporan/index', [
            'title'       => 'Laporan Penjualan',
            'active'      => 'laporan',
            'dari'        => $dari,
            'sampai'      => $sampai,
            'ringkas'     => $ringkas,
            'tanpaModal'  => $tanpaModal,
            'belanjaStok' => $belanjaStok,
            'belumLunas'  => $belumLunas,
            'dibatalkan'  => $dibatalkan,
            'perBarang'   => $perBarang,
            'perMetode'   => $perMetode,
            'transaksi'   => $transaksi,
            'toko'        => config('Toko'),
        ]);
    }

    /** Ekspor CSV (dibuka langsung di Excel): satu baris per barang pada transaksi yang tidak dibatalkan. */
    public function csv()
    {
        [$dari, $sampai] = $this->periode();

        $rows = db_connect()->query(
            "SELECT t.nomor, t.tanggal, c.nama_customer, COALESCE(u.nama,'-') AS kasir, b.nama_barang, COALESCE(b.kategori,'') AS kategori,
                    d.jumlah, d.harga_satuan, d.diskon, d.harga_beli, d.total, t.metode_bayar, t.status_bayar
             FROM transaksi t
             JOIN detail_transaksi d ON d.nomor = t.nomor
             JOIN barang b ON b.id_barang = d.id_barang
             JOIN customer c ON c.id_customer = t.id_customer
             LEFT JOIN users u ON u.id_user = t.id_user
             WHERE t.status = 'selesai' AND t.tanggal BETWEEN ? AND ?
             ORDER BY t.tanggal, t.nomor, d.id_detail",
            [$dari, $sampai]
        )->getResultArray();

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8 dengan benar
        $tulis = static fn (array $baris) => fputcsv($fh, $baris, ';', '"', '\\');

        $tulis(['Nomor', 'Tanggal', 'Customer', 'Kasir', 'Barang', 'Kategori', 'Jumlah', 'Harga Satuan', 'Diskon (%)', 'Modal Satuan', 'Total', 'Laba', 'Metode Bayar', 'Status Bayar']);
        foreach ($rows as $r) {
            $tulis([
                $r['nomor'], $r['tanggal'], $r['nama_customer'], $r['kasir'], $r['nama_barang'], $r['kategori'],
                (int) $r['jumlah'], (int) round($r['harga_satuan']), persen($r['diskon']), (int) round($r['harga_beli']),
                (int) round($r['total']), (int) round($r['total'] - ($r['harga_beli'] * $r['jumlah'])),
                label_metode($r['metode_bayar']), $r['status_bayar'] === 'lunas' ? 'Lunas' : 'Belum lunas',
            ]);
        }
        rewind($fh);
        $isi = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="laporan-penjualan_' . $dari . '_sd_' . $sampai . '.csv"')
            ->setBody($isi);
    }

    /** Periode dari query string; bawaan = awal bulan ini sampai hari ini. */
    private function periode(): array
    {
        $valid  = static fn ($t) => is_string($t) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t) !== false;
        $dari   = $this->request->getGet('dari');
        $sampai = $this->request->getGet('sampai');

        $dari   = $valid($dari) ? $dari : date('Y-m-01');
        $sampai = $valid($sampai) ? $sampai : date('Y-m-d');
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$dari, $sampai];
    }
}
