<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Exceptions\ValidationException;
use App\Models\Pengguna;

final class AkunController extends Controller
{
    public function formPassword(): void
    {
        $this->render('akun/password', ['judul' => 'Ganti Password']);
    }

    public function gantiPassword(): void
    {
        $akun = Pengguna::temukan((int) $this->pengguna()['id']);
        $lama = $this->request->inputMentah('password_lama');
        $baru = $this->request->inputMentah('password');
        try {
            if (!$akun->cocokkanPassword($lama)) {
                throw ValidationException::untuk('password_lama', 'Password lama salah.');
            }
            if ($baru !== $this->request->inputMentah('konfirmasi_password')) {
                throw ValidationException::untuk('konfirmasi_password', 'Konfirmasi password tidak sama.');
            }
            if ($baru === $lama) {
                throw ValidationException::untuk('password', 'Password baru harus berbeda dari yang lama.');
            }
            $akun->gantiPassword($baru);
            $akun->simpanPerubahan();
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/akun/password', $e, []);

            return;
        }
        $this->session->regenerasi();
        $this->suksesKe('/dashboard', 'Password berhasil diganti.');
    }
}
