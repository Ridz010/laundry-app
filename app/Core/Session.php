<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pembungkus session PHP yang aman: cookie httponly + SameSite, strict mode,
 * regenerasi ID saat login, dan flash message (pesan sekali tampil).
 * Di CLI (pengujian) session disimulasikan dengan array biasa.
 */
final class Session
{
    private const KUNCI_FLASH = '_flash';

    public function start(): void
    {
        if (PHP_SAPI === 'cli') {
            $_SESSION ??= [];

            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('FITRAHSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public function get(string $kunci, mixed $bawaan = null): mixed
    {
        return $_SESSION[$kunci] ?? $bawaan;
    }

    public function set(string $kunci, mixed $nilai): void
    {
        $_SESSION[$kunci] = $nilai;
    }

    public function hapus(string $kunci): void
    {
        unset($_SESSION[$kunci]);
    }

    /** Ganti ID session (mencegah session fixation), dipanggil setelah login. */
    public function regenerasi(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function akhiri(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 3600,
                'path'     => $p['path'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'],
            ]);
            session_destroy();
        }
    }

    /** Simpan data untuk request berikutnya saja (pesan sukses, error form, input lama). */
    public function flash(string $kunci, mixed $nilai): void
    {
        $_SESSION[self::KUNCI_FLASH][$kunci] = $nilai;
    }

    public function ambilFlash(string $kunci, mixed $bawaan = null): mixed
    {
        $nilai = $_SESSION[self::KUNCI_FLASH][$kunci] ?? $bawaan;
        unset($_SESSION[self::KUNCI_FLASH][$kunci]);

        return $nilai;
    }
}
