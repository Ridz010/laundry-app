<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Exceptions\ValidationException;
use App\Models\Pengguna;
use App\Validation\Validator;

final class PenggunaController extends Controller
{
    protected function hakHalaman(): ?string
    {
        return Pengguna::HAK_KELOLA_PENGGUNA;
    }

    public function index(): void
    {
        $this->render('pengguna/index', [
            'judul'    => 'Pengguna',
            'daftar'   => Pengguna::semua(),
            'idSaya'   => (int) $this->pengguna()['id'],
            'hakAkses' => Pengguna::HAK_AKSES,
        ]);
    }

    public function create(): void
    {
        $this->render('pengguna/form', ['judul' => 'Tambah Pengguna', 'akun' => null]);
    }

    public function store(): void
    {
        $input = $this->request->semuaInput();
        $password = $this->request->inputMentah('password');
        try {
            $data = Validator::make($input, [
                'username' => 'required|username',
                'peran'    => 'required|in:' . implode(',', Pengguna::DAFTAR_PERAN),
            ])->validasi();
            $this->pastikanKonfirmasi($password);
            $akun = Pengguna::baru($data['username'], $password, $data['peran']);
            $akun->simpanBaru();
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/pengguna/create', $e, $this->tanpaPassword($input));

            return;
        }
        $this->suksesKe('/pengguna', 'Akun ' . $akun->getUsername() . ' (' . $akun->getPeran() . ') dibuat. Berikan password awal kepada pemiliknya.');
    }

    public function edit(int $id): void
    {
        $this->render('pengguna/form', ['judul' => 'Ubah Pengguna', 'akun' => Pengguna::temukan($id)]);
    }

    public function update(int $id): void
    {
        $akun = Pengguna::temukan($id);
        $input = $this->request->semuaInput();
        $password = $this->request->inputMentah('password');
        try {
            $data = Validator::make($input, [
                'peran' => 'required|in:' . implode(',', Pengguna::DAFTAR_PERAN),
            ])->validasi();
            if ($id === (int) $this->pengguna()['id'] && $data['peran'] !== $akun->getPeran()) {
                throw ValidationException::untuk('peran', 'Anda tidak bisa mengubah peran akun sendiri.');
            }
            $akun->ubahPeran($data['peran']);
            if ($password !== '') {
                $this->pastikanKonfirmasi($password);
                $akun->gantiPassword($password);
            }
            $akun->simpanPerubahan();
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/pengguna/edit/' . $id, $e, $this->tanpaPassword($input));

            return;
        }
        $this->suksesKe('/pengguna', 'Akun ' . $akun->getUsername() . ' diperbarui.' . ($password !== '' ? ' Password sudah diganti.' : ''));
    }

    public function status(int $id): void
    {
        $akun = Pengguna::temukan($id);
        try {
            if ($id === (int) $this->pengguna()['id']) {
                throw ValidationException::untuk('aktif', 'Anda tidak bisa menonaktifkan akun sendiri.');
            }
            if ($akun->isAktif()) {
                $akun->nonaktifkan();
            } else {
                $akun->aktifkan();
            }
            $akun->simpanPerubahan();
        } catch (ValidationException $e) {
            $this->gagalKe('/pengguna', implode(' ', $e->errors()));

            return;
        }
        $this->suksesKe('/pengguna', 'Akun ' . $akun->getUsername() . ($akun->isAktif() ? ' diaktifkan kembali.' : ' dinonaktifkan dan tidak bisa login lagi.'));
    }

    private function pastikanKonfirmasi(string $password): void
    {
        if ($password !== $this->request->inputMentah('konfirmasi_password')) {
            throw ValidationException::untuk('konfirmasi_password', 'Konfirmasi password tidak sama.');
        }
    }

    private function tanpaPassword(array $input): array
    {
        unset($input['password'], $input['konfirmasi_password']);

        return $input;
    }
}
