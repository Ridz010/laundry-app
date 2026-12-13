<?php declare(strict_types=1) ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? '') ?> · <?= e($namaAplikasi) ?></title>
    <link rel="stylesheet" href="<?= e(aset('/assets/css/app.css')) ?>">
</head>
<body>
<header class="kepala">
    <a class="merek" href="<?= e(url(empty($pengguna) ? '/' : '/dashboard')) ?>">🧺 <?= e($namaAplikasi) ?></a>
    <?php if (!empty($pengguna)): ?>
        <form method="post" action="<?= e(url('/logout')) ?>" class="keluar">
            <?= csrf_field($csrfToken) ?>
            <a class="akun" href="<?= e(url('/akun/password')) ?>" title="Ganti password">
                <?= e($pengguna['username']) ?> <span class="peran"><?= e($pengguna['peran']) ?></span>
            </a>
            <button type="submit" class="tombol tombol-garis tombol-kecil">Keluar</button>
        </form>
    <?php endif; ?>
</header>

<?php if (!empty($pengguna)): ?>
<nav class="menu">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a>
    <a href="<?= e(url('/order/create')) ?>" class="menu-utama">+ Order Baru</a>
    <a href="<?= e(url('/order')) ?>">Order</a>
    <a href="<?= e(url('/antar-jemput')) ?>">Antar Jemput</a>
    <a href="<?= e(url('/pelanggan')) ?>">Pelanggan</a>
    <a href="<?= e(url('/layanan')) ?>">Layanan</a>
    <a href="<?= e(url('/laporan')) ?>">Laporan</a>
    <?php if (boleh($pengguna, App\Models\Pengguna::HAK_KELOLA_PENGGUNA)): ?>
        <a href="<?= e(url('/pengguna')) ?>">Pengguna</a>
    <?php endif; ?>
</nav>
<?php endif; ?>

<main class="isi">
    <?php if (!empty($flash['sukses'])): ?>
        <div class="pesan pesan-sukses" role="status"><?= e($flash['sukses']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['gagal'])): ?>
        <div class="pesan pesan-gagal" role="alert"><?= e($flash['gagal']) ?></div>
    <?php endif; ?>

    <?= $konten ?>
</main>
</body>
</html>
