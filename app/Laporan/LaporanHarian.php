<?php

declare(strict_types=1);

namespace App\Laporan;

use App\Models\OrderCucian;
use App\Models\Pembayaran;
use DateTimeImmutable;

/**
 * Laporan satu hari: order masuk, uang diterima, dan transaksi bernilai besar
 * (Laporan Query 1, total_harga di atas ambang). Juga dipakai Dashboard.
 */
final class LaporanHarian implements Laporan
{
    /** @var list<OrderCucian> */
    private array $order;
    private float $uangDiterima;

    public function __construct(private readonly DateTimeImmutable $tanggal, private readonly float $ambangBesar)
    {
        $hari = $tanggal->setTime(0, 0);
        $this->order = OrderCucian::padaTanggal($hari);
        $this->uangDiterima = Pembayaran::totalAntara($hari, $hari->modify('+1 day'));
    }

    public function judul(): string
    {
        return 'Laporan Harian ' . tanggal($this->tanggal);
    }

    public function kolom(): array
    {
        return [
            'id_order'          => ['No. Order', 'teks'],
            'nama_pelanggan'    => ['Pelanggan', 'teks'],
            'total_harga'       => ['Total', 'uang'],
            'status_pembayaran' => ['Pembayaran', 'teks'],
            'status_cucian'     => ['Status', 'teks'],
            'transaksi_besar'   => ['Bernilai besar', 'teks'],
        ];
    }

    public function baris(): array
    {
        return array_map(fn (OrderCucian $o): array => [
            'id_order'          => $o->getId(),
            'nama_pelanggan'    => $o->getNamaPelanggan(),
            'total_harga'       => $o->getTotalHarga(),
            'status_pembayaran' => $o->getStatusPembayaran(),
            'status_cucian'     => $o->getStatusCucian(),
            'transaksi_besar'   => $o->getTotalHarga() > $this->ambangBesar ? 'Ya' : '',
        ], $this->order);
    }

    public function ringkasan(): array
    {
        return [
            'Jumlah order'                                  => (string) $this->jumlahOrder(),
            'Nilai order masuk'                             => rupiah($this->nilaiOrder()),
            'Uang diterima'                                 => rupiah($this->uangDiterima()),
            'Transaksi di atas ' . rupiah($this->ambangBesar) => (string) count($this->transaksiBesar()),
        ];
    }

    public function namaFile(): string
    {
        return 'laporan-harian-' . $this->tanggal->format('Y-m-d');
    }

    public function jumlahOrder(): int
    {
        return count($this->order);
    }

    public function nilaiOrder(): float
    {
        return array_sum(array_map(static fn (OrderCucian $o): float => $o->getTotalHarga(), $this->order));
    }

    public function uangDiterima(): float
    {
        return $this->uangDiterima;
    }

    /** @return list<OrderCucian> sudah terurut dari nilai terbesar */
    public function transaksiBesar(): array
    {
        return array_values(array_filter($this->order, fn (OrderCucian $o): bool => $o->getTotalHarga() > $this->ambangBesar));
    }
}
