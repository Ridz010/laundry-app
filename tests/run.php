<?php

declare(strict_types=1);

/*
 * Menjalankan semua tes: php tests/run.php
 * Tes basis data (DriverSwitchTest, IntegrationTest) dilewati (S) bila MySQL
 * belum siap; tes lain tetap berjalan.
 */

use Tests\DomainTest;
use Tests\DriverSwitchTest;
use Tests\IntegrationTest;
use Tests\QueryBuilderTest;

$config = require __DIR__ . '/bootstrap.php';

$daftarUji = [
    new DomainTest(),
    new QueryBuilderTest(),
    new DriverSwitchTest($config),
    new IntegrationTest($config),
];

$lulus = 0;
$gagal = [];
$dilewati = [];
foreach ($daftarUji as $uji) {
    $hasil = $uji->jalankan();
    $lulus += $hasil['lulus'];
    $gagal = array_merge($gagal, $hasil['gagal']);
    $dilewati = array_merge($dilewati, $hasil['dilewati']);
}

echo "\n\n";
foreach ($dilewati as $d) {
    echo "DILEWATI: {$d}\n";
}
foreach ($gagal as $g) {
    echo "GAGAL: {$g}\n\n";
}
printf("%d lulus, %d gagal, %d dilewati\n", $lulus, count($gagal), count($dilewati));
exit($gagal === [] ? 0 : 1);
