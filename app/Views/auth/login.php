<?php
$error  = session()->getFlashdata('error');
$errors = session()->getFlashdata('errors') ?? [];
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · <?= esc(config('Toko')->nama) ?></title>
    <script>document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');</script>
    <link href="<?= base_url('assets/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <style>
        .login-wrap { min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; position: relative; overflow: hidden; }
        .login-wrap::before, .login-wrap::after { content: ""; position: absolute; border-radius: 50%; background: var(--brand-grad); opacity: .18; filter: blur(8px); }
        .login-wrap::before { width: 420px; height: 420px; top: -140px; left: -120px; }
        .login-wrap::after  { width: 320px; height: 320px; bottom: -120px; right: -80px; }
        .login-card { position: relative; z-index: 1; width: 100%; max-width: 420px; padding: 2.2rem 2rem; }
        .login-brand { display: flex; flex-direction: column; align-items: center; text-align: center; margin-bottom: 1.6rem; }
        .login-brand .brand-icon { width: 56px; height: 56px; font-size: 1.6rem; border-radius: 18px; margin-bottom: .9rem; }
        .login-brand h1 { font-size: 1.4rem; font-weight: 800; letter-spacing: -.02em; margin: 0; }
        .login-brand p { color: var(--muted); margin: .25rem 0 0; font-size: .85rem; }
        .theme-fab { position: absolute; top: 1rem; right: 1rem; z-index: 2; }
    </style>
</head>
<body>
<button class="icon-btn theme-fab" id="themeToggle" aria-label="Ganti tema" type="button"><i class="bi bi-moon-stars-fill"></i></button>

<div class="login-wrap">
    <div class="card-x login-card">
        <div class="login-brand">
            <span class="brand-icon"><i class="bi bi-handbag-fill"></i></span>
            <h1><?= esc(config('Toko')->nama) ?></h1>
            <p>Masuk untuk mengelola data toko</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-x alert-danger-x"><i class="bi bi-exclamation-triangle-fill"></i><?= esc($error) ?></div>
        <?php endif; ?>
        <?php if (! empty($errors)): ?>
            <div class="alert alert-x alert-danger-x"><i class="bi bi-exclamation-octagon-fill"></i><?= esc(implode(' ', $errors)) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('login') ?>" autocomplete="on">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="username" class="form-label fw-semibold">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                    <input type="text" class="form-control" id="username" name="username" value="<?= esc(old('username')) ?>"
                           maxlength="50" autocomplete="username" autofocus required>
                </div>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" class="form-control" id="password" name="password"
                           autocomplete="current-password" required>
                    <button class="btn btn-soft" type="button" id="togglePass" aria-label="Tampilkan password"><i class="bi bi-eye-fill"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary-x w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk</button>
        </form>
    </div>
</div>

<script>
(function () {
    const root = document.documentElement, btn = document.getElementById('themeToggle'), icon = btn.querySelector('i');
    const paint = () => icon.className = root.getAttribute('data-bs-theme') === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    paint();
    btn.addEventListener('click', () => {
        const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', next);
        localStorage.setItem('theme', next);
        paint();
    });

    const pass = document.getElementById('password'), tgl = document.getElementById('togglePass');
    tgl.addEventListener('click', () => {
        const show = pass.type === 'password';
        pass.type = show ? 'text' : 'password';
        tgl.querySelector('i').className = show ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
    });
})();
</script>
</body>
</html>
