<?php

namespace App\Controllers;

use App\Models\BarangModel;
use App\Models\TransaksiModel;

class Home extends BaseController
{
    public function index(): string
    {
        $db   = db_connect();
        $toko = config('Toko');

        // Semua angka penjualan hanya menghitung transaksi yang TIDAK dibatalkan.
        $omzet = $db->query("SELECT COALESCE(SUM(d.total),0) AS omzet FROM detail_transaksi d JOIN transaksi t ON t.nomor = d.nomor WHERE t.status = 'selesai'")->getRow()->omzet;

        // Omzet 6 bulan terakhir yang memiliki data
        $bulanan = $db->query(
            "SELECT DATE_FORMAT(t.tanggal, '%Y-%m') AS bulan,
                    SUM(d.total) AS omzet,
                    COUNT(DISTINCT t.nomor) AS jml_transaksi
             FROM transaksi t
             JOIN detail_transaksi d ON d.nomor = t.nomor
             WHERE t.status = 'selesai'
             GROUP BY DATE_FORMAT(t.tanggal, '%Y-%m')
             ORDER BY bulan DESC
             LIMIT 6"
        )->getResultArray();
        $bulanan = array_reverse($bulanan);

        // 5 barang terlaris
        $terlaris = $db->query(
            "SELECT b.nama_barang, SUM(d.jumlah) AS qty
             FROM detail_transaksi d
             JOIN transaksi t ON t.nomor = d.nomor AND t.status = 'selesai'
             JOIN barang b ON b.id_barang = d.id_barang
             GROUP BY b.id_barang, b.nama_barang
             ORDER BY qty DESC
             LIMIT 5"
        )->getResultArray();

        $belumLunas = $db->query(
            "SELECT COUNT(DISTINCT t.nomor) AS jml, COALESCE(SUM(d.total),0) AS nominal
             FROM transaksi t JOIN detail_transaksi d ON d.nomor = t.nomor
             WHERE t.status = 'selesai' AND t.status_bayar = 'belum'"
        )->getRowArray();

        return view('dashboard', [
            'title'          => 'Dashboard',
            'active'         => 'dashboard',
            'totalCustomer'  => $db->table('customer')->countAllResults(),
            'totalBarang'    => $db->table('barang')->countAllResults(),
            'totalTransaksi' => $db->table('transaksi')->where('status', 'selesai')->countAllResults(),
            'omzet'          => $omzet,
            'bulanan'        => $bulanan,
            'terlaris'       => $terlaris,
            'belumLunas'     => $belumLunas,
            'stokMenipis'    => (new BarangModel())->stokMenipis($toko->stokMenipis),
            'batasStok'      => $toko->stokMenipis,
            'terbaru'        => (new TransaksiModel())->terbaru(5),
        ]);
    }
}
