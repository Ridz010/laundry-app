<?php

declare(strict_types=1);

namespace App\Laporan;

use App\Models\OrderCucian;
use App\Models\Pembayaran;

/**
 * Rekap pendapatan per bulan dalam satu tahun dengan dua basis:
 *  - nilai order  : SUM(total_harga) berdasarkan tanggal_masuk (Laporan Query 2),
 *  - uang diterima: SUM(jumlah_bayar) berdasarkan waktu_pembayaran.
 */
final class LaporanBulanan implements Laporan
{
    /** @var list<array<string, mixed>> */
    private array $baris = [];

    public function __construct(private readonly int $tahun)
    {
        $order = OrderCucian::rekapBulanan($tahun);
        $bayar = Pembayaran::rekapBulanan($tahun);

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $this->baris[] = [
                'bulan'            => nama_bulan($bulan),
                'jumlah_order'     => $order[$bulan]['jumlah_order'] ?? 0,
                'nilai_order'      => $order[$bulan]['nilai_order'] ?? 0.0,
                'jumlah_transaksi' => $bayar[$bulan]['jumlah_transaksi'] ?? 0,
                'uang_diterima'    => $bayar[$bulan]['uang_diterima'] ?? 0.0,
            ];
        }
    }

    public function judul(): string
    {
        return 'Rekap Pendapatan Bulanan ' . $this->tahun;
    }

    public function kolom(): array
    {
        return [
            'bulan'            => ['Bulan', 'teks'],
            'jumlah_order'     => ['Jumlah order', 'angka'],
            'nilai_order'      => ['Nilai order (tgl masuk)', 'uang'],
            'jumlah_transaksi' => ['Jumlah pembayaran', 'angka'],
            'uang_diterima'    => ['Uang diterima (tgl bayar)', 'uang'],
        ];
    }

    public function baris(): array
    {
        return $this->baris;
    }

    public function ringkasan(): array
    {
        $jumlah = static fn (array $baris, string $kunci): float => array_sum(array_column($baris, $kunci));

        return [
            'Total order'         => (string) (int) $jumlah($this->baris, 'jumlah_order'),
            'Total nilai order'   => rupiah($jumlah($this->baris, 'nilai_order')),
            'Total uang diterima' => rupiah($jumlah($this->baris, 'uang_diterima')),
        ];
    }

    public function namaFile(): string
    {
        return 'rekap-bulanan-' . $this->tahun;
    }
}
