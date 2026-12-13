<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Pengguna;
use DateTimeImmutable;

abstract class Controller
{
    private ?string $redirectTerakhir = null;

    public function __construct(
        protected readonly Request $request,
        protected readonly Session $session,
        protected readonly View $view,
        protected readonly array $config,
    ) {
    }

    final public function jalankan(string $aksi, array $parameter = []): void
    {
        if ($this->wajibLogin()) {
            if ($this->pengguna() === null) {
                $this->session->flash('gagal', 'Silakan masuk terlebih dahulu.');
                $this->redirect('/login');

                return;
            }
            if (!$this->segarkanPengguna()) {
                $this->session->flash('gagal', 'Akun Anda sudah dinonaktifkan. Hubungi pemilik.');
                $this->redirect('/login');

                return;
            }
            if ($this->hakHalaman() !== null) {
                $this->wajibHak($this->hakHalaman());
            }
        }
        if (!method_exists($this, $aksi)) {
            throw new NotFoundException('Halaman');
        }
        $this->$aksi(...$parameter);
    }

    protected function wajibLogin(): bool
    {
        return true;
    }

    protected function hakHalaman(): ?string
    {
        return null;
    }

    protected function pengguna(): ?array
    {
        $data = $this->session->get('pengguna');

        return is_array($data) ? $data : null;
    }

    protected function wajibHak(string $hak): void
    {
        if (!Pengguna::boleh($this->pengguna()['peran'] ?? null, $hak)) {
            throw new AppException("Akses {$hak} ditolak.", 'Halaman ini hanya untuk pemilik.', 403);
        }
    }

    private function segarkanPengguna(): bool
    {
        try {
            $akun = Pengguna::temukan((int) ($this->pengguna()['id'] ?? 0));
        } catch (NotFoundException) {
            $akun = null;
        }
        if ($akun === null || !$akun->isAktif()) {
            $this->session->hapus('pengguna');

            return false;
        }
        $this->session->set('pengguna', $akun->dataSesi());
        $this->view->bagikan('pengguna', $akun->dataSesi());

        return true;
    }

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

    protected function kembaliDenganError(string $path, ValidationException $e, array $inputLama): void
    {
        $this->session->flash('errors', $e->errors());
        $this->session->flash('old', $inputLama);
        $this->gagalKe($path, 'Periksa kembali isian yang ditandai.');
    }

    protected function tanggalDariQuery(string $kunci, DateTimeImmutable $bawaan): DateTimeImmutable
    {
        $teks = (string) $this->request->query($kunci, '');
        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $teks);

        return $tanggal !== false && $tanggal->format('Y-m-d') === $teks ? $tanggal : $bawaan;
    }

    public function redirectTerakhir(): ?string
    {
        return $this->redirectTerakhir;
    }
}
