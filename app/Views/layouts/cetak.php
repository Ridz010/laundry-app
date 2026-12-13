<?php declare(strict_types=1) ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? '') ?></title>
    <link rel="stylesheet" href="<?= e(aset('/assets/css/app.css')) ?>">
</head>
<body class="halaman-cetak">
<?= $konten ?>
</body>
</html>
