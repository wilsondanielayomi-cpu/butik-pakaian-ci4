<?php

namespace App\Controllers;

use App\Models\SupplierModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Data supplier / pemasok barang (khusus admin). */
class Supplier extends BaseController
{
    private SupplierModel $model;

    private array $rules = [
        'nama_supplier' => ['label' => 'Nama supplier', 'rules' => 'required|min_length[3]|max_length[100]'],
        'alamat'        => ['label' => 'Alamat',        'rules' => 'permit_empty|max_length[150]'],
        'hp'            => ['label' => 'No. HP',        'rules' => 'permit_empty|max_length[20]|regex_match[/^[0-9+\-\s()]{6,20}$/]'],
    ];

    private array $messages = [
        'nama_supplier' => [
            'required'   => 'Nama supplier wajib diisi.',
            'min_length' => 'Nama supplier minimal 3 karakter.',
            'max_length' => 'Nama supplier maksimal 100 karakter.',
        ],
        'alamat' => ['max_length' => 'Alamat maksimal 150 karakter.'],
        'hp'     => [
            'max_length'  => 'No. HP maksimal 20 karakter.',
            'regex_match' => 'No. HP hanya boleh berisi angka, spasi, +, -, dan tanda kurung (6–20 karakter).',
        ],
    ];

    public function __construct()
    {
        $this->model = new SupplierModel();
    }

    public function index(): string
    {
        $q    = trim((string) $this->request->getGet('q'));
        $rows = $this->model->withStats($q)->paginate(config('Toko')->perPage);

        return view('supplier/index', [
            'title'     => 'Supplier',
            'active'    => 'supplier',
            'suppliers' => $rows,
            'pager'     => $this->model->pager,
            'q'         => $q,
        ]);
    }

    public function create(): string
    {
        return view('supplier/form', ['title' => 'Tambah Supplier', 'active' => 'supplier', 'supplier' => null]);
    }

    public function store()
    {
        if (! $this->validate($this->rules, $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->insert($this->request->getPost(['nama_supplier', 'alamat', 'hp']));

        return redirect()->to('/supplier')->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        return view('supplier/form', ['title' => 'Edit Supplier', 'active' => 'supplier', 'supplier' => $this->ambil($id)]);
    }

    public function update(int $id)
    {
        $this->ambil($id);
        if (! $this->validate($this->rules, $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->update($id, $this->request->getPost(['nama_supplier', 'alamat', 'hp']));

        return redirect()->to('/supplier')->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $this->ambil($id);

        $dipakai = db_connect()->table('pembelian')->where('id_supplier', $id)->countAllResults();
        if ($dipakai > 0) {
            return redirect()->to('/supplier')->with('error', "Supplier tidak bisa dihapus karena memiliki {$dipakai} catatan stok masuk.");
        }

        $this->model->delete($id);

        return redirect()->to('/supplier')->with('success', 'Supplier berhasil dihapus.');
    }

    private function ambil(int $id): array
    {
        $row = $this->model->find($id);
        if (! $row) {
            throw PageNotFoundException::forPageNotFound('Supplier tidak ditemukan.');
        }

        return $row;
    }
}
