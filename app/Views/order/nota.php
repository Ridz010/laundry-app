<?php declare(strict_types=1) ?>
<article class="nota">
    <header>
        <h1><?= e($toko['nama']) ?></h1>
        <p><?= e($toko['alamat']) ?></p>
    </header>
    <p>
        Nota #<?= e($order->getId()) ?><br>
        Pelanggan: <?= e($order->getNamaPelanggan()) ?><br>
        Masuk: <?= e(tanggal($order->getTanggalMasuk())) ?><br>
        Estimasi selesai: <?= e(tanggal($order->getEstimasiSelesai(), true)) ?>
    </p>
    <table>
        <?php foreach ($order->getDetail() as $d): ?>
            <tr>
                <td><?= e($d->getLabelLayanan()) ?><br>
                    <small><?= e(angka($d->getJumlah())) ?> <?= e($d->getSatuan()) ?> × <?= e(rupiah($d->getHargaSatuan())) ?></small></td>
                <td class="kanan"><?= e(rupiah($d->getSubtotal())) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr class="garis"><th>Total</th><th class="kanan"><?= e(rupiah($order->getTotalHarga())) ?></th></tr>
        <?php foreach ($pembayaran as $b): ?>
            <tr><td>Bayar <?= e($b->getMetode()) ?> (<?= e(tanggal($b->getWaktu())) ?>)</td>
                <td class="kanan"><?= e(rupiah($b->getJumlahBayar())) ?></td></tr>
        <?php endforeach; ?>
        <tr><th>Sisa</th><th class="kanan"><?= e(rupiah($order->getSisaTagihan())) ?></th></tr>
    </table>
    <p class="tengah">Status: <?= e($order->getStatusPembayaran()) ?><br>Terima kasih 🙏</p>
    <button type="button" class="tombol tombol-penuh tanpa-cetak" onclick="window.print()">Cetak</button>
</article>
