<?php
$edit = ! empty($barang);
$fotoSekarang = $edit ? foto_url($barang['foto']) : null;
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-xl-8 col-lg-10">
        <div class="card-x">
            <div class="card-head">
                <h5><i class="bi bi-bag-heart-fill me-2 text-primary"></i><?= $edit ? 'Edit Barang' : 'Barang Baru' ?></h5>
            </div>
            <form method="post" enctype="multipart/form-data" action="<?= site_url($edit ? 'barang/update/' . $barang['id_barang'] : 'barang/store') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                    <input type="text" name="nama_barang" class="form-control form-control-lg" placeholder="Contoh: Atasan Wanita"
                           value="<?= esc(old('nama_barang', $barang['nama_barang'] ?? '')) ?>" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="kategori" class="form-control" list="listKategori" placeholder="Atasan, Bawahan…"
                               value="<?= esc(old('kategori', $barang['kategori'] ?? '')) ?>">
                        <datalist id="listKategori">
                            <?php foreach (array_unique(array_merge(['Atasan', 'Bawahan', 'Outer', 'Gamis', 'Aksesoris'], $daftarKategori)) as $k): ?>
                                <option value="<?= esc($k, 'attr') ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ukuran</label>
                        <input type="text" name="ukuran" class="form-control" placeholder="S, M, L, XL"
                               value="<?= esc(old('ukuran', $barang['ukuran'] ?? '')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Warna</label>
                        <input type="text" name="warna" class="form-control" placeholder="Dusty Pink"
                               value="<?= esc(old('warna', $barang['warna'] ?? '')) ?>">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label">Harga <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" id="harga" name="harga" class="form-control"
                                   placeholder="150.000" required
                                   value="<?= esc(old('harga', isset($barang) ? (int) $barang['harga'] : '')) ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Diskon</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" max="100" name="diskon" class="form-control" placeholder="0"
                                   value="<?= esc(old('diskon', isset($barang) ? (float) $barang['diskon'] : '0')) ?>">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Stok <span class="text-danger">*</span></label>
                        <input type="number" min="0" step="1" name="stok" class="form-control" required
                               value="<?= esc(old('stok', $barang['stok'] ?? '0')) ?>">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label">Harga Beli / Modal</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" id="harga_beli" name="harga_beli" class="form-control" placeholder="90.000"
                                   value="<?= esc(old('harga_beli', isset($barang) ? (int) round((float) $barang['harga_beli']) : '')) ?>">
                        </div>
                    </div>
                    <div class="col-md-7 d-flex align-items-end">
                        <div class="form-text mb-2"><i class="bi bi-info-circle me-1"></i>Modal per unit untuk menghitung laba. Terisi &amp; diperbarui otomatis (rata-rata) saat <a href="<?= site_url('pembelian/create') ?>">Stok Masuk</a> dicatat; isi manual hanya untuk modal awal barang lama.</div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Foto Produk <small class="fw-normal">(JPG / PNG / WEBP, maks. 2 MB)</small></label>
                    <div class="foto-box">
                        <img id="fotoPreview" src="<?= esc($fotoSekarang ?? '') ?>" alt="Pratinjau foto" class="<?= $fotoSekarang ? '' : 'd-none' ?>">
                        <span id="fotoKosong" class="<?= $fotoSekarang ? 'd-none' : '' ?>"><i class="bi bi-image"></i></span>
                        <div class="flex-grow-1">
                            <input type="file" name="foto" id="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <?php if ($edit && ! empty($barang['foto'])): ?>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="hapus_foto" value="1" id="hapusFoto">
                                    <label class="form-check-label small" for="hapusFoto">Hapus foto saat ini</label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-end">
                    <a href="<?= site_url('barang') ?>" class="btn btn-soft">Batal</a>
                    <button class="btn btn-primary-x"><i class="bi bi-check2-circle me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const kolomUang = ['harga', 'harga_beli'].map(id => document.getElementById(id));
const format = el => {
    const angka = el.value.replace(/\D/g, '');                      // buang semua selain angka
    el.value = angka ? Number(angka).toLocaleString('id-ID') : '';  // 150000 → 150.000
};
kolomUang.forEach(el => { el.addEventListener('input', () => format(el)); format(el); });
// titik dibuang lagi saat form dikirim, jadi server menerima 150000
kolomUang[0].form.addEventListener('submit', () => kolomUang.forEach(el => { el.value = el.value.replace(/\./g, ''); }));

// pratinjau foto yang baru dipilih
document.getElementById('foto').addEventListener('change', e => {
    const f = e.target.files[0], img = document.getElementById('fotoPreview'), kosong = document.getElementById('fotoKosong');
    if (!f) return;
    img.src = URL.createObjectURL(f);
    img.classList.remove('d-none'); kosong.classList.add('d-none');
});
</script>
<?= $this->endSection() ?>
