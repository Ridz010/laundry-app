<?php

declare(strict_types=1);

use App\Models\Pengguna;

$aksi = $akun === null ? '/pengguna/store' : '/pengguna/update/' . $akun->getId();
$peranTerpilih = $old['peran'] ?? $akun?->getPeran() ?? Pengguna::PERAN_KASIR;
?>
<section class="kartu sempit">
    <h1><?= e($judul) ?></h1>
    <form method="post" action="<?= e(url($aksi)) ?>" class="formulir">
        <?= csrf_field($csrfToken) ?>

        <?php if ($akun === null): ?>
            <label>Username
                <input type="text" name="username" maxlength="50" required autocomplete="off"
                       pattern="[a-z0-9_.]{3,50}" placeholder="contoh: kasir02"
                       value="<?= e($old['username'] ?? '') ?>">
            </label>
            <p class="kecil">Huruf kecil, angka, titik, atau garis bawah. Tidak bisa diubah setelah dibuat.</p>
            <?php if (isset($errors['username'])): ?><p class="error"><?= e($errors['username']) ?></p><?php endif; ?>
        <?php else: ?>
            <dl class="info"><dt>Username</dt><dd><?= e($akun->getUsername()) ?></dd></dl>
        <?php endif; ?>

        <fieldset class="pilihan">
            <legend>Peran</legend>
            <?php foreach (Pengguna::DAFTAR_PERAN as $peran): ?>
                <label class="pil">
                    <input type="radio" name="peran" value="<?= e($peran) ?>" <?= $peranTerpilih === $peran ? 'checked' : '' ?>>
                    <?= e(ucfirst($peran)) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <?php if (isset($errors['peran'])): ?><p class="error"><?= e($errors['peran']) ?></p><?php endif; ?>

        <label><?= $akun === null ? 'Password awal' : 'Password baru' ?>
            <?php if ($akun !== null): ?><span class="kecil">(kosongkan jika tidak diganti)</span><?php endif; ?>
            <input type="password" name="password" minlength="<?= e(Pengguna::PANJANG_PASSWORD_MIN) ?>" autocomplete="new-password"
                <?= $akun === null ? 'required' : '' ?>>
        </label>
        <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif; ?>

        <label>Ulangi password
            <input type="password" name="konfirmasi_password" autocomplete="new-password" <?= $akun === null ? 'required' : '' ?>>
        </label>
        <?php if (isset($errors['konfirmasi_password'])): ?><p class="error"><?= e($errors['konfirmasi_password']) ?></p><?php endif; ?>

        <div class="aksi">
            <button type="submit" class="tombol">Simpan</button>
            <a class="tombol tombol-garis" href="<?= e(url('/pengguna')) ?>">Batal</a>
        </div>
    </form>
</section>
