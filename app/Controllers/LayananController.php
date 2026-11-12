<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Exceptions\DatabaseException;
use App\Exceptions\ValidationException;
use App\Models\Layanan;
use App\Validation\Validator;

/**
 * CRUD layanan dan tarif (perubahan hanya oleh pemilik).
 * Mengubah tarif aman untuk order lama karena harga sudah disalin ke detail_order.
 */
final class LayananController extends Controller
{
    public function index(): void
    {
        $this->render('layanan/index', ['judul' => 'Layanan & Tarif', 'layanan' => Layanan::semua()]);
    }

    public function create(): void
    {
        $this->wajibPemilik();
        $this->render('layanan/form', ['judul' => 'Tambah Layanan', 'layanan' => null]);
    }

    public function store(): void
    {
        $this->wajibPemilik();
        $input = $this->request->semuaInput();
        try {
            $data = Validator::make($input, Layanan::rules())->validasi();
            $layanan = new Layanan($data['nama_layanan'], $data['varian'], $data['satuan'], (float) $data['tarif']);
            $layanan->simpan();
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/layanan/create', $e, $input);

            return;
        }
        $this->suksesKe('/layanan', 'Layanan ' . $layanan->getLabel() . ' ditambahkan.');
    }

    public function edit(int $id): void
    {
        $this->wajibPemilik();
        $this->render('layanan/form', ['judul' => 'Ubah Layanan', 'layanan' => Layanan::temukan($id)]);
    }

    public function update(int $id): void
    {
        $this->wajibPemilik();
        $layanan = Layanan::temukan($id);
        $input = $this->request->semuaInput();
        try {
            $data = Validator::make($input, Layanan::rules())->validasi();
            $layanan->setNama($data['nama_layanan']);
            $layanan->setVarian($data['varian']);
            $layanan->setSatuan($data['satuan']);
            $layanan->setTarif((float) $data['tarif']);
            $layanan->simpan();
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/layanan/edit/' . $id, $e, $input);

            return;
        }
        $this->suksesKe('/layanan', 'Layanan ' . $layanan->getLabel() . ' diperbarui. Order lama tetap memakai harga lamanya.');
    }

    public function delete(int $id): void
    {
        $this->wajibPemilik();
        $layanan = Layanan::temukan($id);
        try {
            $layanan->hapus();
        } catch (DatabaseException $e) {
            if (!$e->isForeignKeyViolation()) {
                throw $e;
            }
            $this->gagalKe('/layanan', 'Layanan ' . $layanan->getLabel() . ' sudah dipakai di order sehingga tidak bisa dihapus. Ubah tarifnya saja bila perlu.');

            return;
        }
        $this->suksesKe('/layanan', 'Layanan ' . $layanan->getLabel() . ' dihapus.');
    }
}
