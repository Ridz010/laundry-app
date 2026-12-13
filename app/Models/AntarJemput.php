<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Database\QueryBuilder;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use DateTimeImmutable;

final class AntarJemput extends Model
{
    public const JENIS_JEMPUT = 'Jemput';
    public const JENIS_ANTAR = 'Antar';

    public const DAFTAR_JENIS = [self::JENIS_JEMPUT, self::JENIS_ANTAR];

    public const SUMBER_PELANGGAN = 'Pelanggan';
    public const SUMBER_PETUGAS = 'Petugas';

    public const STATUS_MENUNGGU = 'Menunggu';
    public const STATUS_DIJADWALKAN = 'Dijadwalkan';
    public const STATUS_JALAN = 'Dalam Perjalanan';
    public const STATUS_SELESAI = 'Selesai';
    public const STATUS_BATAL = 'Batal';

    public const STATUS_AKTIF = [self::STATUS_MENUNGGU, self::STATUS_DIJADWALKAN, self::STATUS_JALAN];

    public const PANJANG_ALAMAT_MAKS = 255;
    public const PANJANG_CATATAN_MAKS = 255;
    public const PANJANG_KURIR_MAKS = 100;

    private ?int $id = null;
    private int $idPelanggan;
    private ?int $idOrder;
    private string $jenis;
    private string $sumber = self::SUMBER_PETUGAS;
    private string $alamat;
    private DateTimeImmutable $jadwal;
    private string $status = self::STATUS_DIJADWALKAN;
    private ?string $kurir = null;
    private ?string $catatan = null;
    private ?string $alasanBatal = null;
    private ?DateTimeImmutable $dibuatPada = null;
    private ?DateTimeImmutable $waktuSelesai = null;
    private string $namaPelanggan = '';
    private ?string $noHp = null;

    private function __construct(int $idPelanggan, string $jenis, string $alamat, DateTimeImmutable $jadwal, ?int $idOrder)
    {
        if ($idPelanggan < 1) {
            throw ValidationException::untuk('id_pelanggan', 'Pelanggan wajib dipilih.');
        }
        if (!in_array($jenis, self::DAFTAR_JENIS, true)) {
            throw ValidationException::untuk('jenis', 'Jenis harus Jemput atau Antar.');
        }
        if ($jenis === self::JENIS_ANTAR && $idOrder === null) {
            throw ValidationException::untuk('id_order', 'Pengantaran harus terhubung ke sebuah order.');
        }
        $this->idPelanggan = $idPelanggan;
        $this->jenis = $jenis;
        $this->idOrder = $idOrder;
        $this->jadwal = $jadwal;
        $this->setAlamat($alamat);
    }

    public static function permintaanPelanggan(int $idPelanggan, string $alamat, DateTimeImmutable $jadwal, ?string $catatan = null): self
    {
        $data = new self($idPelanggan, self::JENIS_JEMPUT, $alamat, $jadwal, null);
        $data->sumber = self::SUMBER_PELANGGAN;
        $data->status = self::STATUS_MENUNGGU;
        $data->setCatatan($catatan);
        $data->pastikanJadwalBelumLewat($jadwal);

        return $data;
    }

    public static function jemput(int $idPelanggan, string $alamat, DateTimeImmutable $jadwal, ?string $kurir = null, ?string $catatan = null): self
    {
        $data = new self($idPelanggan, self::JENIS_JEMPUT, $alamat, $jadwal, null);
        $data->setKurir($kurir);
        $data->setCatatan($catatan);
        $data->pastikanJadwalBelumLewat($jadwal);

        return $data;
    }

    public static function antar(OrderCucian $order, string $alamat, DateTimeImmutable $jadwal, ?string $kurir = null, ?string $catatan = null): self
    {
        if ($order->getStatusCucian() === OrderCucian::STATUS_DIAMBIL) {
            throw ValidationException::untuk('id_order', 'Order ini sudah diambil, tidak perlu diantar.');
        }
        $data = new self($order->getIdPelanggan(), self::JENIS_ANTAR, $alamat, $jadwal, $order->getId());
        $data->setKurir($kurir);
        $data->setCatatan($catatan);
        $data->pastikanJadwalBelumLewat($jadwal);

        return $data;
    }

    public static function tableName(): string
    {
        return 'antar_jemput';
    }

    public static function rules(): array
    {
        return [
            'alamat'  => 'nullable|max:' . self::PANJANG_ALAMAT_MAKS,
            'jadwal'  => 'required|datetime',
            'kurir'   => 'nullable|max:' . self::PANJANG_KURIR_MAKS,
            'catatan' => 'nullable|max:' . self::PANJANG_CATATAN_MAKS,
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdPelanggan(): int
    {
        return $this->idPelanggan;
    }

    public function getIdOrder(): ?int
    {
        return $this->idOrder;
    }

    public function getJenis(): string
    {
        return $this->jenis;
    }

    public function getSumber(): string
    {
        return $this->sumber;
    }

    public function getAlamat(): string
    {
        return $this->alamat;
    }

    public function getJadwal(): DateTimeImmutable
    {
        return $this->jadwal;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getKurir(): ?string
    {
        return $this->kurir;
    }

    public function getCatatan(): ?string
    {
        return $this->catatan;
    }

    public function getAlasanBatal(): ?string
    {
        return $this->alasanBatal;
    }

    public function getDibuatPada(): ?DateTimeImmutable
    {
        return $this->dibuatPada;
    }

    public function getWaktuSelesai(): ?DateTimeImmutable
    {
        return $this->waktuSelesai;
    }

    public function getNamaPelanggan(): string
    {
        return $this->namaPelanggan;
    }

    public function getNoHp(): ?string
    {
        return $this->noHp;
    }

    public function isJemput(): bool
    {
        return $this->jenis === self::JENIS_JEMPUT;
    }

    public function isAktif(): bool
    {
        return in_array($this->status, self::STATUS_AKTIF, true);
    }

    public function bisaDijadikanOrder(): bool
    {
        return $this->isJemput() && $this->idOrder === null && $this->status === self::STATUS_JALAN;
    }

    public function setAlamat(string $alamat): void
    {
        $alamat = trim($alamat);
        if ($alamat === '') {
            throw ValidationException::untuk('alamat', 'Alamat wajib diisi.');
        }
        if (mb_strlen($alamat) > self::PANJANG_ALAMAT_MAKS) {
            throw ValidationException::untuk('alamat', 'Alamat maksimal 255 karakter.');
        }
        $this->alamat = $alamat;
    }

    public function setKurir(?string $kurir): void
    {
        $kurir = trim($kurir ?? '');
        if (mb_strlen($kurir) > self::PANJANG_KURIR_MAKS) {
            throw ValidationException::untuk('kurir', 'Nama kurir maksimal 100 karakter.');
        }
        $this->kurir = $kurir === '' ? null : $kurir;
    }

    public function setCatatan(?string $catatan): void
    {
        $catatan = trim($catatan ?? '');
        if (mb_strlen($catatan) > self::PANJANG_CATATAN_MAKS) {
            throw ValidationException::untuk('catatan', 'Catatan maksimal 255 karakter.');
        }
        $this->catatan = $catatan === '' ? null : $catatan;
    }

    public function jadwalkan(DateTimeImmutable $jadwal, ?string $kurir): void
    {
        $this->pastikanStatus(self::STATUS_AKTIF, 'dijadwalkan');
        $this->pastikanJadwalBelumLewat($jadwal);
        $this->setKurir($kurir);
        $this->jadwal = $jadwal;
        $this->status = self::STATUS_DIJADWALKAN;
    }

    public function berangkat(?string $kurir = null, ?OrderCucian $order = null): void
    {
        $this->pastikanStatus([self::STATUS_DIJADWALKAN], 'diberangkatkan');
        if ($kurir !== null) {
            $this->setKurir($kurir);
        }
        if ($this->kurir === null) {
            throw ValidationException::untuk('kurir', 'Isi nama kurir sebelum berangkat.');
        }
        if (!$this->isJemput() && $order?->getStatusCucian() !== OrderCucian::STATUS_SELESAI) {
            throw ValidationException::untuk('status', 'Cucian belum berstatus Selesai, belum bisa diantar.');
        }
        $this->status = self::STATUS_JALAN;
    }

    public function selesaikanAntar(?DateTimeImmutable $waktu = null): void
    {
        if ($this->isJemput()) {
            throw ValidationException::untuk('status', 'Jemputan selesai otomatis saat order dari jemputan ini dibuat.');
        }
        $this->pastikanStatus([self::STATUS_JALAN], 'diselesaikan');
        $this->status = self::STATUS_SELESAI;
        $this->waktuSelesai = $waktu ?? new DateTimeImmutable();
    }

    public function hubungkanOrder(OrderCucian $order, ?DateTimeImmutable $waktu = null): void
    {
        if (!$this->bisaDijadikanOrder()) {
            throw ValidationException::untuk('id_antar_jemput', 'Order hanya bisa dibuat dari jemputan yang sedang dalam perjalanan.');
        }
        if ($order->getIdPelanggan() !== $this->idPelanggan) {
            throw ValidationException::untuk('id_pelanggan', 'Order harus untuk pelanggan yang meminta jemput.');
        }
        $this->idOrder = $order->getId();
        $this->status = self::STATUS_SELESAI;
        $this->waktuSelesai = $waktu ?? new DateTimeImmutable();
    }

    public function batalkan(string $alasan): void
    {
        $this->pastikanStatus(self::STATUS_AKTIF, 'dibatalkan');
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::untuk('alasan_batal', 'Tulis alasan pembatalan.');
        }
        if (mb_strlen($alasan) > self::PANJANG_CATATAN_MAKS) {
            throw ValidationException::untuk('alasan_batal', 'Alasan maksimal 255 karakter.');
        }
        $this->alasanBatal = $alasan;
        $this->status = self::STATUS_BATAL;
    }

    public function simpanBaru(): void
    {
        if ($this->id !== null) {
            throw ValidationException::untuk('antar_jemput', 'Jadwal ini sudah tersimpan.');
        }
        if ($this->jenis === self::JENIS_ANTAR && self::adaAntarAktif((int) $this->idOrder)) {
            throw ValidationException::untuk('id_order', 'Order ini sudah punya jadwal antar yang belum selesai.');
        }
        $this->id = self::query()->insert([
            'id_pelanggan' => $this->idPelanggan,
            'id_order'     => $this->idOrder,
            'jenis'        => $this->jenis,
            'sumber'       => $this->sumber,
            'alamat'       => $this->alamat,
            'jadwal'       => $this->jadwal->format('Y-m-d H:i:s'),
            'status'       => $this->status,
            'kurir'        => $this->kurir,
            'catatan'      => $this->catatan,
        ]);
    }

    public function simpanPerubahan(): void
    {
        self::query()->where('id_antar_jemput', '=', (int) $this->id)->update([
            'id_order'      => $this->idOrder,
            'jadwal'        => $this->jadwal->format('Y-m-d H:i:s'),
            'status'        => $this->status,
            'kurir'         => $this->kurir,
            'alasan_batal'  => $this->alasanBatal,
            'waktu_selesai' => $this->waktuSelesai?->format('Y-m-d H:i:s'),
        ]);
    }

    public static function temukan(int $id): self
    {
        $baris = self::queryLengkap()->where('a.id_antar_jemput', '=', $id)->first();
        if ($baris === null) {
            throw new NotFoundException('Jadwal antar jemput');
        }

        return self::dariBaris($baris);
    }

    public static function daftar(string $saring = 'aktif'): array
    {
        $q = self::queryLengkap();
        match ($saring) {
            'aktif' => $q->where('a.status', 'IN', self::STATUS_AKTIF)->orderBy('a.jadwal'),
            'menunggu' => $q->where('a.status', '=', self::STATUS_MENUNGGU)->orderBy('a.jadwal'),
            'selesai' => $q->where('a.status', '=', self::STATUS_SELESAI)->orderBy('a.jadwal', 'DESC'),
            'batal' => $q->where('a.status', '=', self::STATUS_BATAL)->orderBy('a.jadwal', 'DESC'),
            default => $q->orderBy('a.jadwal', 'DESC'),
        };

        return array_map(self::dariBaris(...), $q->get());
    }

    public static function untukOrder(int $idOrder): array
    {
        $baris = self::queryLengkap()->where('a.id_order', '=', $idOrder)->orderBy('a.jadwal')->get();

        return array_map(self::dariBaris(...), $baris);
    }

    public static function jumlahMenunggu(): int
    {
        return self::query()->where('status', '=', self::STATUS_MENUNGGU)->count();
    }

    public static function jumlahTerjadwalSebelum(DateTimeImmutable $batas): int
    {
        return self::query()
            ->where('status', 'IN', [self::STATUS_DIJADWALKAN, self::STATUS_JALAN])
            ->where('jadwal', '<', $batas->format('Y-m-d H:i:s'))
            ->count();
    }

    private static function adaAntarAktif(int $idOrder): bool
    {
        return self::query()
            ->where('id_order', '=', $idOrder)
            ->where('jenis', '=', self::JENIS_ANTAR)
            ->where('status', 'IN', self::STATUS_AKTIF)
            ->count() > 0;
    }

    private function pastikanStatus(array $boleh, string $tindakan): void
    {
        if (!in_array($this->status, $boleh, true)) {
            throw ValidationException::untuk('status', "Jadwal berstatus {$this->status} tidak bisa {$tindakan}.");
        }
    }

    private function pastikanJadwalBelumLewat(DateTimeImmutable $jadwal): void
    {
        if ($jadwal < new DateTimeImmutable('today')) {
            throw ValidationException::untuk('jadwal', 'Jadwal tidak boleh sebelum hari ini.');
        }
    }

    private static function queryLengkap(): QueryBuilder
    {
        return self::query('a')
            ->select('a.*', 'p.nama_pelanggan', 'p.no_hp')
            ->join('pelanggan p', 'p.id_pelanggan', '=', 'a.id_pelanggan');
    }

    private static function dariBaris(array $b): self
    {
        $data = new self(
            (int) $b['id_pelanggan'],
            (string) $b['jenis'],
            (string) $b['alamat'],
            new DateTimeImmutable((string) $b['jadwal']),
            $b['id_order'] !== null ? (int) $b['id_order'] : null,
        );
        $data->id = (int) $b['id_antar_jemput'];
        $data->sumber = (string) $b['sumber'];
        $data->status = (string) $b['status'];
        $data->kurir = $b['kurir'];
        $data->catatan = $b['catatan'];
        $data->alasanBatal = $b['alasan_batal'];
        $data->dibuatPada = $b['dibuat_pada'] !== null ? new DateTimeImmutable((string) $b['dibuat_pada']) : null;
        $data->waktuSelesai = $b['waktu_selesai'] !== null ? new DateTimeImmutable((string) $b['waktu_selesai']) : null;
        $data->namaPelanggan = (string) ($b['nama_pelanggan'] ?? '');
        $data->noHp = $b['no_hp'] ?? null;

        return $data;
    }
}
