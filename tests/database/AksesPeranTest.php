<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Memastikan login & pembatasan peran bekerja pada tingkat rute.
 *
 * @internal
 */
final class AksesPeranTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $DBGroup   = 'tests';
    protected $namespace = 'App';
    protected $migrate   = true;
    protected $refresh   = true;

    private function sesi(string $role): array
    {
        return ['logged_in' => true, 'id_user' => 1, 'nama' => 'Tes', 'username' => 'tes', 'role' => $role, 'default_pw' => false];
    }

    public function testTamuDiarahkanKeLogin(): void
    {
        foreach (['/', '/transaksi', '/barang', '/customer', '/laporan', '/pengguna', '/supplier', '/pembelian'] as $url) {
            $res = $this->get($url);
            $res->assertRedirectTo(site_url('login'));
        }
    }

    public function testHalamanLoginBisaDiaksesTamu(): void
    {
        $this->get('login')->assertOK();
    }

    public function testKasirDitolakDiHalamanAdmin(): void
    {
        foreach (['/laporan', '/pengguna', '/pengguna/create', '/barang/create', '/supplier', '/supplier/create', '/pembelian', '/pembelian/create'] as $url) {
            $res = $this->withSession($this->sesi('kasir'))->get($url);
            $res->assertRedirectTo(site_url('/'));
        }
    }

    public function testKasirBolehDiHalamanTransaksiDanBarang(): void
    {
        $this->withSession($this->sesi('kasir'))->get('/transaksi')->assertOK();
        $this->withSession($this->sesi('kasir'))->get('/barang')->assertOK();
        $this->withSession($this->sesi('kasir'))->get('/transaksi/create')->assertOK();
    }

    public function testAdminBolehDiHalamanAdmin(): void
    {
        foreach (['/laporan', '/pengguna', '/barang/create', '/supplier', '/supplier/create', '/pembelian', '/pembelian/create'] as $url) {
            $this->withSession($this->sesi('admin'))->get($url)->assertOK();
        }
    }
}
