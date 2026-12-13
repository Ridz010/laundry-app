<?php

declare(strict_types=1);

use App\Models\Pengguna;
?>
<section class="kartu sempit">
    <h1>Ganti Password</h1>
    <p class="kecil">Masuk sebagai <strong><?= e($pengguna['username']) ?></strong> (<?= e($pengguna['peran']) ?>).</p>
    <form method="post" action="<?= e(url('/akun/password')) ?>" class="formulir">
        <?= csrf_field($csrfToken) ?>
        <label>Password lama
            <input type="password" name="password_lama" autocomplete="current-password" required>
        </label>
        <?php if (isset($errors['password_lama'])): ?><p class="error"><?= e($errors['password_lama']) ?></p><?php endif; ?>

        <label>Password baru <span class="kecil">(minimal <?= e(Pengguna::PANJANG_PASSWORD_MIN) ?> karakter)</span>
            <input type="password" name="password" minlength="<?= e(Pengguna::PANJANG_PASSWORD_MIN) ?>" autocomplete="new-password" required>
        </label>
        <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif; ?>

        <label>Ulangi password baru
            <input type="password" name="konfirmasi_password" autocomplete="new-password" required>
        </label>
        <?php if (isset($errors['konfirmasi_password'])): ?><p class="error"><?= e($errors['konfirmasi_password']) ?></p><?php endif; ?>

        <div class="aksi">
            <button type="submit" class="tombol">Simpan Password</button>
            <a class="tombol tombol-garis" href="<?= e(url('/dashboard')) ?>">Batal</a>
        </div>
    </form>
</section>
