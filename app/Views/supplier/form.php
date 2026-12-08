<?php $edit = ! empty($supplier); ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-xl-7 col-lg-9">
        <div class="card-x">
            <div class="card-head">
                <h5><i class="bi bi-truck me-2 text-primary"></i><?= $edit ? 'Edit Supplier' : 'Supplier Baru' ?></h5>
            </div>
            <form method="post" action="<?= site_url($edit ? 'supplier/update/' . $supplier['id_supplier'] : 'supplier/store') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Nama Supplier <span class="text-danger">*</span></label>
                    <input type="text" name="nama_supplier" class="form-control form-control-lg" placeholder="Contoh: CV Sandang Jaya"
                           value="<?= esc(old('nama_supplier', $supplier['nama_supplier'] ?? '')) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" rows="3" class="form-control" placeholder="Alamat gudang / toko supplier"><?= esc(old('alamat', $supplier['alamat'] ?? '')) ?></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label">No. HP / WhatsApp</label>
                    <input type="text" name="hp" class="form-control" placeholder="08xxxxxxxxxx"
                           value="<?= esc(old('hp', $supplier['hp'] ?? '')) ?>">
                </div>
                <div class="d-flex gap-2 justify-content-end">
                    <a href="<?= site_url('supplier') ?>" class="btn btn-soft">Batal</a>
                    <button class="btn btn-primary-x"><i class="bi bi-check2-circle me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
