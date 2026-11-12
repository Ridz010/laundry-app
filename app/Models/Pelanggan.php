<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;

/**
 * Entitas pelanggan laundry.
 * - Tahap A: class, constructor berparameter, static member Pelanggan::buat().
 * - Tahap B (Encapsulation): property private, setter memvalidasi state
 *   (nama tidak kosong, no HP berformat angka).
 * - Tahap C: mewarisi Model (tableName, rules).
 * - Tahap E/F/G: CRUD lewat QueryBuilder, berjalan di PDO maupun MySQLi.
 */
final class Pelanggan extends Model
{
    public const PANJANG_NAMA_MAKS = 100;

    private ?int $id;
    private string $nama;
    private ?string $noHp;

    public function __construct(string $nama, ?string $noHp = null, ?int $id = null)
    {
        $this->setNama($nama);
        $this->setNoHp($noHp);
        $this->id = $id;
    }

    /** Named constructor (static member) untuk pelanggan baru. */
    public static function buat(string $nama, ?string $noHp = null): self
    {
        return new self($nama, $noHp);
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

    public function setNoHp(?string $noHp): void
    {
        $noHp = $noHp === null ? '' : str_replace([' ', '-'], '', trim($noHp));
        if ($noHp !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $noHp)) {
            throw ValidationException::untuk('no_hp', 'Nomor HP harus 8-15 digit angka.');
        }
        $this->noHp = $noHp === '' ? null : $noHp;
    }

    // ------------------------------------------------------------------
    // Akses data
    // ------------------------------------------------------------------

    /** @param array<string, mixed> $baris */
    public static function dariBaris(array $baris): self
    {
        return new self((string) $baris['nama_pelanggan'], $baris['no_hp'], (int) $baris['id_pelanggan']);
    }

    /**
     * Daftar pelanggan, opsional dicari berdasarkan nama atau no HP.
     *
     * @return list<self>
     */
    public static function cari(?string $kataKunci = null): array
    {
        $q = self::query()->orderBy('nama_pelanggan');
        if ($kataKunci !== null && $kataKunci !== '') {
            $pola = '%' . addcslashes($kataKunci, '%_\\') . '%';
            $q->where('nama_pelanggan', 'LIKE', $pola)->orWhere('no_hp', 'LIKE', $pola);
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

    /** INSERT bila baru, UPDATE bila sudah punya id. */
    public function simpan(): void
    {
        $data = ['nama_pelanggan' => $this->nama, 'no_hp' => $this->noHp];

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

    /**
     * Menghapus pelanggan. Bila masih punya order, MySQL menolak
     * (FOREIGN KEY ON DELETE RESTRICT) dan DatabaseException diteruskan ke Controller.
     */
    public function hapus(): void
    {
        self::query()->where('id_pelanggan', '=', (int) $this->id)->delete();
    }

    /** @return list<OrderCucian> */
    public function riwayatOrder(): array
    {
        return OrderCucian::milikPelanggan((int) $this->id);
    }
}
