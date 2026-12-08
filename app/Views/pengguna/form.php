<?php $edit = ! empty($user); $saya = $edit && (int) $user['id_user'] === (int) session('id_user'); ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-xl-6 col-lg-8">
        <div class="card-x">
            <div class="card-head"><h5><i class="bi bi-person-gear me-2 text-primary"></i><?= $edit ? 'Edit Pengguna' : 'Pengguna Baru' ?></h5></div>
            <form method="post" action="<?= site_url($edit ? 'pengguna/update/' . $user['id_user'] : 'pengguna/store') ?>" autocomplete="off">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" value="<?= esc(old('nama', $user['nama'] ?? '')) ?>" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" value="<?= esc(old('username', $user['username'] ?? '')) ?>" required pattern="[A-Za-z0-9_\-]{3,50}" title="Huruf, angka, _ dan - (3–50 karakter)">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Peran <span class="text-danger">*</span></label>
                        <?php $role = old('role', $user['role'] ?? 'kasir'); ?>
                        <select name="role" class="form-select" <?= $saya ? 'disabled' : '' ?>>
                            <option value="kasir" <?= $role === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                        <?php if ($saya): ?><input type="hidden" name="role" value="<?= esc($user['role'], 'attr') ?>"><div class="form-text">Peran akun sendiri tidak bisa diubah.</div><?php endif; ?>
                    </div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Password <?= $edit ? '<small class="fw-normal">(kosongkan bila tidak diganti)</small>' : '<span class="text-danger">*</span>' ?></label>
                        <input type="password" name="password" class="form-control" autocomplete="new-password" minlength="8" <?= $edit ? '' : 'required' ?>>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ulangi password</label>
                        <input type="password" name="password_ulangi" class="form-control" autocomplete="new-password" minlength="8" <?= $edit ? '' : 'required' ?>>
                    </div>
                    <div class="form-text mt-0">Minimal 8 karakter.</div>
                </div>
                <div class="d-flex gap-2 justify-content-end">
                    <a href="<?= site_url('pengguna') ?>" class="btn btn-soft">Batal</a>
                    <button class="btn btn-primary-x"><i class="bi bi-check2-circle me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
