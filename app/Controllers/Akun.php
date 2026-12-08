<?php

namespace App\Controllers;

use App\Models\UserModel;

/** Halaman "Akun saya": ganti password sendiri. */
class Akun extends BaseController
{
    public function password(): string
    {
        return view('akun/password', ['title' => 'Ganti Password', 'active' => '']);
    }

    public function simpanPassword()
    {
        $rules = [
            'password_lama'    => ['label' => 'Password lama',    'rules' => 'required'],
            'password_baru'    => ['label' => 'Password baru',    'rules' => 'required|min_length[8]|max_length[72]'],
            'password_ulangi'  => ['label' => 'Ulangi password',  'rules' => 'required|matches[password_baru]'],
        ];
        $messages = [
            'password_lama'   => ['required' => 'Password lama wajib diisi.'],
            'password_baru'   => ['required' => 'Password baru wajib diisi.', 'min_length' => 'Password baru minimal 8 karakter.', 'max_length' => 'Password baru maksimal 72 karakter.'],
            'password_ulangi' => ['required' => 'Ulangi password baru.', 'matches' => 'Ulangi password tidak sama dengan password baru.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $model = new UserModel();
        $user  = $model->find(session('id_user'));
        if (! $user || ! password_verify((string) $this->request->getPost('password_lama'), $user['password'])) {
            return redirect()->back()->with('errors', ['password_lama' => 'Password lama salah.']);
        }

        $baru = (string) $this->request->getPost('password_baru');
        if ($baru === (string) $this->request->getPost('password_lama')) {
            return redirect()->back()->with('errors', ['password_baru' => 'Password baru harus berbeda dari password lama.']);
        }

        $model->update($user['id_user'], ['password' => password_hash($baru, PASSWORD_DEFAULT)]);
        session()->set('default_pw', false);

        return redirect()->to('/')->with('success', 'Password berhasil diganti.');
    }
}
