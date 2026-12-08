// Tema gelap/terang
(function () {
    const root = document.documentElement;
    const btn = document.getElementById('themeToggle');
    const icon = btn.querySelector('i');
    const paint = () => icon.className = root.getAttribute('data-bs-theme') === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    paint();
    btn.addEventListener('click', () => {
        const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', next);
        localStorage.setItem('theme', next);
        paint();
    });

    // Sidebar mobile
    const sb = document.getElementById('sidebar'), bd = document.getElementById('backdrop'), mt = document.getElementById('menuToggle');
    const toggle = () => { sb.classList.toggle('open'); bd.classList.toggle('show'); };
    if (mt) mt.addEventListener('click', toggle);
    bd.addEventListener('click', toggle);

    // Pencarian tabel (client-side)
    document.querySelectorAll('[data-table-search]').forEach(input => {
        input.addEventListener('input', () => {
            const q = input.value.toLowerCase();
            document.querySelectorAll(input.dataset.tableSearch + ' tbody tr').forEach(tr => {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    });

    // Konfirmasi hapus
    const modalEl = document.getElementById('confirmModal');
    const modal = new bootstrap.Modal(modalEl);
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-confirm-action]');
        if (!b) return;
        document.getElementById('confirmForm').action = b.dataset.confirmAction;
        document.getElementById('confirmText').textContent = b.dataset.confirmText || 'Data yang dihapus tidak dapat dikembalikan.';
        modal.show();
    });

    // Baris tabel yang bisa diklik
    document.querySelectorAll('tr.row-link').forEach(tr => tr.addEventListener('click', () => location.href = tr.dataset.href));

    // Alert otomatis hilang
    document.querySelectorAll('.alert-x:not(.alert-persist)').forEach(a => setTimeout(() => { a.style.opacity = 0; setTimeout(() => a.remove(), 400); }, 5000));
})();
