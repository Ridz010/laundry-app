<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Autoloader PSR-4 buatan sendiri: App\Models\Pelanggan -> app/Models/Pelanggan.php.
 * Konsep PBO: class dengan constructor berparameter dan method yang
 * didaftarkan sebagai callback ke spl_autoload_register.
 */
final class Autoloader
{
    public function __construct(
        private readonly string $prefix,
        private readonly string $baseDir,
    ) {
    }

    public function register(): void
    {
        spl_autoload_register([$this, 'load']);
    }

    public function load(string $class): void
    {
        if (!str_starts_with($class, $this->prefix)) {
            return;
        }

        $relative = substr($class, strlen($this->prefix));
        $file = rtrim($this->baseDir, '/\\') . '/' . str_replace('\\', '/', $relative) . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
}
