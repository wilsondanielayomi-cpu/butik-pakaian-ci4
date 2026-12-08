<?php

namespace App\Controllers;

use App\Libraries\TransaksiService;
use App\Models\BarangModel;
use App\Models\CustomerModel;
use App\Models\DetailTransaksiModel;
use App\Models\TransaksiModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Transaksi extends BaseController
{
    private TransaksiModel $model;
    private TransaksiService $service;

    private array $rules = [
        'tanggal'      => ['label' => 'Tanggal',      'rules' => 'required|valid_date[Y-m-d]'],
        'id_customer'  => ['label' => 'Customer',     'rules' => 'required|is_not_unique[customer.id_customer]'],
        'metode_bayar' => ['label' => 'Metode bayar', 'rules' => 'required|in_list[tunai,transfer,qris,debit]'],
        'status_bayar' => ['label' => 'Status bayar', 'rules' => 'required|in_list[lunas,belum]'],
        'catatan'      => ['label' => 'Catatan',      'rules' => 'permit_empty|max_length[200]'],
    ];

    private array $messages = [
        'tanggal'      => ['required' => 'Tanggal wajib diisi.', 'valid_date' => 'Format tanggal tidak valid.'],
        'id_customer'  => ['required' => 'Customer wajib dipilih.', 'is_not_unique' => 'Customer tidak ditemukan.'],
        'metode_bayar' => ['required' => 'Metode bayar wajib dipilih.', 'in_list' => 'Metode bayar tidak valid.'],
        'status_bayar' => ['required' => 'Status bayar wajib dipilih.', 'in_list' => 'Status bayar tidak valid.'],
        'catatan'      => ['max_length' => 'Catatan maksimal 200 karakter.'],
    ];

    public function __construct()
    {
        $this->model   = new TransaksiModel();
        $this->service = new TransaksiService();
    }

    public function index(): string
    {
        $filter = [
            'q'      => trim((string) $this->request->getGet('q')),
            'status' => in_array($this->request->getGet('status'), ['selesai', 'batal'], true) ? $this->request->getGet('status') : '',
            'bayar'  => in_array($this->request->getGet('bayar'), ['lunas', 'belum'], true) ? $this->request->getGet('bayar') : '',
        ];

        $rows = $this->model->filtered($filter)->paginate(config('Toko')->perPage);

        return view('transaksi/index', [
            'title'     => 'Transaksi',
            'active'    => 'transaksi',
            'transaksi' => $rows,
            'pager'     => $this->model->pager,
            'filter'    => $filter,
        ]);
    }

    public function create(): string
    {
        return view('transaksi/create', $this->dataForm('Transaksi Baru') + ['transaksi' => null, 'items' => [], 'stokExtra' => []]);
    }

    public function store()
    {
        if (! $this->validate($this->rules, $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $hasil = $this->service->simpan($this->headDariForm(), (array) $this->request->getPost('items'), (int) session('id_user'));
        if (! $hasil['ok']) {
            return redirect()->back()->withInput()->with('error', $hasil['error']);
        }

        // Langsung tampilkan nota agar bisa dicetak / disimpan sebagai PDF.
        return redirect()->to('/transaksi/cetak/' . $hasil['nomor'])->with('success', 'Transaksi ' . $hasil['nomor'] . ' berhasil disimpan.');
    }

    public function detail(string ...$bagian): string
    {
        $nomor  = $this->nomor($bagian);
        $header = $this->ambilHeader($nomor);
        $items  = (new DetailTransaksiModel())->byNomor($nomor);

        return view('transaksi/detail', [
            'title'      => 'Detail ' . $nomor,
            'active'     => 'transaksi',
            'header'     => $header,
            'items'      => $items,
            'totalQty'   => array_sum(array_column($items, 'jumlah')),
            'grandTotal' => array_sum(array_column($items, 'total')),
        ]);
    }

    /** Halaman nota siap cetak / simpan sebagai PDF lewat browser. */
    public function cetak(string ...$bagian): string
    {
        $nomor  = $this->nomor($bagian);
        $header = $this->ambilHeader($nomor);
        $items  = (new DetailTransaksiModel())->byNomor($nomor);

        return view('transaksi/cetak', [
            'header'     => $header,
            'items'      => $items,
            'totalQty'   => array_sum(array_column($items, 'jumlah')),
            'grandTotal' => array_sum(array_column($items, 'total')),
            'toko'       => config('Toko'),
        ]);
    }

    public function edit(string ...$bagian)
    {
        $nomor  = $this->nomor($bagian);
        $header = $this->ambilHeader($nomor);
        if ($header['status'] !== 'selesai') {
            return redirect()->to('/transaksi/detail/' . $nomor)->with('error', 'Transaksi yang sudah dibatalkan tidak bisa diedit.');
        }

        $items     = (new DetailTransaksiModel())->byNomor($nomor);
        $stokExtra = array_column($items, 'jumlah', 'id_barang');   // stok yang "dikembalikan" saat edit

        return view('transaksi/create', $this->dataForm('Edit ' . $nomor, $header['tanggal']) + [
            'transaksi' => $header,
            'items'     => $items,
            'stokExtra' => $stokExtra,
        ]);
    }

    public function update(string ...$bagian)
    {
        $nomor = $this->nomor($bagian);
        $this->ambilHeader($nomor);

        if (! $this->validate($this->rules, $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $hasil = $this->service->update($nomor, $this->headDariForm(), (array) $this->request->getPost('items'));
        if (! $hasil['ok']) {
            return redirect()->back()->withInput()->with('error', $hasil['error']);
        }

        return redirect()->to('/transaksi/detail/' . $nomor)->with('success', 'Transaksi ' . $nomor . ' berhasil diperbarui.');
    }

    public function lunas(string ...$bagian)
    {
        $nomor = $this->nomor($bagian);
        $this->ambilHeader($nomor);

        $this->service->tandaiLunas($nomor);

        return redirect()->to('/transaksi/detail/' . $nomor)->with('success', 'Transaksi ' . $nomor . ' ditandai LUNAS.');
    }

    public function batal(string ...$bagian)
    {
        $nomor = $this->nomor($bagian);
        $this->ambilHeader($nomor);

        $alasan = trim((string) $this->request->getPost('alasan'));
        if (mb_strlen($alasan) < 3) {
            return redirect()->to('/transaksi/detail/' . $nomor)->with('error', 'Alasan pembatalan wajib diisi (minimal 3 karakter).');
        }

        $hasil = $this->service->batal($nomor, $alasan);
        if (! $hasil['ok']) {
            return redirect()->to('/transaksi/detail/' . $nomor)->with('error', $hasil['error']);
        }

        return redirect()->to('/transaksi/detail/' . $nomor)->with('success', 'Transaksi ' . $nomor . ' dibatalkan dan stok dikembalikan.');
    }

    public function delete(string ...$bagian)
    {
        $nomor = $this->nomor($bagian);
        $this->ambilHeader($nomor);

        $hasil = $this->service->hapus($nomor);
        if (! $hasil['ok']) {
            return redirect()->to('/transaksi/detail/' . $nomor)->with('error', $hasil['error']);
        }

        return redirect()->to('/transaksi')->with('success', 'Transaksi ' . $nomor . ' berhasil dihapus.');
    }

    /* ------------------------------------------------------------------ */

    private function nomor(array $bagian): string
    {
        return urldecode(implode('/', $bagian));
    }

    private function ambilHeader(string $nomor): array
    {
        $header = $this->model->header($nomor);
        if (! $header) {
            throw PageNotFoundException::forPageNotFound('Transaksi tidak ditemukan.');
        }

        return $header;
    }

    private function headDariForm(): array
    {
        return [
            'tanggal'      => $this->request->getPost('tanggal'),
            'id_customer'  => (int) $this->request->getPost('id_customer'),
            'metode_bayar' => $this->request->getPost('metode_bayar'),
            'status_bayar' => $this->request->getPost('status_bayar'),
            'catatan'      => trim((string) $this->request->getPost('catatan')),
        ];
    }

    private function dataForm(string $title, ?string $tanggal = null): array
    {
        return [
            'title'     => $title,
            'active'    => 'transaksi',
            'nomor'     => $this->model->buatNomor($tanggal),
            'urutBerikut' => (int) explode('/', $this->model->buatNomor())[0],
            'customers' => (new CustomerModel())->orderBy('nama_customer', 'ASC')->findAll(),
            'barangs'   => (new BarangModel())->orderBy('nama_barang', 'ASC')->findAll(),
        ];
    }
}
