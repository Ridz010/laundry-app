<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Akar hierarki exception aplikasi (Tahap D).
 * Membedakan pesan teknis (getMessage, untuk log) dari pesan yang aman
 * ditampilkan ke pengguna (pesanPengguna).
 * Inheritance: DatabaseException, ValidationException, NotFoundException mewarisi kelas ini.
 */
class AppException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly string $pesanPengguna = 'Terjadi kesalahan. Silakan coba lagi.',
        private readonly int $statusHttp = 500,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function pesanPengguna(): string
    {
        return $this->pesanPengguna;
    }

    public function statusHttp(): int
    {
        return $this->statusHttp;
    }
}
