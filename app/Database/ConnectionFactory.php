<?php

declare(strict_types=1);

namespace App\Database;

use App\Exceptions\AppException;

/**
 * Factory yang memilih implementasi DatabaseInterface dari konfigurasi
 * DB_DRIVER=pdo|mysqli. Pemanggil hanya menerima tipe interface (polymorphism),
 * sehingga mengganti driver cukup mengubah .env.
 */
final class ConnectionFactory
{
    /** @param array{driver: string, host: string, port: int, name: string, user: string, pass: string, charset: string} $config */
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
