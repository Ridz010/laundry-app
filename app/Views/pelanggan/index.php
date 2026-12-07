<?php declare(strict_types=1) ?>
<div class="judul-baris">
    <h1>Pelanggan</h1>
    <a class="tombol" href="<?= e(url('/pelanggan/create')) ?>">+ Tambah</a>
</div>

<form method="get" action="<?= e(url('/pelanggan')) ?>" class="filter">
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama, no HP, atau lokasi" aria-label="Cari pelanggan">
    <button type="submit" class="tombol tombol-garis">Cari</button>
</form>

<?php if ($pelanggan === []): ?>
    <p class="kosong">Tidak ada pelanggan<?= $cari !== '' ? ' untuk "' . e($cari) . '"' : '' ?>.</p>
<?php else: ?>
    <ul class="daftar">
        <?php foreach ($pelanggan as $p): ?>
            <li>
                <a href="<?= e(url('/pelanggan/show/' . $p->getId())) ?>">
                    <span><?= e($p->getNama()) ?></span>
                    <span class="kecil"><?= e($p->getNoHp() ?? 'tanpa no HP') ?> · <?= e($p->getLokasi() ?? 'lokasi belum diisi') ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
