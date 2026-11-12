<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

/**
 * Kegagalan basis data dari driver mana pun (PDO atau MySQLi).
 * Kode error MySQL disimpan agar lapisan atas bisa menerjemahkannya
 * menjadi pesan ramah, mis. pelanggaran FOREIGN KEY RESTRICT.
 */
class DatabaseException extends AppException
{
    private const ERR_DUPLIKAT = 1062;
    private const ERR_FK_INDUK_DIPAKAI = 1451;
    private const ERR_FK_INDUK_TIDAK_ADA = 1452;
    private const ERR_CHECK = 3819;

    public function __construct(
        string $message,
        private readonly int $kodeMysql = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            $message,
            'Terjadi gangguan pada basis data. Data Anda tidak berubah, silakan coba lagi.',
            500,
            $previous,
        );
    }

    public function kodeMysql(): int
    {
        return $this->kodeMysql;
    }

    /** Baris induk masih dirujuk tabel lain (ON DELETE RESTRICT). */
    public function isForeignKeyViolation(): bool
    {
        return in_array($this->kodeMysql, [self::ERR_FK_INDUK_DIPAKAI, self::ERR_FK_INDUK_TIDAK_ADA], true);
    }

    public function isDuplicate(): bool
    {
        return $this->kodeMysql === self::ERR_DUPLIKAT;
    }

    public function isCheckViolation(): bool
    {
        return $this->kodeMysql === self::ERR_CHECK;
    }
}
