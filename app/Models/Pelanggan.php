<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;

final class Pelanggan extends Model
{
    public const PANJANG_NAMA_MAKS = 100;
    public const PANJANG_LOKASI_MAKS = 255;

    private ?int $id;
    private string $nama;
    private ?string $noHp;
    private ?string $lokasi;

    public function __construct(string $nama, ?string $noHp = null, ?int $id = null, ?string $lokasi = null)
    {
        $this->setNama($nama);
        $this->setNoHp($noHp);
        $this->setLokasi($lokasi);
        $this->id = $id;
    }

    public static function buat(string $nama, ?string $noHp = null, ?string $lokasi = null): self
    {
        return new self($nama, $noHp, null, $lokasi);
    }

    public static function tableName(): string
    {
        return 'pelanggan';
    }

    public static function rules(): array
    {
        return [
            'nama_pelanggan' => 'required|max:' . self::PANJANG_NAMA_MAKS,
            'no_hp'          => 'nullable|phone|max:20',
            'lokasi'         => 'nullable|max:' . self::PANJANG_LOKASI_MAKS,
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getNoHp(): ?string
    {
        return $this->noHp;
    }

    public function getLokasi(): ?string
    {
        return $this->lokasi;
    }

    public function setLokasi(?string $lokasi): void
    {
        $lokasi = trim($lokasi ?? '');
        if (mb_strlen($lokasi) > self::PANJANG_LOKASI_MAKS) {
            throw ValidationException::untuk('lokasi', 'Lokasi maksimal 255 karakter.');
        }
        $this->lokasi = $lokasi === '' ? null : $lokasi;
    }

    public function setNama(string $nama): void
    {
        $nama = trim($nama);
        if ($nama === '') {
            throw ValidationException::untuk('nama_pelanggan', 'Nama pelanggan wajib diisi.');
        }
        if (mb_strlen($nama) > self::PANJANG_NAMA_MAKS) {
            throw ValidationException::untuk('nama_pelanggan', 'Nama pelanggan maksimal 100 karakter.');
        }
        $this->nama = $nama;
    }

    public static function rapikanNoHp(?string $noHp): string
    {
        return $noHp === null ? '' : str_replace([' ', '-'], '', trim($noHp));
    }

    public function setNoHp(?string $noHp): void
    {
        $noHp = self::rapikanNoHp($noHp);
        if ($noHp !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $noHp)) {
            throw ValidationException::untuk('no_hp', 'Nomor HP harus 8-15 digit angka.');
        }
        $this->noHp = $noHp === '' ? null : $noHp;
    }

    public static function dariBaris(array $baris): self
    {
        return new self((string) $baris['nama_pelanggan'], $baris['no_hp'], (int) $baris['id_pelanggan'], $baris['lokasi'] ?? null);
    }

    public static function cari(?string $kataKunci = null): array
    {
        $q = self::query()->orderBy('nama_pelanggan');
        if ($kataKunci !== null && $kataKunci !== '') {
            $pola = '%' . addcslashes($kataKunci, '%_\\') . '%';
            $q->where('nama_pelanggan', 'LIKE', $pola)->orWhere('no_hp', 'LIKE', $pola)->orWhere('lokasi', 'LIKE', $pola);
        }

        return array_map(self::dariBaris(...), $q->get());
    }

    public static function temukan(int $id): self
    {
        $baris = self::query()->where('id_pelanggan', '=', $id)->first();
        if ($baris === null) {
            throw new NotFoundException('Pelanggan');
        }

        return self::dariBaris($baris);
    }

    public static function cariNoHp(string $noHp): ?self
    {
        $noHp = self::rapikanNoHp($noHp);
        if ($noHp === '') {
            return null;
        }
        $baris = self::query()->where('no_hp', '=', $noHp)->first();

        return $baris === null ? null : self::dariBaris($baris);
    }

    public function simpan(): void
    {
        $data = ['nama_pelanggan' => $this->nama, 'no_hp' => $this->noHp, 'lokasi' => $this->lokasi];

        try {
            if ($this->id === null) {
                $this->id = self::query()->insert($data);
            } else {
                self::query()->where('id_pelanggan', '=', $this->id)->update($data);
            }
        } catch (DatabaseException $e) {
            if ($e->isDuplicate()) {
                throw ValidationException::untuk('no_hp', 'Nomor HP sudah dipakai pelanggan lain.');
            }
            throw $e;
        }
    }

    public function hapus(): void
    {
        self::query()->where('id_pelanggan', '=', (int) $this->id)->delete();
    }

    public function riwayatOrder(): array
    {
        return OrderCucian::milikPelanggan((int) $this->id);
    }
}
