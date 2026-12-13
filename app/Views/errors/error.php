<?php declare(strict_types=1) ?>
<section class="kartu tengah">
    <p class="kode-error"><?= e($kode) ?></p>
    <h1><?= e($judul) ?></h1>
    <p><?= e($pesan) ?></p>
    <?php if (!empty($pengguna)): ?>
        <a class="tombol" href="<?= e(url('/dashboard')) ?>">Kembali ke Dashboard</a>
    <?php else: ?>
        <a class="tombol" href="<?= e(url('/')) ?>">Kembali ke Beranda</a>
    <?php endif; ?>
</section>
