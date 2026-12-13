<?php declare(strict_types=1) ?>
<div class="judul-baris">
    <h1>Dashboard</h1>
    <form method="get" action="<?= e(url('/dashboard')) ?>" class="filter">
        <input type="date" name="tanggal" value="<?= e($tanggal->format('Y-m-d')) ?>" aria-label="Tanggal">
        <button type="submit" class="tombol tombol-garis">Lihat</button>
    </form>
</div>
<p class="kecil">Data tanggal <?= e(tanggal($tanggal)) ?></p>

<div class="grid-angka">
    <div class="angka">
        <span class="label">Uang diterima</span>
        <strong><?= e(rupiah($uangDiterima)) ?></strong>
    </div>
    <div class="angka">
        <span class="label">Nilai order masuk</span>
        <strong><?= e(rupiah($nilaiOrder)) ?></strong>
    </div>
    <div class="angka">
        <span class="label">Order masuk</span>
        <strong><?= e($jumlahOrder) ?></strong>
    </div>
    <div class="angka">
        <span class="label">Cucian belum diambil</span>
        <strong><a href="<?= e(url('/order')) ?>"><?= e($belumDiambil) ?></a></strong>
    </div>
    <div class="angka">
        <span class="label">Permintaan jemput baru</span>
        <strong><a href="<?= e(url('/antar-jemput?saring=menunggu')) ?>"><?= e($jemputBaru) ?></a></strong>
    </div>
    <div class="angka">
        <span class="label">Antar jemput s.d. hari ini</span>
        <strong><a href="<?= e(url('/antar-jemput')) ?>"><?= e($antarJemput) ?></a></strong>
    </div>
    <div class="angka angka-lebar">
        <span class="label">Total sisa tagihan (semua order)</span>
        <strong><a href="<?= e(url('/laporan/lihat/sisa-tagihan')) ?>"><?= e(rupiah($sisaTagihan)) ?></a></strong>
    </div>
</div>

<section class="kartu">
    <h2>Transaksi di atas <?= e(rupiah($ambang)) ?></h2>
    <?php if ($transaksiBesar === []): ?>
        <p class="kosong">Belum ada transaksi bernilai besar pada tanggal ini.</p>
    <?php else: ?>
        <ul class="daftar">
            <?php foreach ($transaksiBesar as $o): ?>
                <li>
                    <a href="<?= e(url('/order/show/' . $o->getId())) ?>">
                        <span>#<?= e($o->getId()) ?> · <?= e($o->getNamaPelanggan()) ?></span>
                        <strong><?= e(rupiah($o->getTotalHarga())) ?></strong>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
