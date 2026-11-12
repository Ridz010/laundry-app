<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/** Mencatat error teknis ke storage/logs/app.log (tidak pernah ditampilkan ke pengguna). */
final class Logger
{
    public function __construct(private readonly string $file)
    {
    }

    public function error(Throwable $e, string $konteks = ''): void
    {
        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $baris = sprintf(
            "[%s] %s %s: %s di %s:%d %s\n%s\n",
            date('Y-m-d H:i:s'),
            $konteks,
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getPrevious() !== null ? '(sebab: ' . $e->getPrevious()->getMessage() . ')' : '',
            $e->getTraceAsString(),
        );
        error_log($baris, 3, $this->file);
    }
}
