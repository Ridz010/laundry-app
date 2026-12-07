<?php

declare(strict_types=1);

namespace App\Exceptions;

class NotFoundException extends AppException
{
    public function __construct(string $apa = 'Halaman')
    {
        parent::__construct($apa . ' tidak ditemukan.', $apa . ' tidak ditemukan.', 404);
    }
}
