<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Model;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\AntarJemput;
use App\Models\OrderCucian;
use App\Models\Pelanggan;
use App\Validation\Validator;
use DateTimeImmutable;

final class AntarJemputController extends Controller
{
    private const DAFTAR_SARING = [
        'aktif'    => 'Aktif',
        'menunggu' => 'Perlu konfirmasi',
        'selesai'  => 'Selesai',
        'batal'    => 'Batal',
        'semua'    => 'Semua',
    ];

    public function index(): void
    {
        $saring = (string) $this->request->query('saring', 'aktif');
        if (!array_key_exists($saring, self::DAFTAR_SARING)) {
            $saring = 'aktif';
        }
        $this->render('antar-jemput/index', [
            'judul'        => 'Antar Jemput',
            'saring'       => $saring,
            'daftarSaring' => self::DAFTAR_SARING,
            'jumlahBaru'   => AntarJemput::jumlahMenunggu(),
            'jadwal'       => AntarJemput::daftar($saring),
        ]);
    }

    public function create(): void
    {
        $idOrder = (int) $this->request->query('order', '0');
        $order = $idOrder > 0 ? OrderCucian::temukan($idOrder) : null;

        $this->render('antar-jemput/create', [
            'judul'          => $order !== null ? 'Jadwalkan Antar' : 'Jadwalkan Jemput',
            'order'          => $order,
            'pelangganOrder' => $order !== null ? Pelanggan::temukan($order->getIdPelanggan()) : null,
            'pelanggan'      => $order === null ? Pelanggan::cari() : [],
            'pilihPelanggan' => (int) $this->request->query('pelanggan', '0'),
            'jadwalBawaan'   => $this->jadwalBawaan($order)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(): void
    {
        $input = $this->request->semuaInput();
        $idOrder = (int) ($input['id_order'] ?? 0);
        $kembali = $idOrder > 0 ? '/antar-jemput/create?order=' . $idOrder : '/antar-jemput/create';

        try {
            $data = Validator::make($input, AntarJemput::rules() + ['id_pelanggan' => 'nullable|integer'])->validasi();
            $jadwal = new DateTimeImmutable($data['jadwal']);

            if ($idOrder > 0) {
                $order = $this->order($idOrder);
                $alamat = $data['alamat'] ?? Pelanggan::temukan($order->getIdPelanggan())->getLokasi() ?? '';
                $baru = AntarJemput::antar($order, $alamat, $jadwal, $data['kurir'], $data['catatan']);
            } else {
                $pelanggan = $this->pelanggan($data['id_pelanggan']);
                $alamat = $data['alamat'] ?? $pelanggan->getLokasi() ?? '';
                $baru = AntarJemput::jemput((int) $pelanggan->getId(), $alamat, $jadwal, $data['kurir'], $data['catatan']);
            }
            $baru->simpanBaru();
        } catch (ValidationException $e) {
            $this->kembaliDenganError($kembali, $e, $input);

            return;
        }

        $this->suksesKe('/antar-jemput/show/' . $baru->getId(), $baru->getJenis() . ' dijadwalkan ' . tanggal($baru->getJadwal(), true) . '.');
    }

    public function show(int $id): void
    {
        $data = AntarJemput::temukan($id);
        $this->render('antar-jemput/show', [
            'judul'       => $data->getJenis() . ' #' . $id,
            'antarJemput' => $data,
            'order'       => $data->getIdOrder() !== null ? OrderCucian::temukan($data->getIdOrder()) : null,
            'namaToko'    => $this->config['toko']['nama'],
        ]);
    }

    public function jadwal(int $id): void
    {
        $this->ubah($id, function (AntarJemput $data): string {
            $input = Validator::make($this->request->semuaInput(), [
                'jadwal' => 'required|datetime',
                'kurir'  => 'nullable|max:' . AntarJemput::PANJANG_KURIR_MAKS,
            ])->validasi();
            $konfirmasi = $data->getStatus() === AntarJemput::STATUS_MENUNGGU;
            $data->jadwalkan(new DateTimeImmutable($input['jadwal']), $input['kurir']);
            $data->simpanPerubahan();

            return ($konfirmasi ? 'Permintaan dikonfirmasi' : 'Jadwal diperbarui') . ' untuk ' . tanggal($data->getJadwal(), true) . '.';
        });
    }

    public function berangkat(int $id): void
    {
        $this->ubah($id, function (AntarJemput $data): string {
            $kurir = $this->request->input('kurir');
            $order = $data->getIdOrder() !== null ? OrderCucian::temukan($data->getIdOrder()) : null;
            $data->berangkat(is_string($kurir) && $kurir !== '' ? $kurir : null, $order);
            $data->simpanPerubahan();

            return 'Kurir ' . $data->getKurir() . ' berangkat.';
        });
    }

    public function selesai(int $id): void
    {
        $this->ubah($id, function (AntarJemput $data): string {
            $data->selesaikanAntar();
            $data->simpanPerubahan();

            $order = OrderCucian::temukan((int) $data->getIdOrder());
            if ($order->getStatusCucian() !== OrderCucian::STATUS_DIAMBIL) {
                $order->ubahStatusCucian(OrderCucian::STATUS_DIAMBIL);
                $order->simpanStatusCucian();
            }

            $pesan = 'Cucian sudah diterima pelanggan. Order #' . $order->getId() . ' ditandai Diambil.';
            if ($order->getSisaTagihan() > 0) {
                $pesan .= ' Masih ada sisa tagihan ' . rupiah($order->getSisaTagihan()) . ', catat pembayarannya di halaman order.';
            }

            return $pesan;
        });
    }

    public function batal(int $id): void
    {
        $this->ubah($id, function (AntarJemput $data): string {
            $data->batalkan((string) $this->request->input('alasan_batal', ''));
            $data->simpanPerubahan();

            return $data->getJenis() . ' dibatalkan.';
        });
    }

    private function ubah(int $id, callable $aksi): void
    {
        $data = AntarJemput::temukan($id);
        try {
            $pesan = Model::transaksi(static fn (): string => $aksi($data));
        } catch (ValidationException $e) {
            $this->gagalKe('/antar-jemput/show/' . $id, implode(' ', $e->errors()));

            return;
        }
        $this->suksesKe('/antar-jemput/show/' . $id, $pesan);
    }

    private function jadwalBawaan(?OrderCucian $order): DateTimeImmutable
    {
        $estimasi = $order?->getEstimasiSelesai();
        if ($estimasi !== null && $estimasi > new DateTimeImmutable()) {
            return $estimasi;
        }

        return new DateTimeImmutable('tomorrow 09:00');
    }

    private function order(int $id): OrderCucian
    {
        try {
            return OrderCucian::temukan($id);
        } catch (NotFoundException) {
            throw ValidationException::untuk('id_order', 'Order tidak ditemukan.');
        }
    }

    private function pelanggan(?string $id): Pelanggan
    {
        if ($id === null) {
            throw ValidationException::untuk('id_pelanggan', 'Pilih pelanggan yang akan dijemput.');
        }
        try {
            return Pelanggan::temukan((int) $id);
        } catch (NotFoundException) {
            throw ValidationException::untuk('id_pelanggan', 'Pelanggan yang dipilih tidak ditemukan.');
        }
    }
}
