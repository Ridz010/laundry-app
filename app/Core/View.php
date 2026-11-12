<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;

/**
 * Perender template PHP. View hanya menerima data siap tampil dari Controller
 * dan tidak pernah menyentuh basis data.
 */
final class View
{
    /** @param array<string, mixed> $dataBersama data yang tersedia di semua view (mis. pengguna login) */
    public function __construct(
        private readonly string $folder,
        private array $dataBersama = [],
    ) {
    }

    public function bagikan(string $kunci, mixed $nilai): void
    {
        $this->dataBersama[$kunci] = $nilai;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $data = array_merge($this->dataBersama, $data);
        $konten = $this->muat($template, $data);

        return $layout === null ? $konten : $this->muat($layout, $data + ['konten' => $konten]);
    }

    /** @param array<string, mixed> $data */
    private function muat(string $template, array $data): string
    {
        $file = $this->folder . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new AppException("View {$template} tidak ditemukan.");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } finally {
            $hasil = (string) ob_get_clean();
        }

        return $hasil;
    }
}
