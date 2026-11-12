<?php

declare(strict_types=1);

namespace App\Laporan;

use App\Models\OrderCucian;
use DateTimeImmutable;

/** Rincian nota per baris layanan dalam rentang tanggal (Laporan JOIN 1, 4 tabel). */
final class LaporanRincianNota implements Laporan
{
    /** @var list<array<string, mixed>> */
    private array $baris;

    public function __construct(private readonly DateTimeImmutable $dari, private readonly DateTimeImmutable $sampai)
    {
        $this->baris = array_map(static fn (array $b): array => [
            'id_order'       => (int) $b['id_order'],
            'nama_pelanggan' => $b['nama_pelanggan'],
            'tanggal_masuk'  => $b['tanggal_masuk'],
            'layanan'        => $b['varian'] === null ? $b['nama_layanan'] : "{$b['nama_layanan']} ({$b['varian']})",
            'jumlah'         => (float) $b['jumlah'],
            'satuan'         => $b['satuan'],
            'harga_satuan'   => (float) $b['harga_satuan'],
            'subtotal'       => (float) $b['subtotal'],
        ], OrderCucian::rincianNota($dari, $sampai));
    }

    public function judul(): string
    {
        return 'Rincian Nota ' . tanggal($this->dari) . ' s.d. ' . tanggal($this->sampai);
    }

    public function kolom(): array
    {
        return [
            'id_order'       => ['No. Order', 'teks'],
            'nama_pelanggan' => ['Pelanggan', 'teks'],
            'tanggal_masuk'  => ['Tanggal masuk', 'tanggal'],
            'layanan'        => ['Layanan', 'teks'],
            'jumlah'         => ['Jumlah', 'angka'],
            'satuan'         => ['Satuan', 'teks'],
            'harga_satuan'   => ['Harga satuan', 'uang'],
            'subtotal'       => ['Subtotal', 'uang'],
        ];
    }

    public function baris(): array
    {
        return $this->baris;
    }

    public function ringkasan(): array
    {
        return [
            'Jumlah order'   => (string) count(array_unique(array_column($this->baris, 'id_order'))),
            'Total subtotal' => rupiah(array_sum(array_column($this->baris, 'subtotal'))),
        ];
    }

    public function namaFile(): string
    {
        return 'rincian-nota-' . $this->dari->format('Y-m-d') . '-sd-' . $this->sampai->format('Y-m-d');
    }
}
