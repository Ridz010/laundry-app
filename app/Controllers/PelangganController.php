<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Exceptions\DatabaseException;
use App\Exceptions\ValidationException;
use App\Models\OrderCucian;
use App\Models\Pelanggan;
use App\Models\Pengguna;
use App\Validation\Validator;

final class PelangganController extends Controller
{
    public function index(): void
    {
        $cari = $this->request->query('q', '');
        $this->render('pelanggan/index', [
            'judul'     => 'Pelanggan',
            'cari'      => $cari,
            'pelanggan' => Pelanggan::cari($cari),
        ]);
    }

    public function create(): void
    {
        $this->render('pelanggan/form', ['judul' => 'Tambah Pelanggan', 'pelanggan' => null]);
    }

    public function store(): void
    {
        $input = $this->request->semuaInput();
        try {
            $data = Validator::make($input, Pelanggan::rules())->validasi();
            $pelanggan = Pelanggan::buat($data['nama_pelanggan'], $data['no_hp'], $data['lokasi']);
            $pelanggan->simpan();
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/pelanggan/create', $e, $input);

            return;
        }
        $this->suksesKe('/pelanggan/show/' . $pelanggan->getId(), 'Pelanggan ' . $pelanggan->getNama() . ' ditambahkan.');
    }

    public function show(int $id): void
    {
        $pelanggan = Pelanggan::temukan($id);
        $riwayat = $pelanggan->riwayatOrder();

        $this->render('pelanggan/show', [
            'judul'        => $pelanggan->getNama(),
            'pelanggan'    => $pelanggan,
            'riwayat'      => $riwayat,
            'totalTagihan' => array_sum(array_map(static fn (OrderCucian $o): float => $o->getTotalHarga(), $riwayat)),
            'sisaTagihan'  => array_sum(array_map(static fn (OrderCucian $o): float => $o->getSisaTagihan(), $riwayat)),
        ]);
    }

    public function edit(int $id): void
    {
        $this->render('pelanggan/form', ['judul' => 'Ubah Pelanggan', 'pelanggan' => Pelanggan::temukan($id)]);
    }

    public function update(int $id): void
    {
        $pelanggan = Pelanggan::temukan($id);
        $input = $this->request->semuaInput();
        try {
            $data = Validator::make($input, Pelanggan::rules())->validasi();
            $pelanggan->setNama($data['nama_pelanggan']);
            $pelanggan->setNoHp($data['no_hp']);
            $pelanggan->setLokasi($data['lokasi']);
            $pelanggan->simpan();
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/pelanggan/edit/' . $id, $e, $input);

            return;
        }
        $this->suksesKe('/pelanggan/show/' . $id, 'Data pelanggan diperbarui.');
    }

    public function delete(int $id): void
    {
        $this->wajibHak(Pengguna::HAK_HAPUS_PELANGGAN);
        $pelanggan = Pelanggan::temukan($id);
        try {
            $pelanggan->hapus();
        } catch (DatabaseException $e) {
            if (!$e->isForeignKeyViolation()) {
                throw $e;
            }
            $this->gagalKe(
                '/pelanggan/show/' . $id,
                'Pelanggan ' . $pelanggan->getNama() . ' tidak bisa dihapus karena sudah memiliki riwayat order.',
            );

            return;
        }
        $this->suksesKe('/pelanggan', 'Pelanggan ' . $pelanggan->getNama() . ' dihapus.');
    }
}
