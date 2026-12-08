<?php

namespace App\Controllers;

use App\Models\CustomerModel;

class Customer extends BaseController
{
    private CustomerModel $model;

    private array $rules = [
        'nama_customer' => ['label' => 'Nama customer', 'rules' => 'required|min_length[3]|max_length[100]'],
        'alamat'        => ['label' => 'Alamat',        'rules' => 'permit_empty|max_length[150]'],
        'hp'            => ['label' => 'No. HP',        'rules' => 'permit_empty|max_length[20]|regex_match[/^[0-9+\-\s()]{6,20}$/]'],
    ];

    private array $messages = [
        'nama_customer' => [
            'required'   => 'Nama customer wajib diisi.',
            'min_length' => 'Nama customer minimal 3 karakter.',
            'max_length' => 'Nama customer maksimal 100 karakter.',
        ],
        'alamat' => ['max_length' => 'Alamat maksimal 150 karakter.'],
        'hp'     => [
            'max_length'  => 'No. HP maksimal 20 karakter.',
            'regex_match' => 'No. HP hanya boleh berisi angka, spasi, +, -, dan tanda kurung (6–20 karakter).',
        ],
    ];

    public function __construct()
    {
        $this->model = new CustomerModel();
    }

    public function index(): string
    {
        $q         = trim((string) $this->request->getGet('q'));
        $customers = $this->model->withStats($q)->paginate(config('Toko')->perPage);

        return view('customer/index', [
            'title'     => 'Data Customer',
            'active'    => 'customer',
            'customers' => $customers,
            'pager'     => $this->model->pager,
            'q'         => $q,
        ]);
    }

    public function create(): string
    {
        return view('customer/form', [
            'title'    => 'Tambah Customer',
            'active'   => 'customer',
            'customer' => null,
        ]);
    }

    public function store()
    {
        if (! $this->validate($this->rules, $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->insert($this->request->getPost(['nama_customer', 'alamat', 'hp']));

        return redirect()->to('/customer')->with('success', 'Customer berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $customer = $this->model->find($id);
        if (! $customer) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Customer tidak ditemukan.');
        }

        return view('customer/form', [
            'title'    => 'Edit Customer',
            'active'   => 'customer',
            'customer' => $customer,
        ]);
    }

    public function update(int $id)
    {
        if (! $this->model->find($id)) {
            return redirect()->to('/customer')->with('error', 'Customer tidak ditemukan.');
        }
        if (! $this->validate($this->rules, $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->update($id, $this->request->getPost(['nama_customer', 'alamat', 'hp']));

        return redirect()->to('/customer')->with('success', 'Data customer berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $dipakai = db_connect()->table('transaksi')->where('id_customer', $id)->countAllResults();
        if ($dipakai > 0) {
            return redirect()->to('/customer')->with('error', "Customer tidak bisa dihapus karena memiliki {$dipakai} transaksi.");
        }

        $this->model->delete($id);

        return redirect()->to('/customer')->with('success', 'Customer berhasil dihapus.');
    }
}
