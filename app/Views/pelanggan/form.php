<?php

declare(strict_types=1);

$aksi = $pelanggan === null ? '/pelanggan/store' : '/pelanggan/update/' . $pelanggan->getId();
$batal = $pelanggan === null ? '/pelanggan' : '/pelanggan/show/' . $pelanggan->getId();
?>
<section class="kartu sempit">
    <h1><?= e($judul) ?></h1>
    <form method="post" action="<?= e(url($aksi)) ?>" class="formulir">
        <?= csrf_field($csrfToken) ?>
        <label>Nama pelanggan
            <input type="text" name="nama_pelanggan" maxlength="100" required
                   value="<?= e($old['nama_pelanggan'] ?? $pelanggan?->getNama()) ?>">
        </label>
        <?php if (isset($errors['nama_pelanggan'])): ?><p class="error"><?= e($errors['nama_pelanggan']) ?></p><?php endif; ?>

        <label>No HP <span class="kecil">(boleh kosong)</span>
            <input type="tel" name="no_hp" maxlength="20" inputmode="tel"
                   value="<?= e($old['no_hp'] ?? $pelanggan?->getNoHp()) ?>">
        </label>
        <?php if (isset($errors['no_hp'])): ?><p class="error"><?= e($errors['no_hp']) ?></p><?php endif; ?>

        <label>Lokasi / alamat <span class="kecil">(boleh kosong)</span>
            <input type="text" name="lokasi" maxlength="255" placeholder="Alamat, area, atau patokan"
                   value="<?= e($old['lokasi'] ?? $pelanggan?->getLokasi()) ?>">
        </label>
        <?php if (isset($errors['lokasi'])): ?><p class="error"><?= e($errors['lokasi']) ?></p><?php endif; ?>

        <div class="aksi">
            <button type="submit" class="tombol">Simpan</button>
            <a class="tombol tombol-garis" href="<?= e(url($batal)) ?>">Batal</a>
        </div>
    </form>
</section>
