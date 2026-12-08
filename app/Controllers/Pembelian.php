<?php

namespace App\Controllers;

use App\Libraries\PembelianService;
use App\Models\BarangModel;
use App\Models\DetailPembelianModel;
use App\Models\PembelianModel;
use App\Models\SupplierModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Stok Masuk: pembelian barang dari supplier (khusus admin). */
class Pembelian extends BaseController
{
    private PembelianModel $model;
    private PembelianService $service;

    private array $rules = [
        'tanggal'     => ['label' => 'Tanggal',     'rules' => 'required|valid_date[Y-m-d]'],
        'id_supplier' => ['label' => 'Supplier',    'rules' => 'required|is_not_unique[supplier.id_supplier]'],
        'no_faktur'   => ['label' => 'No. faktur',  'rules' => 'permit_empty|max_length[50]'],
        'catatan'     => ['label' => 'Catatan',     'rules' => 'permit_empty|max_length[200]'],
    ];

    private array $messages = [
        'tanggal'     => ['required' => 'Tanggal wajib diisi.', 'valid_date' => 'Format tanggal tidak valid.'],
        'id_supplier' => ['required' => 'Supplier wajib dipilih.', 'is_not_unique' => 'Supplier tidak ditemukan.'],
        'no_faktur'   => ['max_length' => 'No. faktur maksimal 50 karakter.'],
        'catatan'     => ['max_length' => 'Catatan maksimal 200 karakter.'],
    ];

    public function __construct()
    {
        $this->model   = new PembelianModel();
        $this->service = new PembelianService();
    }

    public function index(): string
    {
        $filter = [
            'q'      => trim((string) $this->request->getGet('q')),
            'status' => in_array($this->request->getGet('status'), ['selesai', 'batal'], true) ? $this->request->getGet('status') : '',
        ];
        $rows = $this->model->filtered($filter)->paginate(config('Toko')->perPage);

        return view('pembelian/index', [
            'title'     => 'Stok Masuk',
            'active'    => 'pembelian',
            'pembelian' => $rows,
            'pager'     => $this->model->pager,
            'filter'    => $filter,
        ]);
    }

    public function create(): string
    {
        $barangs = (new BarangModel())->orderBy('nama_barang', 'ASC')->findAll();

        // ?barang=ID  -> baris pertama langsung terisi (dari tombol di daftar barang / dashboard)
        $items = [];
        $pre   = (int) $this->request->getGet('barang');
        foreach ($barangs as $b) {
            if ((int) $b['id_barang'] === $pre) {
                $items[] = ['id_barang' => $b['id_barang'], 'jumlah' => 1, 'harga_beli' => (float) $b['harga_beli']];
            }
        }

        return view('pembelian/create', [
            'title'     => 'Catat Stok Masuk',
            'active'    => 'pembelian',
            'suppliers' => (new SupplierModel())->orderBy('nama_supplier', 'ASC')->findAll(),
            'barangs'   => $barangs,
            'items'     => $items,
        ]);
    }

    public function store()
    {
        if (! $this->validate($this->rules, $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $head = [
            'tanggal'     => $this->request->getPost('tanggal'),
            'id_supplier' => (int) $this->request->getPost('id_supplier'),
            'no_faktur'   => trim((string) $this->request->getPost('no_faktur')),
            'catatan'     => trim((string) $this->request->getPost('catatan')),
        ];
        $hasil = $this->service->simpan($head, (array) $this->request->getPost('items'), (int) session('id_user'));
        if (! $hasil['ok']) {
            return redirect()->back()->withInput()->with('error', $hasil['error']);
        }

        return redirect()->to('/pembelian/detail/' . $hasil['id'])
            ->with('success', 'Stok masuk ' . kode_pembelian($hasil['id']) . ' berhasil dicatat. Stok barang sudah bertambah.');
    }

    public function detail(int $id): string
    {
        $header = $this->ambil($id);
        $items  = (new DetailPembelianModel())->byPembelian($id);

        return view('pembelian/detail', [
            'title'      => 'Detail ' . kode_pembelian($id),
            'active'     => 'pembelian',
            'header'     => $header,
            'items'      => $items,
            'totalQty'   => array_sum(array_column($items, 'jumlah')),
            'grandTotal' => array_sum(array_column($items, 'total')),
        ]);
    }

    public function batal(int $id)
    {
        $this->ambil($id);

        $alasan = trim((string) $this->request->getPost('alasan'));
        if (mb_strlen($alasan) < 3) {
            return redirect()->to('/pembelian/detail/' . $id)->with('error', 'Alasan pembatalan wajib diisi (minimal 3 karakter).');
        }

        $hasil = $this->service->batal($id, $alasan);
        if (! $hasil['ok']) {
            return redirect()->to('/pembelian/detail/' . $id)->with('error', $hasil['error']);
        }

        return redirect()->to('/pembelian/detail/' . $id)->with('success', kode_pembelian($id) . ' dibatalkan. Stok barang sudah dikurangi kembali.');
    }

    public function delete(int $id)
    {
        $this->ambil($id);

        $hasil = $this->service->hapus($id);
        if (! $hasil['ok']) {
            return redirect()->to('/pembelian/detail/' . $id)->with('error', $hasil['error']);
        }

        return redirect()->to('/pembelian')->with('success', kode_pembelian($id) . ' berhasil dihapus.');
    }

    private function ambil(int $id): array
    {
        $row = $this->model->header($id);
        if (! $row) {
            throw PageNotFoundException::forPageNotFound('Data stok masuk tidak ditemukan.');
        }

        return $row;
    }
}
