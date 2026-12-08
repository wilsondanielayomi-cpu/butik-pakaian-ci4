<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Memblokir akses ke halaman mana pun bila pengguna belum login.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('logged_in')) {
            return null;
        }

        // Ingat halaman tujuan (hanya untuk GET) agar setelah login langsung ke sana.
        if ($request->is('get')) {
            session()->set('redirect_url', (string) current_url());
        }

        return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
