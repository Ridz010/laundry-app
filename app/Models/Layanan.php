<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;

final class Layanan extends Model
{
    private ?int $id;
    private string $nama;
    private ?string $varian;
    private string $satuan;
    private float $tarif;

    public function __construct(string $nama, ?string $varian, string $satuan, float $tarif, ?int $id = null)
    {
        $this->setNama($nama);
        $this->setVarian($varian);
        $this->setSatuan($satuan);
        $this->setTarif($tarif);
        $this->id = $id;
    }

    public static function tableName(): string
    {
        return 'layanan';
    }

    public static function rules(): array
    {
        return [
            'nama_layanan' => 'required|max:100',
            'varian'       => 'nullable|max:50',
            'satuan'       => 'required|max:20',
            'tarif'        => 'required|numeric|gte:0',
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

    public function getVarian(): ?string
    {
        return $this->varian;
    }

    public function getSatuan(): string
    {
        return $this->satuan;
    }

    public function getTarif(): float
    {
        return $this->tarif;
    }

    public function getLabel(): string
    {
        return $this->varian === null ? $this->nama : "{$this->nama} ({$this->varian})";
    }

    public function setNama(string $nama): void
    {
        $nama = trim($nama);
        if ($nama === '' || mb_strlen($nama) > 100) {
            throw ValidationException::untuk('nama_layanan', 'Nama layanan wajib diisi (maksimal 100 karakter).');
        }
        $this->nama = $nama;
    }

    public function setVarian(?string $varian): void
    {
        $varian = $varian === null ? null : trim($varian);
        if ($varian !== null && mb_strlen($varian) > 50) {
            throw ValidationException::untuk('varian', 'Varian maksimal 50 karakter.');
        }
        $this->varian = $varian === '' ? null : $varian;
    }

    public function setSatuan(string $satuan): void
    {
        $satuan = trim($satuan);
        if ($satuan === '' || mb_strlen($satuan) > 20) {
            throw ValidationException::untuk('satuan', 'Satuan wajib diisi (maksimal 20 karakter).');
        }
        $this->satuan = $satuan;
    }

    public function setTarif(float $tarif): void
    {
        if ($tarif < 0) {
            throw ValidationException::untuk('tarif', 'Tarif tidak boleh negatif.');
        }
        $this->tarif = round($tarif, 2);
    }

    public static function dariBaris(array $baris): self
    {
        return new self(
            (string) $baris['nama_layanan'],
            $baris['varian'],
            (string) $baris['satuan'],
            (float) $baris['tarif'],
            (int) $baris['id_layanan'],
        );
    }

    public static function semua(): array
    {
        $baris = self::query()->orderBy('nama_layanan')->orderBy('tarif')->get();

        return array_map(self::dariBaris(...), $baris);
    }

    public static function temukan(int $id): self
    {
        $baris = self::query()->where('id_layanan', '=', $id)->first();
        if ($baris === null) {
            throw new NotFoundException('Layanan');
        }

        return self::dariBaris($baris);
    }

    public function simpan(): void
    {
        $this->pastikanTidakGanda();
        $data = [
            'nama_layanan' => $this->nama,
            'varian'       => $this->varian,
            'satuan'       => $this->satuan,
            'tarif'        => $this->tarif,
        ];

        if ($this->id === null) {
            $this->id = self::query()->insert($data);
        } else {
            self::query()->where('id_layanan', '=', $this->id)->update($data);
        }
    }

    public function hapus(): void
    {
        self::query()->where('id_layanan', '=', (int) $this->id)->delete();
    }

    private function pastikanTidakGanda(): void
    {
        $q = self::query()->where('nama_layanan', '=', $this->nama);
        $this->varian === null ? $q->where('varian', 'IS NULL') : $q->where('varian', '=', $this->varian);
        if ($this->id !== null) {
            $q->where('id_layanan', '!=', $this->id);
        }
        if ($q->count() > 0) {
            throw ValidationException::untuk('varian', 'Layanan dengan nama dan varian ini sudah ada.');
        }
    }
}
