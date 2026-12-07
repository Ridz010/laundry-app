<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\NotFoundException;

final class Router
{

    private array $rute = ['GET' => [], 'POST' => []];

    public function get(string $pola, array $handler): void
    {
        $this->rute['GET'][] = ['pola' => $pola, 'handler' => $handler];
    }

    public function post(string $pola, array $handler): void
    {
        $this->rute['POST'][] = ['pola' => $pola, 'handler' => $handler];
    }

    public function dispatch(Request $request, callable $buatController): void
    {
        foreach ($this->rute[$request->method()] ?? [] as $rute) {
            $parameter = $this->cocokkan($rute['pola'], $request->path());
            if ($parameter === null) {
                continue;
            }
            [$kelas, $aksi] = $rute['handler'];
            $buatController($kelas)->jalankan($aksi, $parameter);

            return;
        }

        throw new NotFoundException('Halaman');
    }

    private function cocokkan(string $pola, string $path): ?array
    {
        $regex = preg_replace_callback(
            '/\{([a-z]+)\}/',
            static fn (array $m): string => $m[1] === 'id' ? '(\d+)' : '([a-z0-9-]+)',
            $pola,
        );
        if (!preg_match('#^' . $regex . '$#', $path, $hasil)) {
            return null;
        }

        return array_map(
            static fn (string $v): int|string => ctype_digit($v) ? (int) $v : $v,
            array_slice($hasil, 1),
        );
    }
}
