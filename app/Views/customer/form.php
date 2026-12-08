<?php $edit = ! empty($customer); ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-xl-7 col-lg-9">
        <div class="card-x">
            <div class="card-head">
                <h5><i class="bi bi-person-vcard-fill me-2 text-primary"></i><?= $edit ? 'Edit Customer' : 'Customer Baru' ?></h5>
            </div>
            <form method="post" action="<?= site_url($edit ? 'customer/update/' . $customer['id_customer'] : 'customer/store') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Nama Customer <span class="text-danger">*</span></label>
                    <input type="text" name="nama_customer" class="form-control form-control-lg" placeholder="Contoh: Daniel Ayomi"
                           value="<?= esc(old('nama_customer', $customer['nama_customer'] ?? '')) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" rows="3" class="form-control" placeholder="Alamat lengkap"><?= esc(old('alamat', $customer['alamat'] ?? '')) ?></textarea>
                </div>
                <div class="mb-4">
                    <label class="form-label">No. HP</label>
                    <input type="text" name="hp" class="form-control" placeholder="08xxxxxxxxxx"
                           value="<?= esc(old('hp', $customer['hp'] ?? '')) ?>">
                </div>
                <div class="d-flex gap-2 justify-content-end">
                    <a href="<?= site_url('customer') ?>" class="btn btn-soft">Batal</a>
                    <button class="btn btn-primary-x"><i class="bi bi-check2-circle me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
