<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Input atau state objek tidak valid. Membawa daftar error per field,
 * mis. ['nama_pelanggan' => 'Nama pelanggan wajib diisi.'].
 */
class ValidationException extends AppException
{
    /** @param array<string, string> $errors */
    public function __construct(private readonly array $errors)
    {
        parent::__construct(
            'Validasi gagal: ' . implode(' ', $errors),
            'Data yang diisi belum benar: ' . implode(' ', $errors),
            422,
        );
    }

    /** Pintasan untuk satu field. */
    public static function untuk(string $field, string $pesan): self
    {
        return new self([$field => $pesan]);
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
