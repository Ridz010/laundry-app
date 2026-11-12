<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Exceptions\ValidationException;

/**
 * Satu baris layanan di dalam order (tabel penghubung order_cucian - layanan).
 * Invariant (dijaga constructor/setter): jumlah > 0, harga_satuan >= 0,
 * subtotal selalu = OrderCucian::bulatkan(jumlah x harga_satuan).
 * Subtotal tidak punya setter publik sehingga tidak bisa diisi sembarangan.
 */
final class DetailOrder extends Model
{
    private ?int $idOrder;
    private int $idLayanan;
    private float $jumlah;
    private float $hargaSatuan;
    private float $subtotal;
    private string $labelLayanan;
    private string $satuan;

    public function __construct(
        int $idLayanan,
        float $jumlah,
        float $hargaSatuan,
        ?int $idOrder = null,
        string $labelLayanan = '',
        string $satuan = '',
    ) {
        $this->idLayanan = $idLayanan;
        $this->idOrder = $idOrder;
        $this->labelLayanan = $labelLayanan;
        $this->satuan = $satuan;
        $this->setHargaSatuan($hargaSatuan);
        $this->setJumlah($jumlah);
    }

    /** Membuat detail dengan menyalin tarif layanan saat ini (harga terkunci untuk order ini). */
    public static function dariLayanan(Layanan $layanan, float $jumlah): self
    {
        return new self((int) $layanan->getId(), $jumlah, $layanan->getTarif(), null, $layanan->getLabel(), $layanan->getSatuan());
    }

    public static function tableName(): string
    {
        return 'detail_order';
    }

    public static function rules(): array
    {
        return [
            'id_layanan' => 'required|integer',
            'jumlah'     => 'required|numeric|gt:0',
        ];
    }

    public function getIdOrder(): ?int
    {
        return $this->idOrder;
    }

    public function getIdLayanan(): int
    {
        return $this->idLayanan;
    }

    public function getJumlah(): float
    {
        return $this->jumlah;
    }

    public function getHargaSatuan(): float
    {
        return $this->hargaSatuan;
    }

    public function getSubtotal(): float
    {
        return $this->subtotal;
    }

    public function getLabelLayanan(): string
    {
        return $this->labelLayanan;
    }

    public function getSatuan(): string
    {
        return $this->satuan;
    }

    public function setJumlah(float $jumlah): void
    {
        $jumlah = round($jumlah, 2);
        if ($jumlah <= 0) {
            throw ValidationException::untuk('jumlah', 'Berat/jumlah harus lebih dari 0.');
        }
        $this->jumlah = $jumlah;
        $this->hitungSubtotal();
    }

    public function setHargaSatuan(float $harga): void
    {
        if ($harga < 0) {
            throw ValidationException::untuk('harga_satuan', 'Harga satuan tidak boleh negatif.');
        }
        $this->hargaSatuan = round($harga, 2);
        if (isset($this->jumlah)) {
            $this->hitungSubtotal();
        }
    }

    private function hitungSubtotal(): void
    {
        $this->subtotal = OrderCucian::bulatkan($this->jumlah * $this->hargaSatuan);
    }

    // ------------------------------------------------------------------
    // Akses data
    // ------------------------------------------------------------------

    /** Dipanggil OrderCucian::simpanBaru() di dalam transaksi. */
    public function simpanUntuk(int $idOrder): void
    {
        $this->idOrder = $idOrder;
        self::query()->insert([
            'id_order'     => $idOrder,
            'id_layanan'   => $this->idLayanan,
            'jumlah'       => $this->jumlah,
            'harga_satuan' => $this->hargaSatuan,
            'subtotal'     => $this->subtotal,
        ]);
    }

    /** @return list<self> */
    public static function untukOrder(int $idOrder): array
    {
        $baris = self::query('d')
            ->select('d.id_order', 'd.id_layanan', 'd.jumlah', 'd.harga_satuan', 'd.subtotal', 'l.nama_layanan', 'l.varian', 'l.satuan')
            ->join('layanan l', 'l.id_layanan', '=', 'd.id_layanan')
            ->where('d.id_order', '=', $idOrder)
            ->orderBy('l.nama_layanan')
            ->get();

        return array_map(self::dariBaris(...), $baris);
    }

    /**
     * Subtotal diambil dari basis data apa adanya: riwayat order tidak boleh
     * berubah walaupun aturan pembulatan diubah di kemudian hari.
     *
     * @param array<string, mixed> $b
     */
    private static function dariBaris(array $b): self
    {
        $detail = new self(
            (int) $b['id_layanan'],
            (float) $b['jumlah'],
            (float) $b['harga_satuan'],
            (int) $b['id_order'],
            $b['varian'] === null ? $b['nama_layanan'] : "{$b['nama_layanan']} ({$b['varian']})",
            (string) $b['satuan'],
        );
        $detail->subtotal = (float) $b['subtotal'];

        return $detail;
    }
}
