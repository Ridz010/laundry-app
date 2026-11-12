<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pembungkus data request HTTP. Controller membaca input dari objek ini,
 * bukan langsung dari $_GET/$_POST, sehingga mudah diuji dari CLI.
 */
final class Request
{
    /**
     * @param array<string, mixed> $get
     * @param array<string, mixed> $post
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $get = [],
        private readonly array $post = [],
    ) {
    }

    public static function dariGlobal(string $basePath): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . trim($path, '/'),
            $_GET,
            $_POST,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /** Nilai dari query string (?kunci=...). */
    public function query(string $kunci, ?string $bawaan = null): ?string
    {
        $nilai = $this->get[$kunci] ?? $bawaan;

        return is_scalar($nilai) ? trim((string) $nilai) : $bawaan;
    }

    /** Nilai dari formulir POST; array dikembalikan apa adanya. */
    public function input(string $kunci, mixed $bawaan = null): mixed
    {
        $nilai = $this->post[$kunci] ?? $bawaan;

        return is_string($nilai) ? trim($nilai) : $nilai;
    }

    /** Nilai POST tanpa trim (untuk password). */
    public function inputMentah(string $kunci): string
    {
        $nilai = $this->post[$kunci] ?? '';

        return is_string($nilai) ? $nilai : '';
    }

    /** @return array<string, mixed> */
    public function semuaInput(): array
    {
        return array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $this->post);
    }
}
