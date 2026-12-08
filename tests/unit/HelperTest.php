<?php

use App\Libraries\TransaksiService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class HelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('pakaian');
    }

    public function testHargaAkhirDanTotal(): void
    {
        $this->assertSame(157500.0, harga_akhir(175000, 10));
        $this->assertSame(315000.0, hitung_total(175000, 10, 2));
        $this->assertSame(212500.0, hitung_total(250000, 15, 1));
        $this->assertSame(0.0, hitung_total(100000, 100, 3));
    }

    public function testPersen(): void
    {
        $this->assertSame('10', persen(10.00));
        $this->assertSame('7,5', persen(7.5));
        $this->assertSame('0', persen(0));
    }

    public function testNomorTransaksiMemakaiBulanDariTanggal(): void
    {
        $this->assertSame('0009/10', nomor_transaksi(9, '2026-10-21'));
        $this->assertSame('0012/01', nomor_transaksi(12, '2027-01-03'));
        $this->assertSame('1234/05', nomor_transaksi(1234, '2026-05-30'));
    }

    public function testKodePembelianDanMargin(): void
    {
        $this->assertSame('PB-0007', kode_pembelian(7));
        $this->assertSame('PB-0123', kode_pembelian('123'));
        $this->assertSame(39.6, margin_persen(2187000, 5522000));
        $this->assertSame(0.0, margin_persen(100, 0));
    }

    public function testGabungBarisBarangYangSama(): void
    {
        $hasil = TransaksiService::gabung([
            ['id_barang' => '3', 'jumlah' => '2'],
            ['id_barang' => '5', 'jumlah' => '1'],
            ['id_barang' => '3', 'jumlah' => '4'],
            ['id_barang' => '',  'jumlah' => '9'],   // kosong -> dibuang
            ['id_barang' => '7', 'jumlah' => '0'],   // jumlah 0 -> dibuang
            ['id_barang' => '8', 'jumlah' => '-2'],  // negatif -> dibuang
        ]);

        $this->assertSame([3 => 6, 5 => 1], $hasil);
    }
}
