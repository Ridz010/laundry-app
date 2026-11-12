<?php

declare(strict_types=1);

namespace App\Exceptions;

/** Halaman atau data yang diminta tidak ada (HTTP 404). */
class NotFoundException extends AppException
{
    public function __construct(string $apa = 'Halaman')
    {
        parent::__construct($apa . ' tidak ditemukan.', $apa . ' tidak ditemukan.', 404);
    }
}
