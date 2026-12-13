<?php declare(strict_types=1) ?>
<section class="kartu sempit">
    <h1>Masuk</h1>
    <form method="post" action="<?= e(url('/login')) ?>" class="formulir">
        <?= csrf_field($csrfToken) ?>
        <label>Username
            <input type="text" name="username" value="<?= e($old['username'] ?? '') ?>" autocomplete="username" required autofocus>
        </label>
        <?php if (isset($errors['username'])): ?><p class="error"><?= e($errors['username']) ?></p><?php endif; ?>

        <label>Password
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif; ?>

        <button type="submit" class="tombol tombol-penuh">Masuk</button>
    </form>
    <p class="tengah kecil"><a href="<?= e(url('/')) ?>">Kembali ke beranda</a></p>
</section>
