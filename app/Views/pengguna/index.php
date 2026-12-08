<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="card-x">
    <div class="card-head flex-wrap gap-2">
        <div>
            <h5>Daftar Pengguna</h5>
            <small class="text-secondary">Admin: semua fitur · Kasir: transaksi, customer, dan melihat barang</small>
        </div>
        <a href="<?= site_url('pengguna/create') ?>" class="btn btn-primary-x"><i class="bi bi-plus-lg me-1"></i>Tambah Pengguna</a>
    </div>
    <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
            <thead><tr><th>Pengguna</th><th>Username</th><th class="text-center">Peran</th><th class="text-center">Transaksi</th><th>Dibuat</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($pengguna as $u): $saya = (int) $u['id_user'] === (int) session('id_user'); ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar lg av-<?= warna_avatar($u['nama']) ?>"><?= esc(inisial($u['nama'])) ?></span>
                            <strong><?= esc($u['nama']) ?></strong><?php if ($saya): ?><span class="chip">Anda</span><?php endif; ?>
                        </div>
                    </td>
                    <td><code><?= esc($u['username']) ?></code></td>
                    <td class="text-center"><span class="chip <?= $u['role'] === 'admin' ? 'chip-hot' : '' ?>"><?= $u['role'] === 'admin' ? 'Admin' : 'Kasir' ?></span></td>
                    <td class="text-center"><?= (int) $u['jml_transaksi'] ?></td>
                    <td class="text-secondary small"><?= esc(date('d/m/Y', strtotime($u['created_at']))) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= site_url('pengguna/edit/' . $u['id_user']) ?>" class="btn-icon" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                        <?php if (! $saya): ?>
                        <button type="button" class="btn-icon danger" title="Hapus"
                                data-confirm-action="<?= site_url('pengguna/delete/' . $u['id_user']) ?>"
                                data-confirm-text="Pengguna “<?= esc($u['nama'], 'attr') ?>” akan dihapus. Riwayat transaksinya tetap tersimpan."><i class="bi bi-trash3-fill"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
