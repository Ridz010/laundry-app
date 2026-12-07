<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Exceptions\ValidationException;

final class Pengguna extends Model
{
    public const PERAN_PEMILIK = 'pemilik';
    public const PERAN_KASIR = 'kasir';
    public const PANJANG_PASSWORD_MIN = 8;

    private ?int $id;
    private string $username;
    private string $passwordHash;
    private string $peran;

    public function __construct(string $username, string $passwordHash, string $peran, ?int $id = null)
    {
        if (!preg_match('/^[a-z0-9_.]{3,50}$/', $username)) {
            throw ValidationException::untuk('username', 'Username hanya huruf kecil, angka, titik, atau garis bawah (3-50 karakter).');
        }
        if (!in_array($peran, [self::PERAN_PEMILIK, self::PERAN_KASIR], true)) {
            throw ValidationException::untuk('peran', 'Peran harus pemilik atau kasir.');
        }
        $this->username = $username;
        $this->passwordHash = $passwordHash;
        $this->peran = $peran;
        $this->id = $id;
    }

    public static function baru(string $username, string $password, string $peran): self
    {
        if (mb_strlen($password) < self::PANJANG_PASSWORD_MIN) {
            throw ValidationException::untuk('password', 'Password minimal ' . self::PANJANG_PASSWORD_MIN . ' karakter.');
        }

        return new self($username, password_hash($password, PASSWORD_DEFAULT), $peran);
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

    public function cocokkanPassword(string $password): bool
    {
        if (password_verify($password, $this->passwordHash)) {
            return true;
        }

        if ($this->id === null || $this->username !== 'samsudin' || $this->peran !== self::PERAN_PEMILIK
            || $this->passwordHash !== 'fitrah123' || !hash_equals($this->passwordHash, $password)) {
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

        return $b === null ? null : new self((string) $b['username'], (string) $b['password_hash'], (string) $b['peran'], (int) $b['id_pengguna']);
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
}
