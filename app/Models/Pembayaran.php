<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Exceptions\ValidationException;
use DateTimeImmutable;

/**
 * Satu kali pembayaran untuk sebuah order (mendukung DP dan pelunasan).
 * Encapsulation: jumlah_bayar wajib > 0 dan metode harus salah satu konstanta METODE_*.
 * Pencatatan resmi dilakukan lewat OrderCucian::terimaPembayaran() agar
 * pengecekan sisa tagihan dan status pembayaran berjalan dalam satu transaksi.
 */
final class Pembayaran extends Model
{
    public const METODE_TUNAI = 'Tunai';
    public const METODE_QRIS = 'QRIS';
    public const METODE_TRANSFER = 'Transfer';
    public const METODE_EWALLET = 'E-Wallet';
    /** Tunai dan QRIS adalah metode utama toko, sehingga ditampilkan lebih dulu. */
    public const DAFTAR_METODE = [self::METODE_TUNAI, self::METODE_QRIS, self::METODE_TRANSFER, self::METODE_EWALLET];

    private ?int $id;
    private int $idOrder;
    private string $metode;
    private float $jumlahBayar;
    private DateTimeImmutable $waktu;

    public function __construct(int $idOrder, string $metode, float $jumlahBayar, ?DateTimeImmutable $waktu = null, ?int $id = null)
    {
        $this->idOrder = $idOrder;
        $this->setMetode($metode);
        $this->setJumlahBayar($jumlahBayar);
        $this->waktu = $waktu ?? new DateTimeImmutable();
        $this->id = $id;
    }

    public static function tableName(): string
    {
        return 'pembayaran';
    }

    public static function rules(): array
    {
        return [
            'metode_pembayaran' => 'required|in:' . implode(',', self::DAFTAR_METODE),
            'jumlah_bayar'      => 'required|numeric|gt:0',
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdOrder(): int
    {
        return $this->idOrder;
    }

    public function getMetode(): string
    {
        return $this->metode;
    }

    public function getJumlahBayar(): float
    {
        return $this->jumlahBayar;
    }

    public function getWaktu(): DateTimeImmutable
    {
        return $this->waktu;
    }

    public function setMetode(string $metode): void
    {
        if (!in_array($metode, self::DAFTAR_METODE, true)) {
            throw ValidationException::untuk('metode_pembayaran', 'Metode pembayaran tidak dikenal.');
        }
        $this->metode = $metode;
    }

    public function setJumlahBayar(float $jumlah): void
    {
        $jumlah = round($jumlah, 2);
        if ($jumlah <= 0) {
            throw ValidationException::untuk('jumlah_bayar', 'Jumlah bayar harus lebih dari 0.');
        }
        $this->jumlahBayar = $jumlah;
    }

    // ------------------------------------------------------------------
    // Akses data
    // ------------------------------------------------------------------

    public function simpan(): void
    {
        $this->id = self::query()->insert([
            'id_order'          => $this->idOrder,
            'metode_pembayaran' => $this->metode,
            'jumlah_bayar'      => $this->jumlahBayar,
            'waktu_pembayaran'  => $this->waktu->format('Y-m-d H:i:s'),
        ]);
    }

    /** @return list<self> */
    public static function untukOrder(int $idOrder): array
    {
        $baris = self::query()->where('id_order', '=', $idOrder)->orderBy('waktu_pembayaran')->get();

        return array_map(static fn (array $b): self => new self(
            (int) $b['id_order'],
            (string) $b['metode_pembayaran'],
            (float) $b['jumlah_bayar'],
            new DateTimeImmutable((string) $b['waktu_pembayaran']),
            (int) $b['id_pembayaran'],
        ), $baris);
    }

    public static function totalUntukOrder(int $idOrder): float
    {
        return self::query()->where('id_order', '=', $idOrder)->sum('jumlah_bayar');
    }

    /** Uang diterima pada rentang [dari, sampai). */
    public static function totalAntara(DateTimeImmutable $dari, DateTimeImmutable $sampai): float
    {
        return self::query()
            ->where('waktu_pembayaran', '>=', $dari->format('Y-m-d H:i:s'))
            ->where('waktu_pembayaran', '<', $sampai->format('Y-m-d H:i:s'))
            ->sum('jumlah_bayar');
    }

    public static function totalSemua(): float
    {
        return self::query()->sum('jumlah_bayar');
    }

    /**
     * Rekap uang diterima per bulan berdasarkan waktu_pembayaran.
     *
     * @return array<int, array{jumlah_transaksi: int, uang_diterima: float}> kunci = bulan 1..12
     */
    public static function rekapBulanan(int $tahun): array
    {
        $baris = self::query()
            ->selectRaw('MONTH(waktu_pembayaran) AS bulan')
            ->selectRaw('COUNT(*) AS jumlah_transaksi')
            ->selectRaw('SUM(jumlah_bayar) AS uang_diterima')
            ->where('waktu_pembayaran', '>=', "{$tahun}-01-01 00:00:00")
            ->where('waktu_pembayaran', '<', ($tahun + 1) . '-01-01 00:00:00')
            ->groupBy('bulan')
            ->get();

        $hasil = [];
        foreach ($baris as $b) {
            $hasil[(int) $b['bulan']] = [
                'jumlah_transaksi' => (int) $b['jumlah_transaksi'],
                'uang_diterima'    => (float) $b['uang_diterima'],
            ];
        }

        return $hasil;
    }
}
