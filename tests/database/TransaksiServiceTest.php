<?php

use App\Libraries\TransaksiService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Menguji logika transaksi pada database MySQL/MariaDB sungguhan (grup 'tests').
 * Persiapan sekali saja:  CREATE DATABASE db_pakaian_test;
 *
 * @internal
 */
final class TransaksiServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $DBGroup     = 'tests';
    protected $namespace   = 'App';
    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;

    private TransaksiService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        helper('pakaian');

        $this->db->table('users')->insert(['id_user' => 1, 'nama' => 'Admin', 'username' => 'admin', 'password' => 'x', 'role' => 'admin']);
        $this->db->table('customer')->insert(['id_customer' => 1, 'nama_customer' => 'Budi']);
        $this->db->table('barang')->insertBatch([
            ['id_barang' => 1, 'nama_barang' => 'Kaos',   'harga' => 100000, 'diskon' => 0,  'stok' => 10],
            ['id_barang' => 2, 'nama_barang' => 'Kemeja', 'harga' => 200000, 'diskon' => 10, 'stok' => 5],
        ]);
        $this->svc = new TransaksiService($this->db);
    }

    private function head(string $tanggal = '2026-10-21', string $bayar = 'lunas'): array
    {
        return ['tanggal' => $tanggal, 'id_customer' => 1, 'metode_bayar' => 'tunai', 'status_bayar' => $bayar, 'catatan' => ''];
    }

    private function stok(int $id): int
    {
        return (int) $this->db->table('barang')->where('id_barang', $id)->get()->getRow()->stok;
    }

    public function testSimpanMengurangiStokDanMenyimpanSnapshot(): void
    {
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 3], ['id_barang' => 2, 'jumlah' => 2]], 1);

        $this->assertTrue($r['ok']);
        $this->assertSame('0001/10', $r['nomor']);
        $this->assertSame(7, $this->stok(1));
        $this->assertSame(3, $this->stok(2));

        $trx = $this->db->table('transaksi')->where('nomor', $r['nomor'])->get()->getRowArray();
        $this->assertSame('selesai', $trx['status']);
        $this->assertSame('1', (string) $trx['id_user']);

        $d2 = $this->db->table('detail_transaksi')->where('id_barang', 2)->get()->getRowArray();
        $this->assertSame(200000.0, (float) $d2['harga_satuan']);
        $this->assertSame(10.0, (float) $d2['diskon']);
        $this->assertSame(360000.0, (float) $d2['total']);   // 200000 x 0.9 x 2
    }

    public function testBarangSamaDigabung(): void
    {
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 2], ['id_barang' => 1, 'jumlah' => 3]], 1);

        $this->assertTrue($r['ok']);
        $this->assertSame(1, $this->db->table('detail_transaksi')->where('nomor', $r['nomor'])->countAllResults());
        $this->assertSame(5, $this->stok(1));
    }

    public function testStokKurangMenggagalkanSemuaTanpaEfekSamping(): void
    {
        // barang 1 cukup (3 dari 10) tetapi barang 2 kurang (6 dari 5) -> seluruh transaksi harus batal
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 3], ['id_barang' => 2, 'jumlah' => 6]], 1);

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Kemeja', $r['error']);
        $this->assertSame(10, $this->stok(1));
        $this->assertSame(5, $this->stok(2));
        $this->assertSame(0, $this->db->table('transaksi')->countAllResults());
        $this->assertSame(0, $this->db->table('detail_transaksi')->countAllResults());
    }

    public function testRincianLamaTidakBerubahWalauHargaBarangNaik(): void
    {
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 2]], 1);
        $this->db->table('barang')->where('id_barang', 1)->update(['harga' => 999000]);

        $detail = (new \App\Models\DetailTransaksiModel())->byNomor($r['nomor']);
        $this->assertSame(100000.0, (float) $detail[0]['harga']);   // snapshot, bukan 999000
        $this->assertSame(200000.0, (float) $detail[0]['total']);
    }

    public function testNomorMengikutiBulanTanggalDanUrutan(): void
    {
        $a = $this->svc->simpan($this->head('2026-10-21'), [['id_barang' => 1, 'jumlah' => 1]], 1);
        $b = $this->svc->simpan($this->head('2026-12-05'), [['id_barang' => 1, 'jumlah' => 1]], 1);

        $this->assertSame('0001/10', $a['nomor']);
        $this->assertSame('0002/12', $b['nomor']);
    }

    public function testBatalMengembalikanStokDanTidakBisaDuaKali(): void
    {
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 4], ['id_barang' => 2, 'jumlah' => 2]], 1);
        $this->assertSame(6, $this->stok(1));

        $b = $this->svc->batal($r['nomor'], 'customer batal');
        $this->assertTrue($b['ok']);
        $this->assertSame(10, $this->stok(1));
        $this->assertSame(5, $this->stok(2));

        $trx = $this->db->table('transaksi')->where('nomor', $r['nomor'])->get()->getRowArray();
        $this->assertSame('batal', $trx['status']);
        $this->assertSame('customer batal', $trx['alasan_batal']);
        $this->assertNotEmpty($trx['dibatalkan_pada']);

        $lagi = $this->svc->batal($r['nomor'], 'sekali lagi');
        $this->assertFalse($lagi['ok']);
        $this->assertSame(10, $this->stok(1));   // stok tidak bertambah dua kali
    }

    public function testUpdateMenyesuaikanStokDanMempertahankanHargaLama(): void
    {
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 4]], 1);   // stok1 = 6
        $this->db->table('barang')->where('id_barang', 1)->update(['harga' => 500000]);   // harga naik setelah transaksi

        // ubah: barang 1 jadi 7 (tambah 3), tambah barang 2 x1
        $u = $this->svc->update($r['nomor'], $this->head(), [['id_barang' => 1, 'jumlah' => 7], ['id_barang' => 2, 'jumlah' => 1]]);

        $this->assertTrue($u['ok']);
        $this->assertSame(3, $this->stok(1));   // 10 - 7
        $this->assertSame(4, $this->stok(2));   // 5 - 1

        $d1 = $this->db->table('detail_transaksi')->where('nomor', $r['nomor'])->where('id_barang', 1)->get()->getRowArray();
        $this->assertSame(100000.0, (float) $d1['harga_satuan']);   // tetap harga saat transaksi dibuat
        $this->assertSame(700000.0, (float) $d1['total']);
    }

    public function testUpdateGagalMembatalkanSemuaPerubahan(): void
    {
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 4]], 1);   // stok1 = 6

        // diminta 11 padahal total yang bisa tersedia untuk nota ini = 6 + 4 = 10
        $u = $this->svc->update($r['nomor'], $this->head(), [['id_barang' => 1, 'jumlah' => 11]]);

        $this->assertFalse($u['ok']);
        $this->assertSame(6, $this->stok(1));
        $d = $this->db->table('detail_transaksi')->where('nomor', $r['nomor'])->get()->getRowArray();
        $this->assertSame('4', (string) $d['jumlah']);
    }

    public function testTransaksiBatalTidakBisaDiedit(): void
    {
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 1]], 1);
        $this->svc->batal($r['nomor'], 'salah input');

        $u = $this->svc->update($r['nomor'], $this->head(), [['id_barang' => 1, 'jumlah' => 2]]);
        $this->assertFalse($u['ok']);
    }

    public function testHapusHanyaUntukTransaksiBatal(): void
    {
        $r = $this->svc->simpan($this->head(), [['id_barang' => 1, 'jumlah' => 1]], 1);

        $this->assertFalse($this->svc->hapus($r['nomor'])['ok']);          // masih aktif -> ditolak
        $this->svc->batal($r['nomor'], 'tes');
        $this->assertTrue($this->svc->hapus($r['nomor'])['ok']);           // sudah batal -> boleh
        $this->assertSame(0, $this->db->table('detail_transaksi')->countAllResults());   // rincian ikut terhapus
        $this->assertSame(10, $this->stok(1));
    }

    public function testTandaiLunas(): void
    {
        $r = $this->svc->simpan($this->head('2026-10-21', 'belum'), [['id_barang' => 1, 'jumlah' => 1]], 1);

        $this->assertTrue($this->svc->tandaiLunas($r['nomor']));
        $this->assertSame('lunas', $this->db->table('transaksi')->where('nomor', $r['nomor'])->get()->getRow()->status_bayar);
    }
}
