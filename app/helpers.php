<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Url;

function e(mixed $nilai): string
{
    return htmlspecialchars((string) ($nilai ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return Url::ke($path);
}

function rupiah(float|int|string|null $nilai): string
{
    return 'Rp' . number_format((float) $nilai, 0, ',', '.');
}

function angka(float|int|string|null $nilai): string
{
    $teks = number_format((float) $nilai, 2, ',', '.');

    return rtrim(rtrim($teks, '0'), ',');
}

function tanggal(DateTimeInterface|string|null $waktu, bool $denganJam = false): string
{
    if ($waktu === null || $waktu === '') {
        return '-';
    }
    if (is_string($waktu)) {
        $waktu = new DateTimeImmutable($waktu);
    }
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $teks = $waktu->format('j') . ' ' . $bulan[(int) $waktu->format('n') - 1] . ' ' . $waktu->format('Y');

    return $denganJam ? $teks . ' ' . $waktu->format('H:i') : $teks;
}

function nama_bulan(int $bulan): string
{
    return ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'][$bulan - 1];
}

function format_sel(mixed $nilai, string $format): string
{
    return match ($format) {
        'uang' => rupiah($nilai),
        'angka' => angka($nilai),
        'tanggal' => tanggal($nilai),
        default => (string) ($nilai ?? ''),
    };
}

function csrf_field(string $token): string
{
    return '<input type="hidden" name="' . Csrf::FIELD . '" value="' . e($token) . '">';
}

function badge(string $status): string
{
    return 'badge badge-' . strtolower(str_replace(' ', '-', $status));
}
