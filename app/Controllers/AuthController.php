<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Exceptions\ValidationException;
use App\Models\Pengguna;
use App\Validation\Validator;

final class AuthController extends Controller
{
    private const MAKS_GAGAL = 5;
    private const JEDA_DETIK = 60;

    protected function wajibLogin(): bool
    {
        return false;
    }

    public function formLogin(): void
    {
        if ($this->pengguna() !== null) {
            $this->redirect('/dashboard');

            return;
        }
        $this->render('auth/login', ['judul' => 'Masuk']);
    }

    public function login(): void
    {
        $username = (string) $this->request->input('username', '');
        $password = $this->request->inputMentah('password');

        $terkunciSampai = (int) $this->session->get('login_terkunci_sampai', 0);
        if ($terkunciSampai > time()) {
            $this->gagalKe('/login', 'Terlalu banyak percobaan. Coba lagi dalam ' . ($terkunciSampai - time()) . ' detik.');

            return;
        }

        try {
            Validator::make(['username' => $username, 'password' => $password], Pengguna::rules())->validasi();
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/login', $e, ['username' => $username]);

            return;
        }

        $pengguna = Pengguna::cariUsername($username);
        if ($pengguna === null || !$pengguna->cocokkanPassword($password)) {
            $this->catatGagal();
            $this->session->flash('old', ['username' => $username]);
            $this->gagalKe('/login', 'Username atau password salah.');

            return;
        }
        if (!$pengguna->isAktif()) {
            $this->gagalKe('/login', 'Akun ini sudah dinonaktifkan. Hubungi pemilik.');

            return;
        }

        $this->session->regenerasi();
        $this->session->hapus('login_gagal');
        $this->session->set('pengguna', $pengguna->dataSesi());
        $this->suksesKe('/dashboard', 'Selamat datang, ' . $pengguna->getUsername() . ' (' . $pengguna->getPeran() . ').');
    }

    public function logout(): void
    {
        $this->session->akhiri();
        $this->redirect('/login');
    }

    private function catatGagal(): void
    {
        $gagal = (int) $this->session->get('login_gagal', 0) + 1;
        $this->session->set('login_gagal', $gagal);
        if ($gagal >= self::MAKS_GAGAL) {
            $this->session->set('login_terkunci_sampai', time() + self::JEDA_DETIK);
            $this->session->set('login_gagal', 0);
        }
    }
}
