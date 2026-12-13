<?php declare(strict_types=1) ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($toko['nama']) ?>, laundry kiloan dan satuan di <?= e($toko['alamat']) ?>. Bisa antar jemput ke rumah.">
    <title><?= e($judul ?? '') ?> · <?= e($toko['nama']) ?></title>
    <link rel="stylesheet" href="<?= e(aset('/assets/css/app.css')) ?>">
</head>
<body class="halaman-publik">
<header class="publik-kepala">
    <div class="publik-wadah publik-kepala-isi">
        <a class="publik-merek" href="<?= e(url('/')) ?>">🧺 <?= e($toko['nama']) ?></a>
        <nav class="publik-nav" aria-label="Navigasi utama">
            <a href="<?= e(url('/#layanan')) ?>">Layanan</a>
            <a href="<?= e(url('/#cara-kerja')) ?>">Cara kerja</a>
            <a href="<?= e(url('/#kontak')) ?>">Kontak</a>
        </nav>
        <a class="tombol tombol-kecil" href="<?= e(url('/jemput')) ?>">Ajukan Jemput</a>
    </div>
</header>

<?= $konten ?>

<footer id="kontak" class="publik-kaki">
    <div class="publik-wadah publik-kaki-grid">
        <div>
            <strong class="publik-merek">🧺 <?= e($toko['nama']) ?></strong>
            <p>Laundry kiloan dan satuan dengan layanan antar jemput.</p>
        </div>
        <div>
            <h2>Kunjungi kami</h2>
            <p><?= e($toko['alamat']) ?></p>
            <?php if ($toko['jam_buka'] !== ''): ?><p>Buka <?= e($toko['jam_buka']) ?></p><?php endif; ?>
            <p><a href="<?= e(tautan_peta($toko['alamat'])) ?>" target="_blank" rel="noopener">Lihat di peta</a></p>
        </div>
        <div>
            <h2>Hubungi</h2>
            <?php if ($toko['whatsapp'] !== ''): ?>
                <p><a href="<?= e(tautan_wa($toko['whatsapp'])) ?>" target="_blank" rel="noopener">WhatsApp <?= e($toko['whatsapp']) ?></a></p>
            <?php endif; ?>
            <p><a href="<?= e(url('/jemput')) ?>">Ajukan antar jemput</a></p>
            <p><a href="<?= e(url(empty($pengguna) ? '/login' : '/dashboard')) ?>"><?= empty($pengguna) ? 'Masuk petugas' : 'Dashboard petugas' ?></a></p>
        </div>
    </div>
    <div class="publik-wadah"><p class="publik-hak">© <?= e(date('Y')) ?> <?= e($toko['nama']) ?></p></div>
</footer>
</body>
</html>
