<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;

final class Pengguna extends Model
{
    public const PERAN_PEMILIK = 'pemilik';
    public const PERAN_KASIR = 'kasir';
    public const DAFTAR_PERAN = [self::PERAN_PEMILIK, self::PERAN_KASIR];
    public const PANJANG_PASSWORD_MIN = 8;

    public const HAK_KELOLA_PENGGUNA = 'kelola_pengguna';
    public const HAK_KELOLA_LAYANAN = 'kelola_layanan';
    public const HAK_HAPUS_PELANGGAN = 'hapus_pelanggan';

    public const HAK_AKSES = [
        self::HAK_KELOLA_PENGGUNA => [self::PERAN_PEMILIK],
        self::HAK_KELOLA_LAYANAN  => [self::PERAN_PEMILIK],
        self::HAK_HAPUS_PELANGGAN => [self::PERAN_PEMILIK],
    ];

    public const LABEL_HAK = [
        self::HAK_KELOLA_PENGGUNA => 'Tambah, ubah, dan nonaktifkan akun',
        self::HAK_KELOLA_LAYANAN  => 'Tambah, ubah, dan hapus layanan & tarif',
        self::HAK_HAPUS_PELANGGAN => 'Hapus pelanggan tanpa riwayat order',
    ];

    private ?int $id;
    private string $username;
    private string $passwordHash;
    private string $peran;
    private bool $aktif;

    public function __construct(string $username, string $passwordHash, string $peran, ?int $id = null, bool $aktif = true)
    {
        if (!preg_match('/^[a-z0-9_.]{3,50}$/', $username)) {
            throw ValidationException::untuk('username', 'Username hanya huruf kecil, angka, titik, atau garis bawah (3-50 karakter).');
        }
        $this->username = $username;
        $this->passwordHash = $passwordHash;
        $this->setPeranAwal($peran);
        $this->id = $id;
        $this->aktif = $aktif;
    }

    public static function baru(string $username, string $password, string $peran): self
    {
        return new self($username, self::hash($password), $peran);
    }

    public static function boleh(?string $peran, string $hak): bool
    {
        return in_array($peran, self::HAK_AKSES[$hak] ?? [], true);
    }

    public static function tableName(): string
    {
        return 'pengguna';
    }

    public static function rules(): array
    {
        return [
            'username' => 'required|max:50',
            'password' => 'required|max:200',
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getPeran(): string
    {
        return $this->peran;
    }

    public function isAktif(): bool
    {
        return $this->aktif;
    }

    public function isPemilik(): bool
    {
        return $this->peran === self::PERAN_PEMILIK;
    }

    public function dataSesi(): array
    {
        return ['id' => $this->id, 'username' => $this->username, 'peran' => $this->peran];
    }

    public function gantiPassword(string $passwordBaru): void
    {
        $this->passwordHash = self::hash($passwordBaru);
    }

    public function ubahPeran(string $peran): void
    {
        if ($peran !== self::PERAN_PEMILIK && $this->isPemilikAktifTerakhir()) {
            throw ValidationException::untuk('peran', 'Harus ada minimal satu pemilik aktif.');
        }
        $this->setPeranAwal($peran);
    }

    public function aktifkan(): void
    {
        $this->aktif = true;
    }

    public function nonaktifkan(): void
    {
        if ($this->isPemilikAktifTerakhir()) {
            throw ValidationException::untuk('aktif', 'Pemilik aktif terakhir tidak bisa dinonaktifkan.');
        }
        $this->aktif = false;
    }

    public function cocokkanPassword(string $password): bool
    {
        if (password_verify($password, $this->passwordHash)) {
            return true;
        }

        if ($this->id === null || $this->isHash() || $password === '' || !hash_equals($this->passwordHash, $password)) {
            return false;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $diubah = self::query()->where('id_pengguna', '=', $this->id)
            ->where('password_hash', '=', $this->passwordHash)
            ->update(['password_hash' => $hash]);

        if ($diubah !== 1) {
            return false;
        }

        $this->passwordHash = $hash;

        return true;
    }

    public static function cariUsername(string $username): ?self
    {
        $b = self::query()->where('username', '=', $username)->first();

        return $b === null ? null : self::dariBaris($b);
    }

    public static function temukan(int $id): self
    {
        $b = self::query()->where('id_pengguna', '=', $id)->first();
        if ($b === null) {
            throw new NotFoundException('Pengguna');
        }

        return self::dariBaris($b);
    }

    public static function semua(): array
    {
        $baris = self::query()->orderBy('aktif', 'DESC')->orderBy('peran', 'DESC')->orderBy('username')->get();

        return array_map(self::dariBaris(...), $baris);
    }

    public function simpan(): void
    {
        $ada = self::cariUsername($this->username);
        $data = ['password_hash' => $this->passwordHash, 'peran' => $this->peran];

        if ($ada === null) {
            $this->id = self::query()->insert(['username' => $this->username] + $data);
        } else {
            $this->id = $ada->getId();
            self::query()->where('id_pengguna', '=', (int) $this->id)->update($data);
        }
    }

    public function simpanBaru(): void
    {
        try {
            $this->id = self::query()->insert([
                'username'      => $this->username,
                'password_hash' => $this->passwordHash,
                'peran'         => $this->peran,
                'aktif'         => (int) $this->aktif,
            ]);
        } catch (DatabaseException $e) {
            if ($e->isDuplicate()) {
                throw ValidationException::untuk('username', 'Username sudah dipakai.');
            }
            throw $e;
        }
    }

    public function simpanPerubahan(): void
    {
        self::query()->where('id_pengguna', '=', (int) $this->id)->update([
            'password_hash' => $this->passwordHash,
            'peran'         => $this->peran,
            'aktif'         => (int) $this->aktif,
        ]);
    }

    private function isHash(): bool
    {
        return password_get_info($this->passwordHash)['algo'] !== null;
    }

    private static function hash(string $password): string
    {
        if (mb_strlen($password) < self::PANJANG_PASSWORD_MIN) {
            throw ValidationException::untuk('password', 'Password minimal ' . self::PANJANG_PASSWORD_MIN . ' karakter.');
        }

        return password_hash($password, PASSWORD_DEFAULT);
    }

    private function setPeranAwal(string $peran): void
    {
        if (!in_array($peran, self::DAFTAR_PERAN, true)) {
            throw ValidationException::untuk('peran', 'Peran harus pemilik atau kasir.');
        }
        $this->peran = $peran;
    }

    private function isPemilikAktifTerakhir(): bool
    {
        if (!$this->isPemilik() || !$this->aktif || $this->id === null) {
            return false;
        }

        return self::query()
            ->where('peran', '=', self::PERAN_PEMILIK)
            ->where('aktif', '=', 1)
            ->where('id_pengguna', '!=', $this->id)
            ->count() === 0;
    }

    private static function dariBaris(array $b): self
    {
        return new self(
            (string) $b['username'],
            (string) $b['password_hash'],
            (string) $b['peran'],
            (int) $b['id_pengguna'],
            (bool) ($b['aktif'] ?? true),
        );
    }
}
