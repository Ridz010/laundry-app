<?php

declare(strict_types=1);

namespace App\Laporan;

use App\Models\OrderCucian;

/** Total tagihan, sudah dibayar, dan sisa per order (Laporan JOIN 2, LEFT JOIN pembayaran). */
final class LaporanSisaTagihan implements Laporan
{
    /** @var list<OrderCucian> */
    private array $order;

    public function __construct(private readonly bool $hanyaBelumLunas)
    {
        $this->order = OrderCucian::daftarSisaTagihan($hanyaBelumLunas);
    }

    public function judul(): string
    {
        return $this->hanyaBelumLunas ? 'Sisa Tagihan (Belum Lunas)' : 'Sisa Tagihan Semua Order';
    }

    public function kolom(): array
    {
        return [
            'id_order'          => ['No. Order', 'teks'],
            'nama_pelanggan'    => ['Pelanggan', 'teks'],
            'tanggal_masuk'     => ['Tanggal masuk', 'tanggal'],
            'total_harga'       => ['Total', 'uang'],
            'total_dibayar'     => ['Dibayar', 'uang'],
            'sisa_tagihan'      => ['Sisa', 'uang'],
            'status_pembayaran' => ['Status', 'teks'],
        ];
    }

    public function baris(): array
    {
        return array_map(static fn (OrderCucian $o): array => [
            'id_order'          => $o->getId(),
            'nama_pelanggan'    => $o->getNamaPelanggan(),
            'tanggal_masuk'     => $o->getTanggalMasuk(),
            'total_harga'       => $o->getTotalHarga(),
            'total_dibayar'     => $o->getTotalDibayar(),
            'sisa_tagihan'      => $o->getSisaTagihan(),
            'status_pembayaran' => $o->getStatusPembayaran(),
        ], $this->order);
    }

    public function ringkasan(): array
    {
        $total = fn (callable $ambil): float => array_sum(array_map($ambil, $this->order));

        return [
            'Total tagihan' => rupiah($total(static fn (OrderCucian $o): float => $o->getTotalHarga())),
            'Sudah dibayar' => rupiah($total(static fn (OrderCucian $o): float => $o->getTotalDibayar())),
            'Sisa tagihan'  => rupiah($total(static fn (OrderCucian $o): float => $o->getSisaTagihan())),
        ];
    }

    public function namaFile(): string
    {
        return 'sisa-tagihan';
    }
}
