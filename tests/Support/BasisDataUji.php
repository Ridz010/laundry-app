<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Model;
use App\Database\ConnectionFactory;
use App\Database\DatabaseInterface;
use App\Exceptions\DatabaseException;
use RuntimeException;
use Tests\Dilewati;

/**
 * Membantu tes yang memakai MySQL sungguhan. Semua perubahan dijalankan di
 * dalam transaksi lalu di-rollback, sehingga data seed tidak berubah.
 */
final class BasisDataUji
{
    /** @param array<string, mixed> $configDb */
    public static function koneksi(array $configDb, string $driver): DatabaseInterface
    {
        try {
            return ConnectionFactory::make(['driver' => $driver] + $configDb);
        } catch (DatabaseException $e) {
            throw new Dilewati("MySQL tidak tersedia ({$driver}): " . ($e->getPrevious()?->getMessage() ?? $e->getMessage()));
        }
    }

    /** Menjalankan $uji di dalam transaksi yang selalu dibatalkan. */
    public static function dalamRollback(DatabaseInterface $db, callable $uji): void
    {
        Model::setConnection($db);
        try {
            Model::transaksi(static function () use ($uji): void {
                $uji();
                throw new RuntimeException('__rollback_uji__');
            });
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== '__rollback_uji__') {
                throw $e;
            }
        }
    }
}
