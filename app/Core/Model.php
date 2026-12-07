<?php

declare(strict_types=1);

namespace App\Core;

use App\Database\DatabaseInterface;
use App\Database\QueryBuilder;
use App\Exceptions\DatabaseException;
use Throwable;

abstract class Model
{
    private static ?DatabaseInterface $db = null;
    private static int $kedalamanTransaksi = 0;

    abstract public static function tableName(): string;

    abstract public static function rules(): array;

    public static function setConnection(DatabaseInterface $db): void
    {
        self::$db = $db;
    }

    protected static function db(): DatabaseInterface
    {
        if (self::$db === null) {
            throw new DatabaseException('Koneksi basis data belum dipasang (Model::setConnection).');
        }

        return self::$db;
    }

    protected static function query(?string $alias = null): QueryBuilder
    {
        return (new QueryBuilder(self::db()))->table(static::tableName(), $alias);
    }

    protected static function tabel(string $nama, ?string $alias = null): QueryBuilder
    {
        return (new QueryBuilder(self::db()))->table($nama, $alias);
    }

    public static function transaksi(callable $kerja): mixed
    {
        $db = self::db();
        if (self::$kedalamanTransaksi === 0) {
            $db->beginTransaction();
        }
        self::$kedalamanTransaksi++;

        try {
            $hasil = $kerja();
            self::$kedalamanTransaksi--;
            if (self::$kedalamanTransaksi === 0) {
                $db->commit();
            }

            return $hasil;
        } catch (Throwable $e) {
            self::$kedalamanTransaksi--;
            if (self::$kedalamanTransaksi === 0) {
                $db->rollback();
            }
            throw $e;
        }
    }
}
