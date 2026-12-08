// Form transaksi dinamis: tambah/hapus baris barang, hitung total, cek stok, pratinjau nomor
(function () {
    const rows = document.getElementById('rows');
    const tpl = document.getElementById('rowTemplate');
    const warn = document.getElementById('stokWarn');
    const form = document.getElementById('formTransaksi');
    const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    /* ---------- Kotak pilihan dengan pencarian (Select2) ---------- */
    // Cari di teks pilihan + kata kunci tambahan (data-cari: kategori/ukuran/warna, atau alamat/HP customer)
    const cocok = (params, data) => {
        const kata = (params.term || '').trim().toLowerCase();
        if (kata === '') return data;
        if (!data.element) return null;
        const jerami = ((data.text || '') + ' ' + (data.element.dataset.cari || '')).toLowerCase();
        return kata.split(/\s+/).every(k => jerami.includes(k)) ? data : null;   // semua kata harus ada
    };
    const baris2 = (judul, ket, habis) => {
        const el = $('<div>');
        el.append($('<div class="sr-nama">').text(judul));
        if (ket || habis) {
            const m = $('<div class="sr-meta">').text(ket || '');
            if (habis) m.append($('<span class="sr-habis">').text(ket ? ' · Habis' : 'Habis'));
            el.append(m);
        }
        return el;
    };
    const hasilBarang = o => {
        if (!o.id) return o.text;
        const d = o.element.dataset, stok = parseInt(d.stok || 0, 10) + (stokExtra[o.id] || 0);
        const harga = parseFloat(d.harga || 0), diskon = parseFloat(d.diskon || 0);
        const ket = fmt(harga * (1 - diskon / 100)) + (diskon > 0 ? ' (-' + diskon + '%)' : '') + (stok > 0 ? ' · stok ' + stok : '');
        return baris2(d.nama, ket, stok <= 0);
    };
    const pilihBarang = o => (o.id && o.element) ? (o.element.dataset.nama || o.text) : o.text;
    const hasilCustomer = o => (!o.id) ? o.text : baris2(o.text, o.element.dataset.sub || '', false);

    const dasar = { theme: 'bootstrap-5', width: '100%', language: 'id', matcher: cocok };
    const aktifkanBarang = el => $(el).select2({ ...dasar, placeholder: '— Pilih barang —', templateResult: hasilBarang, templateSelection: pilihBarang });
    $('#selCustomer').select2({ ...dasar, placeholder: '— Pilih customer —', templateResult: hasilCustomer });

    // kursor langsung berada di kolom cari saat daftar dibuka
    $(document).on('select2:open', () => {
        const kolom = document.querySelector('.select2-container--open .select2-search__field');
        if (kolom) kolom.focus();
    });

    // harga & diskon: pakai snapshot nota (saat edit) bila ada, selain itu harga barang sekarang
    const hargaDari = opt => {
        const s = snapshot[opt.value];
        return s ? [s.harga, s.diskon] : [parseFloat(opt.dataset.harga || 0), parseFloat(opt.dataset.diskon || 0)];
    };

    function reindex() {
        rows.querySelectorAll('.item-row').forEach((row, i) => {
            row.querySelector('.sel-barang').name = `items[${i}][id_barang]`;
            row.querySelector('.inp-qty').name = `items[${i}][jumlah]`;
        });
    }

    function hitung() {
        let qty = 0, total = 0;
        const dipakai = {};   // id_barang -> total jumlah diminta (baris yang sama digabung)

        rows.querySelectorAll('.item-row').forEach(row => {
            const opt = row.querySelector('.sel-barang').selectedOptions[0];
            const [harga, diskon] = hargaDari(opt);
            const jml = parseInt(row.querySelector('.inp-qty').value || 0, 10);
            const sub = harga * (1 - diskon / 100) * (jml > 0 ? jml : 0);
            row.querySelector('.subtotal').textContent = fmt(sub);
            if (opt.value) {
                qty += jml > 0 ? jml : 0; total += sub;
                dipakai[opt.value] = (dipakai[opt.value] || 0) + (jml > 0 ? jml : 0);
            }
        });
        document.getElementById('sumQty').textContent = qty;
        document.getElementById('sumTotal').textContent = fmt(total);

        // cek stok
        const pesan = [];
        rows.querySelectorAll('.item-row').forEach(row => {
            const opt = row.querySelector('.sel-barang').selectedOptions[0];
            let over = false;
            if (opt.value) {
                const tersedia = parseInt(opt.dataset.stok || 0, 10) + (stokExtra[opt.value] || 0);
                if (dipakai[opt.value] > tersedia) {
                    over = true;
                    const p = `${opt.dataset.nama} (tersedia ${tersedia}, diminta ${dipakai[opt.value]})`;
                    if (!pesan.includes(p)) pesan.push(p);
                }
            }
            row.classList.toggle('over', over);
        });
        warn.classList.toggle('d-none', pesan.length === 0);
        warn.querySelector('span').textContent = 'Stok tidak cukup: ' + pesan.join('; ');
        return pesan.length === 0;
    }

    function addRow(data) {
        const node = tpl.content.firstElementChild.cloneNode(true);
        if (data) {
            node.querySelector('.sel-barang').value = data.id_barang || '';
            node.querySelector('.inp-qty').value = data.jumlah || 1;
        }
        rows.appendChild(node);
        aktifkanBarang(node.querySelector('.sel-barang'));
        reindex(); hitung();
    }

    rows.addEventListener('input', hitung);
    // Select2 memicu event 'change' lewat jQuery, jadi dengarkan lewat jQuery juga
    $(rows).on('change', '.sel-barang', hitung);
    rows.addEventListener('click', e => {
        const del = e.target.closest('.btn-del');
        if (!del) return;
        if (rows.children.length > 1) {
            const baris = del.closest('.item-row');
            $(baris.querySelector('.sel-barang')).select2('destroy');
            baris.remove(); reindex(); hitung();
        }
    });
    document.getElementById('addRow').addEventListener('click', () => addRow());

    // jangan kirim form bila stok jelas tidak cukup (server tetap memeriksa ulang)
    form.addEventListener('submit', e => { if (!hitung()) { e.preventDefault(); warn.scrollIntoView({ behavior: 'smooth', block: 'center' }); } });

    // pratinjau nomor: urutan berikutnya + bulan dari tanggal yang dipilih (hanya saat membuat baru)
    if (!modeEdit) {
        const tgl = document.getElementById('tanggal'), prev = document.getElementById('nomorPreview');
        const update = () => {
            const bulan = (tgl.value || '').split('-')[1];
            if (bulan) prev.value = String(urutBerikut).padStart(4, '0') + '/' + bulan;
        };
        tgl.addEventListener('change', update); update();
    }

    (oldItems.length ? oldItems : [null]).forEach(addRow);
})();
