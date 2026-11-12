<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\NotFoundException;

/**
 * Memetakan URL bersih ke Controller@method.
 * Contoh: get('/order/show/{id}', [OrderController::class, 'show'])
 *         -> GET /order/show/3 memanggil OrderController::show(3).
 * Placeholder {id} hanya menerima angka (dikirim sebagai int); placeholder lain
 * menerima huruf kecil, angka, dan tanda minus.
 */
final class Router
{
    /** @var array<string, list<array{pola: string, handler: array{0: class-string<Controller>, 1: string}}>> */
    private array $rute = ['GET' => [], 'POST' => []];

    /** @param array{0: class-string<Controller>, 1: string} $handler */
    public function get(string $pola, array $handler): void
    {
        $this->rute['GET'][] = ['pola' => $pola, 'handler' => $handler];
    }

    /** @param array{0: class-string<Controller>, 1: string} $handler */
    public function post(string $pola, array $handler): void
    {
        $this->rute['POST'][] = ['pola' => $pola, 'handler' => $handler];
    }

    /**
     * Mencari rute yang cocok lalu menjalankan aksinya.
     *
     * @param callable(class-string<Controller>): Controller $buatController
     */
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

    /** @return list<int|string>|null */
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
