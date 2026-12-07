<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use DateTimeImmutable;

final class OrderCucian extends Model
{
    public const STATUS_DITERIMA = 'Diterima';
    public const STATUS_DIPROSES = 'Diproses';
    public const STATUS_SELESAI = 'Selesai';
    public const STATUS_DIAMBIL = 'Diambil';

    public const ALUR_STATUS = [self::STATUS_DITERIMA, self::STATUS_DIPROSES, self::STATUS_SELESAI, self::STATUS_DIAMBIL];

    public const BAYAR_BELUM = 'Belum Bayar';
    public const BAYAR_DP = 'DP';
    public const BAYAR_LUNAS = 'Lunas';

    public const KELIPATAN_PEMBULATAN = 1000;

    private ?int $id = null;
    private int $idPelanggan;
    private DateTimeImmutable $tanggalMasuk;
    private ?DateTimeImmutable $estimasiSelesai = null;
    private ?DateTimeImmutable $waktuAmbil = null;
    private string $statusCucian = self::STATUS_DITERIMA;
    private string $statusPembayaran = self::BAYAR_BELUM;
    private float $totalHarga = 0.0;
    private float $totalDibayar = 0.0;
    private string $namaPelanggan = '';

    private array $detail = [];

    public function __construct(int $idPelanggan, ?DateTimeImmutable $tanggalMasuk = null, ?DateTimeImmutable $estimasiSelesai = null)
    {
        $this->setIdPelanggan($idPelanggan);
        $this->tanggalMasuk = ($tanggalMasuk ?? new DateTimeImmutable('today'))->setTime(0, 0);
        $this->setEstimasiSelesai($estimasiSelesai);
    }

    public static function tableName(): string
    {
        return 'order_cucian';
    }

    public static function rules(): array
    {
        return [
            'id_pelanggan'     => 'nullable|integer',
            'estimasi_selesai' => 'nullable|datetime',
        ];
    }

    public static function bulatkan(float $nilai): float
    {
        return floor(round($nilai, 2) / self::KELIPATAN_PEMBULATAN) * self::KELIPATAN_PEMBULATAN;
    }

    public static function statusPembayaranDari(float $dibayar, float $total): string
    {
        return match (true) {
            $dibayar <= 0 => self::BAYAR_BELUM,
            $dibayar < $total => self::BAYAR_DP,
            default => self::BAYAR_LUNAS,
        };
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdPelanggan(): int
    {
        return $this->idPelanggan;
    }

    public function getNamaPelanggan(): string
    {
        return $this->namaPelanggan;
    }

    public function getTanggalMasuk(): DateTimeImmutable
    {
        return $this->tanggalMasuk;
    }

    public function getEstimasiSelesai(): ?DateTimeImmutable
    {
        return $this->estimasiSelesai;
    }

    public function getWaktuAmbil(): ?DateTimeImmutable
    {
        return $this->waktuAmbil;
    }

    public function getStatusCucian(): string
    {
        return $this->statusCucian;
    }

    public function getStatusPembayaran(): string
    {
        return $this->statusPembayaran;
    }

    public function getTotalHarga(): float
    {
        return $this->totalHarga;
    }

    public function getTotalDibayar(): float
    {
        return $this->totalDibayar;
    }

    public function getSisaTagihan(): float
    {
        return max(0.0, $this->totalHarga - $this->totalDibayar);
    }

    public function getDetail(): array
    {
        return $this->detail;
    }

    public function statusBerikutnya(): array
    {
        $posisi = array_search($this->statusCucian, self::ALUR_STATUS, true);

        return array_slice(self::ALUR_STATUS, $posisi + 1);
    }

    public function setIdPelanggan(int $idPelanggan): void
    {
        if ($idPelanggan < 1) {
            throw ValidationException::untuk('id_pelanggan', 'Pelanggan wajib dipilih.');
        }
        $this->idPelanggan = $idPelanggan;
    }

    public function setEstimasiSelesai(?DateTimeImmutable $waktu): void
    {
        if ($waktu !== null && $waktu < $this->tanggalMasuk) {
            throw ValidationException::untuk('estimasi_selesai', 'Estimasi selesai tidak boleh sebelum tanggal masuk.');
        }
        $this->estimasiSelesai = $waktu;
    }

    public function setWaktuAmbil(?DateTimeImmutable $waktu): void
    {
        if ($waktu !== null && $waktu < $this->tanggalMasuk) {
            throw ValidationException::untuk('waktu_ambil', 'Waktu ambil tidak boleh sebelum tanggal masuk.');
        }
        $this->waktuAmbil = $waktu;
    }

    public function tambahDetail(DetailOrder $detail): void
    {
        foreach ($this->detail as $ada) {
            if ($ada->getIdLayanan() === $detail->getIdLayanan()) {
                throw ValidationException::untuk('detail', 'Layanan yang sama tidak boleh dipilih dua kali dalam satu order.');
            }
        }
        $this->detail[] = $detail;
        $this->totalHarga = array_sum(array_map(static fn (DetailOrder $d): float => $d->getSubtotal(), $this->detail));
    }

    public function ubahStatusCucian(string $statusBaru, ?DateTimeImmutable $waktu = null): void
    {
        if (!in_array($statusBaru, $this->statusBerikutnya(), true)) {
            throw ValidationException::untuk(
                'status_cucian',
                "Status tidak bisa diubah dari {$this->statusCucian} ke {$statusBaru}.",
            );
        }
        if ($statusBaru === self::STATUS_DIAMBIL) {
            $this->setWaktuAmbil($waktu ?? new DateTimeImmutable());
        }
        $this->statusCucian = $statusBaru;
    }

    public function simpanBaru(): void
    {
        if ($this->id !== null) {
            throw ValidationException::untuk('order', 'Order ini sudah tersimpan.');
        }
        if ($this->detail === []) {
            throw ValidationException::untuk('detail', 'Pilih minimal satu layanan.');
        }

        self::transaksi(function (): void {
            $this->id = self::query()->insert([
                'id_pelanggan'      => $this->idPelanggan,
                'tanggal_masuk'     => $this->tanggalMasuk->format('Y-m-d'),
                'estimasi_selesai'  => $this->estimasiSelesai?->format('Y-m-d H:i:s'),
                'status_cucian'     => $this->statusCucian,
                'status_pembayaran' => $this->statusPembayaran,
                'total_harga'       => $this->totalHarga,
            ]);
            foreach ($this->detail as $detail) {
                $detail->simpanUntuk($this->id);
            }
        });
    }

    public function simpanStatusCucian(): void
    {
        self::query()->where('id_order', '=', (int) $this->id)->update([
            'status_cucian' => $this->statusCucian,
            'waktu_ambil'   => $this->waktuAmbil?->format('Y-m-d H:i:s'),
        ]);
    }

    public function terimaPembayaran(string $metode, float $jumlah, ?DateTimeImmutable $waktu = null): Pembayaran
    {
        $pembayaran = new Pembayaran((int) $this->id, $metode, $jumlah, $waktu);

        return self::transaksi(function () use ($pembayaran): Pembayaran {
            $baris = self::query()->select('total_harga')->where('id_order', '=', (int) $this->id)->lockForUpdate()->first();
            if ($baris === null) {
                throw new NotFoundException('Order');
            }
            $this->totalHarga = (float) $baris['total_harga'];
            $this->totalDibayar = Pembayaran::totalUntukOrder((int) $this->id);
            $sisa = $this->getSisaTagihan();

            if ($sisa <= 0) {
                throw ValidationException::untuk('jumlah_bayar', 'Order ini sudah lunas.');
            }
            if ($pembayaran->getJumlahBayar() > $sisa) {
                throw ValidationException::untuk('jumlah_bayar', 'Nominal melebihi sisa tagihan (Rp' . number_format($sisa, 0, ',', '.') . ').');
            }

            $pembayaran->simpan();
            $this->totalDibayar += $pembayaran->getJumlahBayar();
            $this->statusPembayaran = self::statusPembayaranDari($this->totalDibayar, $this->totalHarga);
            self::query()->where('id_order', '=', (int) $this->id)->update(['status_pembayaran' => $this->statusPembayaran]);

            return $pembayaran;
        });
    }

    public static function temukan(int $id): self
    {
        $baris = self::queryRingkas()->where('o.id_order', '=', $id)->first();
        if ($baris === null) {
            throw new NotFoundException('Order');
        }
        $order = self::dariBaris($baris);
        $order->detail = DetailOrder::untukOrder($id);

        return $order;
    }

    public static function daftar(?string $status = null, ?string $namaPelanggan = null): array
    {
        $q = self::queryRingkas()->orderBy('o.id_order', 'DESC');
        if ($status !== null && in_array($status, self::ALUR_STATUS, true)) {
            $q->where('o.status_cucian', '=', $status);
        }
        if ($namaPelanggan !== null && $namaPelanggan !== '') {
            $q->where('p.nama_pelanggan', 'LIKE', '%' . addcslashes($namaPelanggan, '%_\\') . '%');
        }

        return array_map(self::dariBaris(...), $q->get());
    }

    public static function milikPelanggan(int $idPelanggan): array
    {
        $baris = self::queryRingkas()->where('o.id_pelanggan', '=', $idPelanggan)->orderBy('o.id_order', 'DESC')->get();

        return array_map(self::dariBaris(...), $baris);
    }

    public static function padaTanggal(DateTimeImmutable $tanggal): array
    {
        $baris = self::queryRingkas()
            ->where('o.tanggal_masuk', '=', $tanggal->format('Y-m-d'))
            ->orderBy('o.total_harga', 'DESC')
            ->get();

        return array_map(self::dariBaris(...), $baris);
    }

    public static function jumlahBelumDiambil(): int
    {
        return self::query()->where('status_cucian', '!=', self::STATUS_DIAMBIL)->count();
    }

    public static function totalSisaTagihan(): float
    {
        return max(0.0, self::query()->sum('total_harga') - Pembayaran::totalSemua());
    }

    public static function rekapBulanan(int $tahun): array
    {
        $baris = self::query()
            ->selectRaw('MONTH(tanggal_masuk) AS bulan')
            ->selectRaw('COUNT(*) AS jumlah_order')
            ->selectRaw('SUM(total_harga) AS nilai_order')
            ->where('tanggal_masuk', '>=', "{$tahun}-01-01")
            ->where('tanggal_masuk', '<=', "{$tahun}-12-31")
            ->groupBy('bulan')
            ->get();

        $hasil = [];
        foreach ($baris as $b) {
            $hasil[(int) $b['bulan']] = ['jumlah_order' => (int) $b['jumlah_order'], 'nilai_order' => (float) $b['nilai_order']];
        }

        return $hasil;
    }

    public static function daftarSisaTagihan(bool $hanyaBelumLunas): array
    {
        $q = self::queryRingkas()->orderBy('o.id_order');
        if ($hanyaBelumLunas) {
            $q->where('o.status_pembayaran', '!=', self::BAYAR_LUNAS);
        }

        return array_map(self::dariBaris(...), $q->get());
    }

    public static function rincianNota(DateTimeImmutable $dari, DateTimeImmutable $sampai): array
    {
        return self::query('o')
            ->select('o.id_order', 'p.nama_pelanggan', 'o.tanggal_masuk', 'l.nama_layanan', 'l.varian', 'd.jumlah', 'l.satuan', 'd.harga_satuan', 'd.subtotal')
            ->join('pelanggan p', 'p.id_pelanggan', '=', 'o.id_pelanggan')
            ->join('detail_order d', 'd.id_order', '=', 'o.id_order')
            ->join('layanan l', 'l.id_layanan', '=', 'd.id_layanan')
            ->where('o.tanggal_masuk', '>=', $dari->format('Y-m-d'))
            ->where('o.tanggal_masuk', '<=', $sampai->format('Y-m-d'))
            ->orderBy('o.id_order')
            ->orderBy('l.nama_layanan')
            ->get();
    }

    private static function queryRingkas(): \App\Database\QueryBuilder
    {
        return self::query('o')
            ->select(
                'o.id_order',
                'o.id_pelanggan',
                'o.tanggal_masuk',
                'o.estimasi_selesai',
                'o.waktu_ambil',
                'o.status_cucian',
                'o.status_pembayaran',
                'o.total_harga',
                'p.nama_pelanggan',
            )
            ->selectRaw('COALESCE(SUM(b.jumlah_bayar), 0) AS total_dibayar')
            ->join('pelanggan p', 'p.id_pelanggan', '=', 'o.id_pelanggan')
            ->leftJoin('pembayaran b', 'b.id_order', '=', 'o.id_order')
            ->groupBy('o.id_order', 'p.nama_pelanggan');
    }

    private static function dariBaris(array $b): self
    {
        $order = new self((int) $b['id_pelanggan'], new DateTimeImmutable((string) $b['tanggal_masuk']));
        $order->id = (int) $b['id_order'];
        $order->estimasiSelesai = $b['estimasi_selesai'] !== null ? new DateTimeImmutable($b['estimasi_selesai']) : null;
        $order->waktuAmbil = $b['waktu_ambil'] !== null ? new DateTimeImmutable($b['waktu_ambil']) : null;
        $order->statusCucian = (string) $b['status_cucian'];
        $order->statusPembayaran = (string) $b['status_pembayaran'];
        $order->totalHarga = (float) $b['total_harga'];
        $order->totalDibayar = (float) ($b['total_dibayar'] ?? 0);
        $order->namaPelanggan = (string) ($b['nama_pelanggan'] ?? '');

        return $order;
    }
}
