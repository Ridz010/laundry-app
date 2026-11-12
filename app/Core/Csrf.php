<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;

/**
 * Perlindungan CSRF: satu token acak per session, wajib dikirim pada setiap
 * form POST (field _csrf) dan dibandingkan dengan hash_equals.
 */
final class Csrf
{
    public const FIELD = '_csrf';
    private const KUNCI = '_csrf_token';

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::KUNCI);
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::KUNCI, $token);
        }

        return $token;
    }

    public function validasi(mixed $kiriman): void
    {
        if (!is_string($kiriman) || !hash_equals($this->token(), $kiriman)) {
            throw new AppException(
                'Token CSRF tidak cocok.',
                'Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
                419,
            );
        }
    }
}
