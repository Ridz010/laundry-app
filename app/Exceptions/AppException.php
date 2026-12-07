<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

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
