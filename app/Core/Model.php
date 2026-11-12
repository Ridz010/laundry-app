<?php

declare(strict_types=1);

namespace App\Core;

use App\Database\DatabaseInterface;
use App\Database\QueryBuilder;
use App\Exceptions\DatabaseException;
use Throwable;

/**
 * Kelas dasar semua Model (Tahap C: abstraksi + inheritance).
 * - tableName() dan rules() wajib diimplementasikan subclass (method abstrak).
 * - Koneksi disimpan sebagai DatabaseInterface: Model tidak tahu apakah
 *   di baliknya PDO atau MySQLi (polymorphism).
 * - query() menyediakan QueryBuilder untuk tabel milik subclass (late static binding).
 */
abstract class Model
{
    private static ?DatabaseInterface $db = null;
    private static int $kedalamanTransaksi = 0;

    /** Nama tabel di basis data. */
    abstract public static function tableName(): string;

    /**
     * Aturan validasi input formulir untuk Validator, mis. ['tarif' => 'required|numeric|gte:0'].
     *
     * @return array<string, string>
     */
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

    /** QueryBuilder untuk tabel lain (dipakai saat join/agregasi lintas tabel). */
    protected static function tabel(string $nama, ?string $alias = null): QueryBuilder
    {
        return (new QueryBuilder(self::db()))->table($nama, $alias);
    }

    /**
     * Menjalankan $kerja di dalam satu transaksi: commit bila sukses,
     * rollback bila ada exception (exception diteruskan ke pemanggil).
     * Panggilan bersarang ikut transaksi terluar.
     */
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
