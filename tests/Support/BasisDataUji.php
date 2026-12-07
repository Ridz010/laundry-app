<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Model;
use App\Database\ConnectionFactory;
use App\Database\DatabaseInterface;
use App\Exceptions\DatabaseException;
use RuntimeException;
use Tests\Dilewati;

final class BasisDataUji
{

    public static function koneksi(array $configDb, string $driver): DatabaseInterface
    {
        try {
            return ConnectionFactory::make(['driver' => $driver] + $configDb);
        } catch (DatabaseException $e) {
            throw new Dilewati("MySQL tidak tersedia ({$driver}): " . ($e->getPrevious()?->getMessage() ?? $e->getMessage()));
        }
    }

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
