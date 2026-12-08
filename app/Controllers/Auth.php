<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    /** Hash dummy agar waktu proses sama baik user ada maupun tidak (anti user-enumeration). */
    private const DUMMY_HASH = '$2y$10$3Bg2qDldFljDk5o.z4yZJOF0Ytf.TaUwhwLyqeJbTlCSPKqTBI2dC';

    public function index()
    {
        if (session()->get('logged_in')) {
            return redirect()->to(site_url('/'));
        }

        return view('auth/login', ['title' => 'Login']);
    }

    public function attempt()
    {
        // Batasi percobaan login: maksimal 5 kali per menit per alamat IP.
        $throttler = service('throttler');
        if ($throttler->check('login_' . md5($this->request->getIPAddress()), 5, MINUTE) === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . $throttler->getTokenTime() . ' detik.');
        }

        $rules = [
            'username' => 'required|max_length[50]',
            'password' => 'required|max_length[255]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        $user = (new UserModel())->findByUsername($username);
        $ok   = password_verify($password, $user['password'] ?? self::DUMMY_HASH);

        if (! $user || ! $ok) {
            // Pesan sengaja dibuat umum: tidak membocorkan apakah username ada.
            return redirect()->back()->withInput()->with('error', 'Username atau password salah.');
        }

        // Cegah session fixation, lalu simpan data login.
        $redirect = session()->get('redirect_url');
        session()->regenerate();
        session()->set([
            'logged_in'  => true,
            'id_user'    => (int) $user['id_user'],
            'nama'       => $user['nama'],
            'username'   => $user['username'],
            'role'       => $user['role'] ?? 'kasir',
            // Peringatkan bila masih memakai password bawaan.
            'default_pw' => $password === 'admin123',
        ]);

        return redirect()->to($redirect ?: site_url('/'));
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to(site_url('login'));
    }
}
