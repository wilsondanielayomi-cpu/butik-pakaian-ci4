<?php
$batal = $header['status'] === 'batal';
$belum = $header['status_bayar'] === 'belum';

// HITUNG SUBTOTAL & DISKON DI SINI BIAR MUNCUL
$subtotal = 0;
foreach ($items as $it) {
    $subtotal += $it['harga'] * $it['jumlah'];
}
$totalDiskon = $subtotal - $grandTotal;
if ($totalDiskon < 0) $totalDiskon = 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk <?= esc($header['nomor']) ?> · <?= esc($toko->nama) ?></title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Courier New', monospace; }
        body { background:#eee; display:flex; flex-direction:column; align-items:center; padding:20px; color:#000; }
        .bar { width:80mm; display:flex; justify-content:space-between; gap:8px; margin-bottom:10px; }
        .bar a, .bar button { padding:8px 10px; border:none; border-radius:8px; cursor:pointer; text-decoration:none; font-size:12px; }
        .bar .kembali { background:#fff; color:#000; }
        .bar .cetak { background:#7c3aed; color:#fff; }
        .struk { width:80mm; background:#fff; padding:12px 10px; font-size:12px; line-height:1.45; }
        .center { text-align:center; }
        .bold { font-weight:bold; }
        .toko { font-size:18px; font-weight:bold; letter-spacing:1px; }
        .garis { border-top:1px dashed #000; margin:8px 0; }
        .garis-tebal { border-top:2px solid #000; margin:8px 0; }
        .flex { display:flex; justify-content:space-between; gap:6px; }
        .stempel { display:inline-block; border:2px solid #059669; color:#059669; padding:2px 10px; font-weight:bold; letter-spacing:2px; transform:rotate(-3deg); margin:6px 0; }
        .stempel.belum { border-color:#d97706; color:#d97706; }
        .stempel.batal { border-color:#e11d48; color:#e11d48; }
        .item { margin-bottom:6px; }
        .item .nama { font-weight:bold; }
        .item .detail { display:flex; justify-content:space-between; }
        .right { text-align:right; }
        .total-box { font-size:14px; font-weight:bold; }
        .alamat { font-size:11px; color:#333; }

        @media print {
            body { background:#fff; padding:0; display:block; }
            .bar, .no-print { display:none !important; }
            .struk { width:80mm; padding:0; }
            @page { size:80mm auto; margin:0; }
        }
    </style>
</head>
<body>

<div class="bar no-print">
    <a href="<?= site_url('transaksi/detail/' . $header['nomor']) ?>" class="kembali">← Kembali</a>
    <button class="cetak" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
</div>

<div class="struk <?= $batal ? 'is-batal' : '' ?>">
    <div class="center">
        <div class="toko"><?= strtoupper(esc($toko->nama)) ?></div>
        <div><?= esc($toko->alamat) ?></div>
        <div><?= esc($toko->telepon) ?></div>
        <div class="center"><span class="stempel <?= $batal ? 'batal' : ($belum ? 'belum' : 'lunas') ?>"><?= $batal ? 'BATAL' : ($belum ? 'BELUM LUNAS' : 'LUNAS') ?></span></div>
    </div>

    <div class="garis"></div>

    <div class="flex"><span>No. Nota:</span> <span class="bold"><?= esc($header['nomor']) ?></span></div>
    <div class="flex"><span>Tanggal:</span> <span><?= tgl_indo($header['tanggal']) ?></span></div>
    <div class="flex"><span>Kasir:</span> <span><?= esc($header['kasir'] ?: '-') ?></span></div>
    <div class="flex"><span>Metode:</span> <span><?= esc(label_metode($header['metode_bayar'])) ?></span></div>
    <div class="flex"><span>Pelanggan:</span> <span><?= esc($header['nama_customer']) ?></span></div>
    <div class="flex"><span>Alamat:</span> <span><?= esc($header['alamat'] ?: '-') ?></span></div>
    <div class="flex"><span>HP:</span> <span><?= esc($header['hp'] ?: '-') ?></span></div>

    <div class="garis"></div>

    <?php foreach ($items as $i => $it): ?>
    <div class="item">
        <div class="nama"><?= $i+1 ?>. <?= esc($it['nama_barang']) ?></div>
        <div class="alamat">
            <?php $meta = array_filter([$it['ukuran'] ? 'Ukuran '.$it['ukuran'] : null, $it['warna']]); ?>
            <?= esc(implode(' · ', $meta)) ?>
        </div>
        <div class="detail">
            <span><?= $it['jumlah'] ?> x <?= rupiah($it['harga']) ?><?= $it['diskon'] > 0 ? ' (-'.persen($it['diskon']).'%)' : '' ?></span>
            <span class="bold"><?= rupiah($it['total']) ?></span>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="garis"></div>

    <div class="flex"><span>Total Barang</span><span><?= $totalQty ?> pcs</span></div>
    <div class="flex"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
    <div class="flex"><span>Total Diskon</span><span>- <?= rupiah($totalDiskon) ?></span></div>

    <div class="garis-tebal"></div>
    <div class="flex total-box"><span>GRAND TOTAL</span><span><?= rupiah($grandTotal) ?></span></div>

    <div class="garis"></div>

    <?php if ($batal): ?>
        <p class="alamat center">Dibatalkan: <?= esc($header['alasan_batal'] ?: '-') ?></p>
    <?php elseif (! empty($header['catatan'])): ?>
        <p class="alamat center">Catatan: <?= esc($header['catatan']) ?></p>
    <?php endif; ?>

    <div class="center" style="margin-top:8px;">
        Terima kasih telah berbelanja<br>
        di <?= esc($toko->nama) ?> ♥<br><br>
        *** Barang yang sudah dibeli ***<br>
        *** tidak dapat ditukar / dikembalikan ***
    </div>
</div>

</body>
</html>