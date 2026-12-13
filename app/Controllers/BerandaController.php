<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Model;
use App\Exceptions\ValidationException;
use App\Models\AntarJemput;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Validation\Validator;
use DateTimeImmutable;

final class BerandaController extends Controller
{
    private const JEDA_PERMINTAAN_DETIK = 120;

    protected function wajibLogin(): bool
    {
        return false;
    }

    public function index(): void
    {
        $layanan = Layanan::semua();
        $this->render('beranda/index', [
            'judul'         => 'Laundry kiloan & antar jemput',
            'toko'          => $this->config['toko'],
            'kategori'      => $this->kelompokkan($layanan),
            'tarifTermurah' => $this->tarifTermurahPerKg($layanan),
        ], 'layouts/publik');
    }

    public function formJemput(): void
    {
        $this->render('beranda/jemput', [
            'judul'        => 'Ajukan antar jemput',
            'toko'         => $this->config['toko'],
            'jadwalBawaan' => $this->jadwalBawaan()->format('Y-m-d\TH:i'),
            'jadwalMin'    => (new DateTimeImmutable())->format('Y-m-d\TH:i'),
        ], 'layouts/publik');
    }

    public function kirimJemput(): void
    {
        $input = $this->request->semuaInput();
        if (($input['situs'] ?? '') !== '') {
            $this->redirect('/jemput/terkirim');

            return;
        }

        $terakhir = (int) $this->session->get('jemput_terakhir', 0);
        if (time() - $terakhir < self::JEDA_PERMINTAAN_DETIK) {
            $this->gagalKe('/jemput', 'Permintaan Anda sebelumnya sudah kami terima. Tunggu sebentar sebelum mengirim lagi.');

            return;
        }

        try {
            $data = Validator::make($input, [
                'nama_pelanggan' => 'required|max:' . Pelanggan::PANJANG_NAMA_MAKS,
                'no_hp'          => 'required|phone|max:20',
                'alamat'         => 'required|max:' . AntarJemput::PANJANG_ALAMAT_MAKS,
                'jadwal'         => 'required|datetime',
                'catatan'        => 'nullable|max:' . AntarJemput::PANJANG_CATATAN_MAKS,
            ])->validasi();

            $jadwal = new DateTimeImmutable($data['jadwal']);
            if ($jadwal < new DateTimeImmutable()) {
                throw ValidationException::untuk('jadwal', 'Pilih waktu jemput setelah jam sekarang.');
            }

            Model::transaksi(static function () use ($data, $jadwal): void {
                $pelanggan = Pelanggan::cariNoHp($data['no_hp']);
                if ($pelanggan === null) {
                    $pelanggan = Pelanggan::buat($data['nama_pelanggan'], $data['no_hp'], $data['alamat']);
                    $pelanggan->simpan();
                }
                AntarJemput::permintaanPelanggan((int) $pelanggan->getId(), $data['alamat'], $jadwal, $data['catatan'])->simpanBaru();
            });
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/jemput', $e, $input);

            return;
        }

        $this->session->set('jemput_terakhir', time());
        $this->session->flash('jemput_terkirim', [
            'nama'   => $data['nama_pelanggan'],
            'no_hp'  => Pelanggan::rapikanNoHp($data['no_hp']),
            'alamat' => $data['alamat'],
            'jadwal' => $data['jadwal'],
        ]);
        $this->redirect('/jemput/terkirim');
    }

    public function jemputTerkirim(): void
    {
        $permintaan = $this->session->ambilFlash('jemput_terkirim');
        if (!is_array($permintaan)) {
            $this->redirect('/');

            return;
        }
        $this->render('beranda/terkirim', [
            'judul'      => 'Permintaan terkirim',
            'toko'       => $this->config['toko'],
            'permintaan' => $permintaan,
        ], 'layouts/publik');
    }

    private function jadwalBawaan(): DateTimeImmutable
    {
        $waktu = new DateTimeImmutable('+2 hours');
        if ((int) $waktu->format('G') >= 20 || $waktu->format('Y-m-d') !== date('Y-m-d')) {
            return new DateTimeImmutable('tomorrow 09:00');
        }

        return $waktu->setTime((int) $waktu->format('G'), 0);
    }

    private function kelompokkan(array $layanan): array
    {
        $hasil = [];
        foreach ($layanan as $l) {
            $hasil[$l->getNama()][] = $l;
        }

        return $hasil;
    }

    private function tarifTermurahPerKg(array $layanan): ?float
    {
        $tarif = array_map(
            static fn (Layanan $l): float => $l->getTarif(),
            array_filter($layanan, static fn (Layanan $l): bool => $l->getSatuan() === 'kg'),
        );

        return $tarif === [] ? null : min($tarif);
    }
}
