<?php declare(strict_types=1) ?>
<div class="judul-baris">
    <h1>Antar Jemput</h1>
    <a class="tombol" href="<?= e(url('/antar-jemput/create')) ?>">+ Jemput</a>
</div>

<nav class="tab">
    <?php foreach ($daftarSaring as $kunci => $label): ?>
        <a href="<?= e(url('/antar-jemput?saring=' . $kunci)) ?>" class="<?= $kunci === $saring ? 'aktif' : '' ?>">
            <?= e($label) ?><?php if ($kunci === 'menunggu' && $jumlahBaru > 0): ?> <span class="hitungan"><?= e($jumlahBaru) ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($jadwal === []): ?>
    <p class="kosong"><?= $saring === 'aktif' || $saring === 'menunggu' ? 'Tidak ada jadwal yang perlu ditangani.' : 'Belum ada data.' ?></p>
<?php else: ?>
    <ul class="daftar">
        <?php foreach ($jadwal as $j): ?>
            <li>
                <a href="<?= e(url('/antar-jemput/show/' . $j->getId())) ?>">
                    <span>
                        <strong><?= e($j->getNamaPelanggan()) ?></strong>
                        <span class="<?= e(badge($j->getJenis())) ?>"><?= e($j->getJenis()) ?></span>
                        <span class="<?= e(badge($j->getStatus())) ?>"><?= e($j->getStatus()) ?></span><br>
                        <span class="kecil"><?= e($j->getAlamat()) ?></span>
                    </span>
                    <span class="kanan">
                        <strong><?= e(tanggal($j->getJadwal(), true)) ?></strong><br>
                        <span class="kecil"><?= e($j->getKurir() ?? 'Kurir belum ditentukan') ?></span>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
