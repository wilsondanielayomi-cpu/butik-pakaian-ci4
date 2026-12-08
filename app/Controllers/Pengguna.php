<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Manajemen pengguna (khusus admin). */
class Pengguna extends BaseController
{
    private UserModel $model;

    public function __construct()
    {
        $this->model = new UserModel();
    }

    public function index(): string
    {
        return view('pengguna/index', [
            'title'    => 'Pengguna',
            'active'   => 'pengguna',
            'pengguna' => $this->model->withStats(),
        ]);
    }

    public function create(): string
    {
        return view('pengguna/form', ['title' => 'Tambah Pengguna', 'active' => 'pengguna', 'user' => null]);
    }

    public function store()
    {
        $rules = $this->rules(null) + [
            'password'        => ['label' => 'Password', 'rules' => 'required|min_length[8]|max_length[72]'],
            'password_ulangi' => ['label' => 'Ulangi password', 'rules' => 'required|matches[password]'],
        ];
        if (! $this->validate($rules, $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->insert([
            'nama'     => trim((string) $this->request->getPost('nama')),
            'username' => strtolower(trim((string) $this->request->getPost('username'))),
            'role'     => $this->request->getPost('role'),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);

        return redirect()->to('/pengguna')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        return view('pengguna/form', ['title' => 'Edit Pengguna', 'active' => 'pengguna', 'user' => $this->ambil($id)]);
    }

    public function update(int $id)
    {
        $user  = $this->ambil($id);
        $rules = $this->rules($id);

        // Password hanya divalidasi bila diisi (kosong = tidak diganti).
        $passwordBaru = (string) $this->request->getPost('password');
        if ($passwordBaru !== '') {
            $rules['password']        = ['label' => 'Password', 'rules' => 'min_length[8]|max_length[72]'];
            $rules['password_ulangi'] = ['label' => 'Ulangi password', 'rules' => 'required|matches[password]'];
        }
        if (! $this->validate($rules, $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role = $this->request->getPost('role');
        if ($id === (int) session('id_user') && $role !== $user['role']) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak bisa mengubah peran akun Anda sendiri.');
        }
        if ($user['role'] === 'admin' && $role !== 'admin' && $this->model->jumlahAdmin() <= 1) {
            return redirect()->back()->withInput()->with('error', 'Harus ada minimal satu admin.');
        }

        $data = [
            'nama'     => trim((string) $this->request->getPost('nama')),
            'username' => strtolower(trim((string) $this->request->getPost('username'))),
            'role'     => $role,
        ];
        if ($passwordBaru !== '') {
            $data['password'] = password_hash($passwordBaru, PASSWORD_DEFAULT);
        }
        $this->model->update($id, $data);

        if ($id === (int) session('id_user')) {
            session()->set(['nama' => $data['nama'], 'username' => $data['username']]);
        }

        return redirect()->to('/pengguna')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $user = $this->ambil($id);

        if ($id === (int) session('id_user')) {
            return redirect()->to('/pengguna')->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }
        if ($user['role'] === 'admin' && $this->model->jumlahAdmin() <= 1) {
            return redirect()->to('/pengguna')->with('error', 'Admin terakhir tidak bisa dihapus.');
        }

        $this->model->delete($id);

        return redirect()->to('/pengguna')->with('success', 'Pengguna berhasil dihapus. Riwayat transaksinya tetap tersimpan.');
    }

    /* ------------------------------------------------------------------ */

    private function ambil(int $id): array
    {
        $user = $this->model->find($id);
        if (! $user) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        return $user;
    }

    private function rules(?int $id): array
    {
        $unik = $id === null ? 'is_unique[users.username]' : "is_unique[users.username,id_user,{$id}]";

        return [
            'nama'     => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[100]'],
            'username' => ['label' => 'Username', 'rules' => "required|alpha_dash|min_length[3]|max_length[50]|{$unik}"],
            'role'     => ['label' => 'Peran', 'rules' => 'required|in_list[admin,kasir]'],
        ];
    }

    private function messages(): array
    {
        return [
            'nama'     => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.', 'max_length' => 'Nama maksimal 100 karakter.'],
            'username' => [
                'required' => 'Username wajib diisi.', 'alpha_dash' => 'Username hanya boleh huruf, angka, _ dan -.',
                'min_length' => 'Username minimal 3 karakter.', 'max_length' => 'Username maksimal 50 karakter.',
                'is_unique' => 'Username sudah dipakai.',
            ],
            'role'            => ['required' => 'Peran wajib dipilih.', 'in_list' => 'Peran tidak valid.'],
            'password'        => ['required' => 'Password wajib diisi.', 'min_length' => 'Password minimal 8 karakter.', 'max_length' => 'Password maksimal 72 karakter.'],
            'password_ulangi' => ['required' => 'Ulangi password.', 'matches' => 'Ulangi password tidak sama.'],
        ];
    }
}
