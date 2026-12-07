<?php

declare(strict_types=1);

namespace App\Database;

use App\Exceptions\AppException;

final class ConnectionFactory
{

    public static function make(array $config): DatabaseInterface
    {
        $koneksi = match (strtolower($config['driver'])) {
            'pdo' => new PdoConnection($config),
            'mysqli' => new MysqliConnection($config),
            default => throw new AppException(
                "DB_DRIVER '{$config['driver']}' tidak dikenal (pilih pdo atau mysqli).",
                'Konfigurasi aplikasi belum benar. Hubungi pengelola aplikasi.',
            ),
        };
        $koneksi->connect();

        return $koneksi;
    }
}
