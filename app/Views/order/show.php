<?php declare(strict_types=1) ?>
<div class="judul-baris">
    <h1>Order #<?= e($order->getId()) ?></h1>
    <a class="tombol tombol-garis" href="<?= e(url('/order/nota/' . $order->getId())) ?>" target="_blank">Cetak nota</a>
</div>

<section class="kartu">
    <dl class="info">
        <dt>Pelanggan</dt>
        <dd><a href="<?= e(url('/pelanggan/show/' . $order->getIdPelanggan())) ?>"><?= e($order->getNamaPelanggan()) ?></a></dd>
        <dt>Tanggal masuk</dt><dd><?= e(tanggal($order->getTanggalMasuk())) ?></dd>
        <dt>Estimasi selesai</dt><dd><?= e(tanggal($order->getEstimasiSelesai(), true)) ?></dd>
        <dt>Waktu ambil</dt><dd><?= e(tanggal($order->getWaktuAmbil(), true)) ?></dd>
        <dt>Status cucian</dt>
        <dd><span class="<?= e(badge($order->getStatusCucian())) ?>"><?= e($order->getStatusCucian()) ?></span></dd>
        <dt>Pembayaran</dt>
        <dd><span class="<?= e(badge($order->getStatusPembayaran())) ?>"><?= e($order->getStatusPembayaran()) ?></span></dd>
    </dl>

    <?php if ($statusBerikutnya !== []): ?>
        <div class="aksi">
            <?php foreach ($statusBerikutnya as $s): ?>
                <form method="post" action="<?= e(url('/order/status/' . $order->getId())) ?>">
                    <?= csrf_field($csrfToken) ?>
                    <input type="hidden" name="status_cucian" value="<?= e($s) ?>">
                    <button type="submit" class="tombol <?= $s === $statusBerikutnya[0] ? '' : 'tombol-garis' ?>">Tandai <?= e($s) ?></button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="kartu">
    <div class="judul-baris">
        <h2>Antar jemput</h2>
        <?php if ($order->getStatusCucian() !== 'Diambil'): ?>
            <a class="tombol tombol-garis tombol-kecil" href="<?= e(url('/antar-jemput/create?order=' . $order->getId())) ?>">+ Jadwalkan antar</a>
        <?php endif; ?>
    </div>
    <?php if ($antarJemput === []): ?>
        <p class="kosong">Cucian diantar dan diambil sendiri di toko.</p>
    <?php else: ?>
        <ul class="daftar">
            <?php foreach ($antarJemput as $j): ?>
                <li>
                    <a href="<?= e(url('/antar-jemput/show/' . $j->getId())) ?>">
                        <span>
                            <span class="<?= e(badge($j->getJenis())) ?>"><?= e($j->getJenis()) ?></span>
                            <?= e(tanggal($j->getJadwal(), true)) ?><br>
                            <span class="kecil"><?= e($j->getAlamat()) ?></span>
                        </span>
                        <span class="<?= e(badge($j->getStatus())) ?>"><?= e($j->getStatus()) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="kartu">
    <h2>Rincian layanan</h2>
    <div class="tabel-gulir">
        <table class="tabel">
            <thead><tr><th>Layanan</th><th class="kanan">Jumlah</th><th class="kanan">Harga</th><th class="kanan">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($order->getDetail() as $d): ?>
                <tr>
                    <td><?= e($d->getLabelLayanan()) ?></td>
                    <td class="kanan"><?= e(angka($d->getJumlah())) ?> <?= e($d->getSatuan()) ?></td>
                    <td class="kanan"><?= e(rupiah($d->getHargaSatuan())) ?></td>
                    <td class="kanan"><?= e(rupiah($d->getSubtotal())) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr><th colspan="3">Total</th><th class="kanan"><?= e(rupiah($order->getTotalHarga())) ?></th></tr>
            <tr><td colspan="3">Sudah dibayar</td><td class="kanan"><?= e(rupiah($order->getTotalDibayar())) ?></td></tr>
            <tr><th colspan="3">Sisa tagihan</th><th class="kanan"><?= e(rupiah($order->getSisaTagihan())) ?></th></tr>
            </tfoot>
        </table>
    </div>
</section>

<section class="kartu">
    <h2>Pembayaran</h2>
    <?php if ($pembayaran === []): ?>
        <p class="kosong">Belum ada pembayaran.</p>
    <?php else: ?>
        <ul class="daftar">
            <?php foreach ($pembayaran as $b): ?>
                <li><div><span><?= e(tanggal($b->getWaktu(), true)) ?> · <?= e($b->getMetode()) ?></span>
                    <strong><?= e(rupiah($b->getJumlahBayar())) ?></strong></div></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($order->getSisaTagihan() > 0): ?>
        <form method="post" action="<?= e(url('/pembayaran/store/' . $order->getId())) ?>" class="formulir">
            <?= csrf_field($csrfToken) ?>
            <fieldset class="pilihan">
                <legend>Metode</legend>
                <?php foreach ($metode as $i => $m): ?>
                    <label class="pil">
                        <input type="radio" name="metode_pembayaran" value="<?= e($m) ?>"
                            <?= ($old['metode_pembayaran'] ?? $metode[0]) === $m ? 'checked' : '' ?>>
                        <?= e($m) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <?php if (isset($errors['metode_pembayaran'])): ?><p class="error"><?= e($errors['metode_pembayaran']) ?></p><?php endif; ?>
            <label>Jumlah bayar (maks. <?= e(rupiah($order->getSisaTagihan())) ?>)
                <input type="number" name="jumlah_bayar" min="1" step="1" max="<?= e($order->getSisaTagihan()) ?>" inputmode="numeric" required
                       value="<?= e($old['jumlah_bayar'] ?? (int) $order->getSisaTagihan()) ?>">
            </label>
            <?php if (isset($errors['jumlah_bayar'])): ?><p class="error"><?= e($errors['jumlah_bayar']) ?></p><?php endif; ?>
            <button type="submit" class="tombol tombol-penuh">Catat Pembayaran</button>
        </form>
    <?php endif; ?>
</section>
