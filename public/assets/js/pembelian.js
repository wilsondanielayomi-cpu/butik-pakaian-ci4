// Form Stok Masuk: baris barang dinamis (Select2), hitung subtotal & total
(function () {
    const rows = document.getElementById('rows');
    const tpl = document.getElementById('rowTemplate');
    const form = document.getElementById('formPembelian');
    const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    /* ---------- Kotak pilihan dengan pencarian (Select2) ---------- */
    const cocok = (params, data) => {
        const kata = (params.term || '').trim().toLowerCase();
        if (kata === '') return data;
        if (!data.element) return null;
        const jerami = ((data.text || '') + ' ' + (data.element.dataset.cari || '')).toLowerCase();
        return kata.split(/\s+/).every(k => jerami.includes(k)) ? data : null;
    };
    const baris2 = (judul, ket) => {
        const el = $('<div>');
        el.append($('<div class="sr-nama">').text(judul));
        if (ket) el.append($('<div class="sr-meta">').text(ket));
        return el;
    };
    const hasilBarang = o => {
        if (!o.id) return o.text;
        const d = o.element.dataset, hb = parseFloat(d.hb || 0);
        return baris2(d.nama, 'stok ' + parseInt(d.stok || 0, 10) + (hb > 0 ? ' · harga beli ' + fmt(hb) : ' · harga beli belum diisi'));
    };
    const pilihBarang = o => (o.id && o.element) ? (o.element.dataset.nama || o.text) : o.text;
    const hasilSupplier = o => (!o.id) ? o.text : baris2(o.text, o.element.dataset.sub || '');

    const dasar = { theme: 'bootstrap-5', width: '100%', language: 'id', matcher: cocok };
    const aktifkanBarang = el => $(el).select2({ ...dasar, placeholder: '— Pilih barang —', templateResult: hasilBarang, templateSelection: pilihBarang });
    $('#selSupplier').select2({ ...dasar, placeholder: '— Pilih supplier —', templateResult: hasilSupplier });
    $(document).on('select2:open', () => {
        const kolom = document.querySelector('.select2-container--open .select2-search__field');
        if (kolom) kolom.focus();
    });

    function reindex() {
        rows.querySelectorAll('.item-row').forEach((row, i) => {
            row.querySelector('.sel-barang').name = `items[${i}][id_barang]`;
            row.querySelector('.inp-qty').name = `items[${i}][jumlah]`;
            row.querySelector('.inp-hb').name = `items[${i}][harga_beli]`;
        });
    }

    function hitung() {
        let qty = 0, total = 0;
        rows.querySelectorAll('.item-row').forEach(row => {
            const pilih = row.querySelector('.sel-barang').value;
            const jml = parseInt(row.querySelector('.inp-qty').value || 0, 10);
            const hb = parseFloat(row.querySelector('.inp-hb').value || 0);
            const sub = (jml > 0 ? jml : 0) * (hb > 0 ? hb : 0);
            row.querySelector('.subtotal').textContent = fmt(sub);
            if (pilih) { qty += jml > 0 ? jml : 0; total += sub; }
        });
        document.getElementById('sumQty').textContent = qty;
        document.getElementById('sumTotal').textContent = fmt(total);
    }

    function addRow(data) {
        const node = tpl.content.firstElementChild.cloneNode(true);
        if (data) {
            node.querySelector('.sel-barang').value = data.id_barang || '';
            node.querySelector('.inp-qty').value = data.jumlah || 1;
            node.querySelector('.inp-hb').value = (data.harga_beli !== undefined && data.harga_beli !== null) ? data.harga_beli : 0;
        }
        rows.appendChild(node);
        aktifkanBarang(node.querySelector('.sel-barang'));
        reindex(); hitung();
    }

    rows.addEventListener('input', hitung);
    // saat barang dipilih, harga beli terisi dari harga beli barang saat ini (bisa diubah)
    $(rows).on('change', '.sel-barang', function () {
        const opt = this.selectedOptions[0];
        this.closest('.item-row').querySelector('.inp-hb').value = parseFloat(opt.dataset.hb || 0);
        hitung();
    });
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

    form.addEventListener('submit', e => {
        const ada = [...rows.querySelectorAll('.sel-barang')].some(s => s.value);
        if (!ada) { e.preventDefault(); rows.querySelector('.sel-barang').focus(); }
    });

    (oldItems.length ? oldItems : [null]).forEach(addRow);
})();
