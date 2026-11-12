<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Exceptions\NotFoundException;
use App\Laporan\Laporan;
use App\Laporan\LaporanBulanan;
use App\Laporan\LaporanHarian;
use App\Laporan\LaporanRincianNota;
use App\Laporan\LaporanSisaTagihan;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Menampilkan dan mengekspor laporan.
 * Polymorphism: lihat() dan csv() bekerja dengan tipe interface Laporan,
 * tidak peduli objek sebenarnya LaporanBulanan, LaporanHarian, dst.
 */
final class LaporanController extends Controller
{
    private const JENIS = [
        'bulanan'      => 'Rekap Bulanan',
        'harian'       => 'Harian',
        'sisa-tagihan' => 'Sisa Tagihan',
        'rincian'      => 'Rincian Nota',
    ];

    public function index(): void
    {
        $this->redirect('/laporan/lihat/bulanan');
    }

    public function lihat(string $jenis): void
    {
        $laporan = $this->buatLaporan($jenis);
        $this->render('laporan/tampil', [
            'judul'     => $laporan->judul(),
            'jenis'     => $jenis,
            'daftarJenis' => self::JENIS,
            'filter'    => $this->filter(),
            'kolom'     => $laporan->kolom(),
            'baris'     => $laporan->baris(),
            'ringkasan' => $laporan->ringkasan(),
            'urlCsv'    => '/laporan/csv/' . $jenis . '?' . http_build_query($this->filter()),
        ]);
    }

    public function csv(string $jenis): void
    {
        $laporan = $this->buatLaporan($jenis);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $laporan->namaFile() . '.csv"');

        $keluaran = fopen('php://output', 'w');
        fwrite($keluaran, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
        fputcsv($keluaran, [$laporan->judul()], ';');
        fputcsv($keluaran, array_map(static fn (array $k): string => $k[0], $laporan->kolom()), ';');
        foreach ($laporan->baris() as $baris) {
            $sel = [];
            foreach ($laporan->kolom() as $kunci => [, $format]) {
                $sel[] = $this->selCsv($baris[$kunci] ?? null, $format);
            }
            fputcsv($keluaran, $sel, ';');
        }
        fputcsv($keluaran, [], ';');
        foreach ($laporan->ringkasan() as $label => $nilai) {
            fputcsv($keluaran, [$label, $nilai], ';');
        }
        fclose($keluaran);
    }

    private function buatLaporan(string $jenis): Laporan
    {
        $f = $this->filter();

        return match ($jenis) {
            'bulanan' => new LaporanBulanan((int) $f['tahun']),
            'harian' => new LaporanHarian(new DateTimeImmutable($f['tanggal']), (float) $this->config['bisnis']['ambang_transaksi_besar']),
            'sisa-tagihan' => new LaporanSisaTagihan($f['semua'] !== '1'),
            'rincian' => new LaporanRincianNota(new DateTimeImmutable($f['dari']), new DateTimeImmutable($f['sampai'])),
            default => throw new NotFoundException('Laporan'),
        };
    }

    /** @return array{tahun: string, tanggal: string, dari: string, sampai: string, semua: string} */
    private function filter(): array
    {
        $hariIni = new DateTimeImmutable('today');
        $tahun = (int) $this->request->query('tahun', $hariIni->format('Y'));

        return [
            'tahun'   => (string) ($tahun >= 2000 && $tahun <= 2100 ? $tahun : (int) $hariIni->format('Y')),
            'tanggal' => $this->tanggalDariQuery('tanggal', $hariIni)->format('Y-m-d'),
            'dari'    => $this->tanggalDariQuery('dari', $hariIni->modify('first day of this month'))->format('Y-m-d'),
            'sampai'  => $this->tanggalDariQuery('sampai', $hariIni)->format('Y-m-d'),
            'semua'   => $this->request->query('semua', '0') === '1' ? '1' : '0',
        ];
    }

    /** Angka memakai koma desimal (Excel Indonesia); teks yang diawali = + - @ diberi ' (cegah CSV injection). */
    private function selCsv(mixed $nilai, string $format): string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }
        if ($format === 'uang' || $format === 'angka') {
            return str_replace('.', ',', (string) round((float) $nilai, 2));
        }
        $teks = (string) ($nilai ?? '');

        return preg_match('/^[=+\-@]/', $teks) ? "'" . $teks : $teks;
    }
}
