<?php

use App\Libraries\PembelianService;
use App\Libraries\TransaksiService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Stok masuk, rata-rata harga beli, pembatalan, dan modal yang tersimpan saat barang terjual.
 *
 * @internal
 */
final class PembelianServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $DBGroup     = 'tests';
    protected $namespace   = 'App';
    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;

    private PembelianService $beli;
    private TransaksiService $jual;

    protected function setUp(): void
    {
        parent::setUp();
        helper('pakaian');

        $this->db->table('users')->insert(['id_user' => 1, 'nama' => 'Admin', 'username' => 'admin', 'password' => 'x', 'role' => 'admin']);
        $this->db->table('supplier')->insert(['id_supplier' => 1, 'nama_supplier' => 'CV Uji']);
        $this->db->table('customer')->insert(['id_customer' => 1, 'nama_customer' => 'Budi']);
        $this->db->table('barang')->insertBatch([
            ['id_barang' => 1, 'nama_barang' => 'Kaos',   'harga' => 100000, 'diskon' => 0, 'harga_beli' => 50000, 'stok' => 10],
            ['id_barang' => 2, 'nama_barang' => 'Kemeja', 'harga' => 200000, 'diskon' => 0, 'harga_beli' => 0,     'stok' => 0],
        ]);
        $this->beli = new PembelianService($this->db);
        $this->jual = new TransaksiService($this->db);
    }

    private function head(): array
    {
        return ['tanggal' => '2026-10-21', 'id_supplier' => 1, 'no_faktur' => 'F-1', 'catatan' => ''];
    }

    private function barang(int $id): array
    {
        return $this->db->table('barang')->where('id_barang', $id)->get()->getRowArray();
    }

    public function testRataRataTertimbang(): void
    {
        $this->assertSame(60000.0, PembelianService::rataRata(10, 50000, 10, 70000));
        $this->assertSame(80000.0, PembelianService::rataRata(0, 12345, 5, 80000));    // stok lama 0 -> harga lama diabaikan
        $this->assertSame(66666.67, PembelianService::rataRata(10, 50000, 5, 100000));
    }

    public function testGabungBarisSamaTertimbang(): void
    {
        $h = PembelianService::gabung([
            ['id_barang' => 1, 'jumlah' => 2, 'harga_beli' => 10000],
            ['id_barang' => 1, 'jumlah' => 3, 'harga_beli' => 20000],
            ['id_barang' => 0, 'jumlah' => 5, 'harga_beli' => 1],     // dibuang
            ['id_barang' => 2, 'jumlah' => 0, 'harga_beli' => 1],     // dibuang
        ]);
        $this->assertSame([1], array_keys($h));
        $this->assertSame(5, $h[1]['jumlah']);
        $this->assertSame(16000.0, $h[1]['harga_beli']);
        $this->assertSame(80000.0, $h[1]['total']);
    }

    public function testSimpanMenambahStokDanMenghitungRataRata(): void
    {
        $r = $this->beli->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 10, 'harga_beli' => 70000]], 1);

        $this->assertTrue($r['ok']);
        $b = $this->barang(1);
        $this->assertSame(20, (int) $b['stok']);
        $this->assertSame(60000.0, (float) $b['harga_beli']);   // (10x50.000 + 10x70.000) / 20

        $d = $this->db->table('detail_pembelian')->where('id_pembelian', $r['id'])->get()->getRowArray();
        $this->assertSame(700000.0, (float) $d['total']);
        $this->assertSame('1', (string) $this->db->table('pembelian')->where('id_pembelian', $r['id'])->get()->getRow()->id_user);
    }

    public function testBarangStokNolMemakaiHargaBaruLangsung(): void
    {
        $this->beli->simpan($this->head(), [['id_barang' => 2, 'jumlah' => 5, 'harga_beli' => 80000]], 1);

        $b = $this->barang(2);
        $this->assertSame(5, (int) $b['stok']);
        $this->assertSame(80000.0, (float) $b['harga_beli']);
    }

    public function testKosongDitolak(): void
    {
        $r = $this->beli->simpan($this->head(), [['id_barang' => '', 'jumlah' => 3, 'harga_beli' => 1000]], 1);

        $this->assertFalse($r['ok']);
        $this->assertSame(0, $this->db->table('pembelian')->countAllResults());
    }

    public function testBarangTidakAdaMembatalkanSemua(): void
    {
        $r = $this->beli->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 5, 'harga_beli' => 60000], ['id_barang' => 999, 'jumlah' => 1, 'harga_beli' => 1]], 1);

        $this->assertFalse($r['ok']);
        $this->assertSame(10, (int) $this->barang(1)['stok']);   // barang 1 TIDAK ikut bertambah
        $this->assertSame(0, $this->db->table('pembelian')->countAllResults());
    }

    public function testBatalMengurangiStokDanMengembalikanRataRata(): void
    {
        $r = $this->beli->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 10, 'harga_beli' => 70000]], 1);

        $b = $this->beli->batal($r['id'], 'salah input');
        $this->assertTrue($b['ok']);

        $brg = $this->barang(1);
        $this->assertSame(10, (int) $brg['stok']);
        $this->assertSame(50000.0, (float) $brg['harga_beli']);   // kembali ke semula
        $p = $this->db->table('pembelian')->where('id_pembelian', $r['id'])->get()->getRowArray();
        $this->assertSame('batal', $p['status']);
        $this->assertSame('salah input', $p['alasan_batal']);

        $this->assertFalse($this->beli->batal($r['id'], 'lagi')['ok']);   // tidak bisa dua kali
        $this->assertSame(10, (int) $this->barang(1)['stok']);
    }

    public function testBatalDitolakBilaBarangSudahTerjual(): void
    {
        $r = $this->beli->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 10, 'harga_beli' => 70000]], 1);   // stok 20
        $this->jual->simpan(['tanggal' => '2026-10-21', 'id_customer' => 1, 'metode_bayar' => 'tunai', 'status_bayar' => 'lunas', 'catatan' => ''], [['id_barang' => 1, 'jumlah' => 15]], 1);   // stok 5

        $b = $this->beli->batal($r['id'], 'coba');

        $this->assertFalse($b['ok']);
        $this->assertStringContainsString('sudah terjual', $b['error']);
        $this->assertSame(5, (int) $this->barang(1)['stok']);
        $this->assertSame('selesai', $this->db->table('pembelian')->where('id_pembelian', $r['id'])->get()->getRow()->status);
    }

    public function testHapusHanyaBilaSudahBatal(): void
    {
        $r = $this->beli->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 1, 'harga_beli' => 50000]], 1);

        $this->assertFalse($this->beli->hapus($r['id'])['ok']);
        $this->beli->batal($r['id'], 'tes');
        $this->assertTrue($this->beli->hapus($r['id'])['ok']);
        $this->assertSame(0, $this->db->table('detail_pembelian')->countAllResults());   // rincian ikut terhapus
    }

    public function testModalTersimpanSaatTerjualDanTidakBerubahKemudian(): void
    {
        $this->beli->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 10, 'harga_beli' => 70000]], 1);   // rata-rata 60.000
        $j = $this->jual->simpan(['tanggal' => '2026-10-21', 'id_customer' => 1, 'metode_bayar' => 'tunai', 'status_bayar' => 'lunas', 'catatan' => ''], [['id_barang' => 1, 'jumlah' => 2]], 1);

        $modal = (float) $this->db->table('detail_transaksi')->where('nomor', $j['nomor'])->get()->getRow()->harga_beli;
        $this->assertSame(60000.0, $modal);

        // stok masuk berikutnya mengubah rata-rata barang, tetapi bukan modal penjualan yang sudah terjadi
        $this->beli->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 10, 'harga_beli' => 120000]], 1);
        $this->assertNotSame(60000.0, (float) $this->barang(1)['harga_beli']);
        $modalLagi = (float) $this->db->table('detail_transaksi')->where('nomor', $j['nomor'])->get()->getRow()->harga_beli;
        $this->assertSame(60000.0, $modalLagi);
    }

    public function testEditTransaksiMempertahankanModalLamaDanBarangBaruMemakaiModalSekarang(): void
    {
        $this->beli->simpan($this->head(), [['id_barang' => 2, 'jumlah' => 10, 'harga_beli' => 90000]], 1);   // kemeja modal 90.000
        $j = $this->jual->simpan(['tanggal' => '2026-10-21', 'id_customer' => 1, 'metode_bayar' => 'tunai', 'status_bayar' => 'lunas', 'catatan' => ''], [['id_barang' => 1, 'jumlah' => 1]], 1);   // kaos modal 50.000

        $this->db->table('barang')->where('id_barang', 1)->update(['harga_beli' => 55000]);   // modal kaos berubah setelah dijual
        $u = $this->jual->update($j['nomor'], ['tanggal' => '2026-10-21', 'id_customer' => 1, 'metode_bayar' => 'tunai', 'status_bayar' => 'lunas', 'catatan' => ''],
            [['id_barang' => 1, 'jumlah' => 2], ['id_barang' => 2, 'jumlah' => 1]]);
        $this->assertTrue($u['ok']);

        $kaos   = $this->db->table('detail_transaksi')->where('nomor', $j['nomor'])->where('id_barang', 1)->get()->getRow();
        $kemeja = $this->db->table('detail_transaksi')->where('nomor', $j['nomor'])->where('id_barang', 2)->get()->getRow();
        $this->assertSame(50000.0, (float) $kaos->harga_beli);     // tetap modal saat pertama dijual
        $this->assertSame(90000.0, (float) $kemeja->harga_beli);   // baris baru: modal saat ini
    }
}
