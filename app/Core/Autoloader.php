<?php

declare(strict_types=1);

namespace App\Core;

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
