<?php

namespace App\Controllers;

use App\Models\BarangModel;
use CodeIgniter\HTTP\Files\UploadedFile;

class Barang extends BaseController
{
    private BarangModel $model;

    private array $rules = [
        'nama_barang' => ['label' => 'Nama barang', 'rules' => 'required|min_length[3]|max_length[100]'],
        'kategori'    => ['label' => 'Kategori',    'rules' => 'permit_empty|max_length[50]'],
        'ukuran'      => ['label' => 'Ukuran',      'rules' => 'permit_empty|max_length[50]'],
        'warna'       => ['label' => 'Warna',       'rules' => 'permit_empty|max_length[50]'],
        'harga'       => ['label' => 'Harga',       'rules' => 'required|decimal|greater_than_equal_to[0]'],
        'diskon'      => ['label' => 'Diskon',      'rules' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]'],
        'harga_beli'  => ['label' => 'Harga beli',  'rules' => 'permit_empty|decimal|greater_than_equal_to[0]'],
        'stok'        => ['label' => 'Stok',        'rules' => 'required|is_natural'],
    ];

    private array $messages = [
        'nama_barang' => [
            'required'   => 'Nama barang wajib diisi.',
            'min_length' => 'Nama barang minimal 3 karakter.',
            'max_length' => 'Nama barang maksimal 100 karakter.',
        ],
        'kategori' => ['max_length' => 'Kategori maksimal 50 karakter.'],
        'ukuran'   => ['max_length' => 'Ukuran maksimal 50 karakter.'],
        'warna'    => ['max_length' => 'Warna maksimal 50 karakter.'],
        'harga' => [
            'required' => 'Harga wajib diisi.',
            'decimal'  => 'Harga harus berupa angka.',
            'greater_than_equal_to' => 'Harga tidak boleh negatif.',
        ],
        'diskon' => [
            'decimal'  => 'Diskon harus berupa angka.',
            'greater_than_equal_to' => 'Diskon minimal 0%.',
            'less_than_equal_to'    => 'Diskon maksimal 100%.',
        ],
        'harga_beli' => [
            'decimal'  => 'Harga beli harus berupa angka.',
            'greater_than_equal_to' => 'Harga beli tidak boleh negatif.',
        ],
        'stok' => [
            'required'   => 'Stok wajib diisi (isi 0 bila kosong).',
            'is_natural' => 'Stok harus berupa bilangan bulat 0 atau lebih.',
        ],
        'foto' => [
            'is_image'    => 'File foto harus berupa gambar.',
            'mime_in'     => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'max_size'    => 'Ukuran foto maksimal 2 MB.',
        ],
    ];

    public function __construct()
    {
        $this->model = new BarangModel();
    }

    public function index(): string
    {
        $q        = trim((string) $this->request->getGet('q'));
        $kategori = trim((string) $this->request->getGet('kategori'));

        $barangs = $this->model->withStats($q, $kategori)->paginate(config('Toko')->perPage);

        return view('barang/index', [
            'title'    => 'Data Barang',
            'active'   => 'barang',
            'barangs'  => $barangs,
            'pager'    => $this->model->pager,
            'q'        => $q,
            'kategori' => $kategori,
            'daftarKategori' => $this->model->daftarKategori(),
            'batasStok'      => config('Toko')->stokMenipis,
        ]);
    }

    public function create(): string
    {
        return view('barang/form', [
            'title'  => 'Tambah Barang',
            'active' => 'barang',
            'barang' => null,
            'daftarKategori' => $this->model->daftarKategori(),
        ]);
    }

    public function store()
    {
        if (! $this->validate($this->rulesDenganFoto(), $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data         = $this->dataForm();
        $data['foto'] = $this->simpanFoto();
        $this->model->insert($data);

        return redirect()->to('/barang')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $barang = $this->model->find($id);
        if (! $barang) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Barang tidak ditemukan.');
        }

        return view('barang/form', [
            'title'  => 'Edit Barang',
            'active' => 'barang',
            'barang' => $barang,
            'daftarKategori' => $this->model->daftarKategori(),
        ]);
    }

    public function update(int $id)
    {
        $barang = $this->model->find($id);
        if (! $barang) {
            return redirect()->to('/barang')->with('error', 'Barang tidak ditemukan.');
        }
        if (! $this->validate($this->rulesDenganFoto(), $this->messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->dataForm();
        // form menampilkan modal dibulatkan ke rupiah; bila tidak diubah, jangan menimpa rata-rata aslinya (berdesimal)
        if ((float) $data['harga_beli'] === round((float) $barang['harga_beli'])) {
            unset($data['harga_beli']);
        }
        if ($baru = $this->simpanFoto()) {
            $this->hapusFile($barang['foto']);
            $data['foto'] = $baru;
        } elseif ($this->request->getPost('hapus_foto')) {
            $this->hapusFile($barang['foto']);
            $data['foto'] = null;
        }

        $this->model->update($id, $data);

        return redirect()->to('/barang')->with('success', 'Data barang berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $barang = $this->model->find($id);
        if (! $barang) {
            return redirect()->to('/barang')->with('error', 'Barang tidak ditemukan.');
        }

        $db      = db_connect();
        $dipakai = $db->table('detail_transaksi')->where('id_barang', $id)->countAllResults()
                 + $db->table('detail_pembelian')->where('id_barang', $id)->countAllResults();
        if ($dipakai > 0) {
            return redirect()->to('/barang')->with('error', 'Barang tidak bisa dihapus karena sudah dipakai di transaksi atau stok masuk.');
        }

        $this->model->delete($id);
        $this->hapusFile($barang['foto']);

        return redirect()->to('/barang')->with('success', 'Barang berhasil dihapus.');
    }

    /* ------------------------------------------------------------------ */

    /** Aturan foto hanya dipasang bila ada file yang diunggah (foto bersifat opsional). */
    private function rulesDenganFoto(): array
    {
        $rules = $this->rules;
        $file  = $this->request->getFile('foto');
        if ($file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['foto'] = ['label' => 'Foto', 'rules' => 'is_image[foto]|mime_in[foto,image/jpg,image/jpeg,image/png,image/webp]|max_size[foto,2048]'];
        }

        return $rules;
    }

    /** Simpan foto yang diunggah ke public/uploads/barang. Mengembalikan nama file, atau null. */
    private function simpanFoto(): ?string
    {
        $file = $this->request->getFile('foto');
        if (! $file instanceof UploadedFile || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }

        $folder = FCPATH . 'uploads/barang';
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        $nama = $file->getRandomName();
        $file->move($folder, $nama);

        return $nama;
    }

    private function hapusFile(?string $foto): void
    {
        if ($foto) {
            $path = FCPATH . 'uploads/barang/' . basename($foto);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function dataForm(): array
    {
        $diskon = $this->request->getPost('diskon');
        $modal  = $this->request->getPost('harga_beli');
        $teks   = static fn ($v) => ($v = trim((string) $v)) === '' ? null : $v;

        return [
            'nama_barang' => trim((string) $this->request->getPost('nama_barang')),
            'kategori'    => $teks($this->request->getPost('kategori')),
            'ukuran'      => $teks($this->request->getPost('ukuran')),
            'warna'       => $teks($this->request->getPost('warna')),
            'harga'       => $this->request->getPost('harga'),
            'diskon'      => ($diskon === '' || $diskon === null) ? 0 : $diskon,
            'harga_beli'  => ($modal === '' || $modal === null) ? 0 : $modal,
            'stok'        => (int) $this->request->getPost('stok'),
        ];
    }
}
