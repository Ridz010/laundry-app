<?php

declare(strict_types=1);

namespace App\Exceptions;

class ValidationException extends AppException
{

    public function __construct(private readonly array $errors)
    {
        parent::__construct(
            'Validasi gagal: ' . implode(' ', $errors),
            'Data yang diisi belum benar: ' . implode(' ', $errors),
            422,
        );
    }

    public static function untuk(string $field, string $pesan): self
    {
        return new self([$field => $pesan]);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
