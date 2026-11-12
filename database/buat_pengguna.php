<?php

declare(strict_types=1);

/*
 * Membuat akun baru atau mengganti password akun yang sudah ada.
 *   php database/buat_pengguna.php <username> <password> [pemilik|kasir]
 * Contoh mengganti password awal pemilik:
 *   php database/buat_pengguna.php samsudin PasswordBaruYangKuat pemilik
 */

use App\Core\Autoloader;
use App\Core\Model;
use App\Database\ConnectionFactory;
use App\Exceptions\AppException;
use App\Models\Pengguna;

if (PHP_SAPI !== 'cli') {
    exit('Hanya untuk command line.');
}

$root = dirname(__DIR__);
require $root . '/app/Core/Autoloader.php';
(new Autoloader('App\\', $root . '/app'))->register();
$config = require $root . '/config/config.php';

[, $username, $password, $peran] = $argv + [null, null, null, Pengguna::PERAN_KASIR];
if ($username === null || $password === null) {
    fwrite(STDERR, "Pemakaian: php database/buat_pengguna.php <username> <password> [pemilik|kasir]\n");
    exit(1);
}

try {
    Model::setConnection(ConnectionFactory::make($config['db']));
    $pengguna = Pengguna::baru($username, $password, $peran);
    $pengguna->simpan();
    echo "Akun '{$username}' ({$peran}) tersimpan.\n";
} catch (AppException $e) {
    fwrite(STDERR, 'Gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
