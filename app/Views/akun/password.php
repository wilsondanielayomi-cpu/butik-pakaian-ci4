<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-xl-5 col-lg-7">
        <div class="card-x">
            <div class="card-head">
                <h5><i class="bi bi-shield-lock-fill me-2 text-primary"></i>Ganti Password</h5>
                <span class="chip"><?= esc(session('username')) ?></span>
            </div>
            <form method="post" action="<?= site_url('akun/password') ?>" autocomplete="off">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="password_lama">Password lama</label>
                    <input type="password" id="password_lama" name="password_lama" class="form-control" autocomplete="current-password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_baru">Password baru <small class="fw-normal">(minimal 8 karakter)</small></label>
                    <input type="password" id="password_baru" name="password_baru" class="form-control" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password_ulangi">Ulangi password baru</label>
                    <input type="password" id="password_ulangi" name="password_ulangi" class="form-control" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="d-flex gap-2 justify-content-end">
                    <a href="<?= site_url('/') ?>" class="btn btn-soft">Batal</a>
                    <button class="btn btn-primary-x"><i class="bi bi-check2-circle me-1"></i>Simpan Password</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
