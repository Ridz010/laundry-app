<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Pengguna;
use DateTimeImmutable;

/**
 * Kelas dasar semua Controller (Tahap C: abstract class + template method).
 * jalankan() adalah alur tetap (cek login -> panggil aksi); subclass hanya
 * menulis aksi dan boleh meng-override wajibLogin().
 * Controller hanya: membaca request, memanggil Model, memilih View.
 */
abstract class Controller
{
    private ?string $redirectTerakhir = null;

    /** @param array<string, mixed> $config */
    public function __construct(
        protected readonly Request $request,
        protected readonly Session $session,
        protected readonly View $view,
        protected readonly array $config,
    ) {
    }

    /** @param list<int|string> $parameter */
    final public function jalankan(string $aksi, array $parameter = []): void
    {
        if ($this->wajibLogin() && $this->pengguna() === null) {
            $this->session->flash('gagal', 'Silakan masuk terlebih dahulu.');
            $this->redirect('/login');

            return;
        }
        if (!method_exists($this, $aksi)) {
            throw new NotFoundException('Halaman');
        }
        $this->$aksi(...$parameter);
    }

    /** Override menjadi false untuk halaman publik (mis. login). */
    protected function wajibLogin(): bool
    {
        return true;
    }

    /** @return array{id: int, username: string, peran: string}|null */
    protected function pengguna(): ?array
    {
        $data = $this->session->get('pengguna');

        return is_array($data) ? $data : null;
    }

    protected function wajibPemilik(): void
    {
        if (($this->pengguna()['peran'] ?? '') !== Pengguna::PERAN_PEMILIK) {
            throw new AppException('Akses ditolak untuk peran non-pemilik.', 'Halaman ini hanya untuk pemilik.', 403);
        }
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = [], ?string $layout = 'layouts/main'): void
    {
        echo $this->view->render($template, $data + [
            'errors' => $this->session->ambilFlash('errors', []),
            'old'    => $this->session->ambilFlash('old', []),
            'flash'  => [
                'sukses' => $this->session->ambilFlash('sukses'),
                'gagal'  => $this->session->ambilFlash('gagal'),
            ],
        ], $layout);
    }

    protected function redirect(string $path): void
    {
        $this->redirectTerakhir = $path;
        if (!headers_sent()) {
            header('Location: ' . Url::ke($path), true, 303);
        }
    }

    protected function suksesKe(string $path, string $pesan): void
    {
        $this->session->flash('sukses', $pesan);
        $this->redirect($path);
    }

    protected function gagalKe(string $path, string $pesan): void
    {
        $this->session->flash('gagal', $pesan);
        $this->redirect($path);
    }

    /**
     * Kembali ke formulir sambil membawa pesan error per field dan input lama.
     *
     * @param array<string, mixed> $inputLama
     */
    protected function kembaliDenganError(string $path, ValidationException $e, array $inputLama): void
    {
        $this->session->flash('errors', $e->errors());
        $this->session->flash('old', $inputLama);
        $this->gagalKe($path, 'Periksa kembali isian yang ditandai.');
    }

    /** Membaca tanggal Y-m-d dari query string; nilai tidak valid diganti $bawaan. */
    protected function tanggalDariQuery(string $kunci, DateTimeImmutable $bawaan): DateTimeImmutable
    {
        $teks = (string) $this->request->query($kunci, '');
        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $teks);

        return $tanggal !== false && $tanggal->format('Y-m-d') === $teks ? $tanggal : $bawaan;
    }

    /** Tujuan redirect terakhir; dipakai pengujian integrasi. */
    public function redirectTerakhir(): ?string
    {
        return $this->redirectTerakhir;
    }
}
