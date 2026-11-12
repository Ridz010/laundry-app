<?php

declare(strict_types=1);

namespace App\Validation;

use App\Exceptions\ValidationException;
use DateTimeImmutable;

/**
 * Validasi input formulir di Controller sebelum objek domain dibuat (Tahap H).
 * Aturan ditulis sebagai string, mis. 'required|numeric|gt:0'.
 *
 * Aturan tersedia: required, nullable, max:n, min:n, numeric, integer, gt:n,
 * gte:n, in:a,b,c, date (Y-m-d), datetime (Y-m-d\TH:i), phone, username.
 *
 * Angka berformat Indonesia ("2,5") dinormalkan menjadi "2.5".
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];
    /** @var array<string, mixed> */
    private array $bersih = [];

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules
     */
    private function __construct(private readonly array $data, private readonly array $rules)
    {
        foreach ($this->rules as $field => $aturan) {
            $this->periksa($field, explode('|', $aturan));
        }
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules
     */
    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function gagal(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Data yang lolos validasi (hanya field yang punya aturan). String kosong menjadi null.
     *
     * @return array<string, mixed>
     * @throws ValidationException bila ada error
     */
    public function validasi(): array
    {
        if ($this->gagal()) {
            throw new ValidationException($this->errors);
        }

        return $this->bersih;
    }

    /** @param list<string> $aturan */
    private function periksa(string $field, array $aturan): void
    {
        $nilai = $this->data[$field] ?? null;
        $nilai = is_string($nilai) ? trim($nilai) : $nilai;
        $kosong = $nilai === null || $nilai === '' || $nilai === [];
        $label = ucfirst(str_replace(['_', 'id '], [' ', ''], $field));

        if ($kosong) {
            if (in_array('required', $aturan, true)) {
                $this->errors[$field] = "{$label} wajib diisi.";
            }
            $this->bersih[$field] = null;

            return;
        }
        if (!is_scalar($nilai)) {
            $this->errors[$field] = "{$label} tidak valid.";

            return;
        }

        $nilai = (string) $nilai;
        if (in_array('numeric', $aturan, true) || in_array('integer', $aturan, true)) {
            $nilai = $this->normalkanAngka($nilai);
        }

        foreach ($aturan as $satu) {
            [$nama, $arg] = array_pad(explode(':', $satu, 2), 2, null);
            $pesan = $this->cek($nama, $arg, $nilai, $label);
            if ($pesan !== null) {
                $this->errors[$field] = $pesan;

                return;
            }
        }
        $this->bersih[$field] = $nilai;
    }

    private function cek(string $aturan, ?string $arg, string $nilai, string $label): ?string
    {
        return match ($aturan) {
            'required', 'nullable' => null,
            'max' => mb_strlen($nilai) > (int) $arg ? "{$label} maksimal {$arg} karakter." : null,
            'min' => mb_strlen($nilai) < (int) $arg ? "{$label} minimal {$arg} karakter." : null,
            'numeric' => is_numeric($nilai) ? null : "{$label} harus berupa angka.",
            'integer' => ctype_digit($nilai) ? null : "{$label} harus berupa bilangan bulat.",
            'gt' => (float) $nilai > (float) $arg ? null : "{$label} harus lebih dari {$arg}.",
            'gte' => (float) $nilai >= (float) $arg ? null : "{$label} tidak boleh kurang dari {$arg}.",
            'in' => in_array($nilai, explode(',', (string) $arg), true) ? null : "{$label} tidak valid.",
            'date' => $this->formatWaktuCocok('Y-m-d', $nilai) ? null : "{$label} harus tanggal yang valid.",
            'datetime' => $this->formatWaktuCocok('Y-m-d\TH:i', $nilai) ? null : "{$label} harus tanggal dan jam yang valid.",
            'phone' => preg_match('/^\+?[0-9]{8,15}$/', str_replace([' ', '-'], '', $nilai)) === 1
                ? null : "{$label} harus 8-15 digit angka.",
            'username' => preg_match('/^[a-z0-9_.]{3,50}$/', $nilai) === 1
                ? null : "{$label} hanya huruf kecil, angka, titik, atau garis bawah (3-50 karakter).",
            default => "Aturan validasi '{$aturan}' tidak dikenal.",
        };
    }

    private function normalkanAngka(string $nilai): string
    {
        // "1.250,5" -> "1250.5"; "2,5" -> "2.5"
        if (str_contains($nilai, ',')) {
            $nilai = str_replace(['.', ','], ['', '.'], $nilai);
        }

        return $nilai;
    }

    private function formatWaktuCocok(string $format, string $nilai): bool
    {
        $waktu = DateTimeImmutable::createFromFormat('!' . $format, $nilai);

        return $waktu !== false && $waktu->format($format) === $nilai;
    }
}
