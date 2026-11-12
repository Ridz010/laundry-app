<?php declare(strict_types=1) ?>
<section class="kartu tengah">
    <p class="kode-error"><?= e($kode) ?></p>
    <h1><?= e($judul) ?></h1>
    <p><?= e($pesan) ?></p>
    <a class="tombol" href="<?= e(url('/')) ?>">Kembali ke Dashboard</a>
</section>
