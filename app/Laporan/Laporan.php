<?php

declare(strict_types=1);

namespace App\Laporan;

interface Laporan
{
    public function judul(): string;

    public function kolom(): array;

    public function baris(): array;

    public function ringkasan(): array;

    public function namaFile(): string;
}
