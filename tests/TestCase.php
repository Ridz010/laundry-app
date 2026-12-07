<?php

declare(strict_types=1);

namespace Tests;

use Throwable;

abstract class TestCase
{
    private int $lulus = 0;

    private array $gagal = [];

    private array $dilewati = [];

    public function jalankan(): array
    {
        foreach (get_class_methods($this) as $method) {
            if (!str_starts_with($method, 'test')) {
                continue;
            }
            try {
                $this->$method();
                $this->lulus++;
                echo '.';
            } catch (Dilewati $e) {
                $this->dilewati[] = static::class . "::{$method} - " . $e->getMessage();
                echo 'S';
            } catch (Throwable $e) {
                $this->gagal[] = static::class . "::{$method}\n    " . $e::class . ': ' . $e->getMessage()
                    . "\n    di " . $e->getFile() . ':' . $e->getLine();
                echo 'F';
            }
        }

        return ['lulus' => $this->lulus, 'gagal' => $this->gagal, 'dilewati' => $this->dilewati];
    }

    protected function assertSame(mixed $harapan, mixed $aktual, string $pesan = ''): void
    {
        if ($harapan !== $aktual) {
            throw new GagalUji(trim($pesan . ' Diharapkan ' . var_export($harapan, true) . ', didapat ' . var_export($aktual, true)));
        }
    }

    protected function assertTrue(bool $kondisi, string $pesan = 'Kondisi bernilai false'): void
    {
        if (!$kondisi) {
            throw new GagalUji($pesan);
        }
    }

    protected function assertThrows(string $kelas, callable $aksi): Throwable
    {
        try {
            $aksi();
        } catch (Throwable $e) {
            if ($e instanceof $kelas) {
                return $e;
            }
            throw new GagalUji("Diharapkan {$kelas}, didapat " . $e::class . ': ' . $e->getMessage());
        }
        throw new GagalUji("Diharapkan {$kelas} dilempar, tetapi tidak ada exception.");
    }

    protected function lewati(string $alasan): never
    {
        throw new Dilewati($alasan);
    }
}
