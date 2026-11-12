<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Model;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\DetailOrder;
use App\Models\Layanan;
use App\Models\OrderCucian;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Validation\Validator;
use DateTimeImmutable;

/**
 * Order cucian: daftar, buat baru (pelanggan lama/baru + beberapa layanan),
 * detail, ubah status cucian, dan nota cetak.
 * Alur simpan: Validator -> objek domain (invariant) -> Model::transaksi -> QueryBuilder.
 */
final class OrderController extends Controller
{
    public function index(): void
    {
        $status = $this->request->query('status', '');
        $cari = $this->request->query('q', '');
        $this->render('order/index', [
            'judul'      => 'Daftar Order',
            'status'     => $status,
            'cari'       => $cari,
            'daftarStatus' => OrderCucian::ALUR_STATUS,
            'order'      => OrderCucian::daftar($status, $cari),
        ]);
    }

    public function create(): void
    {
        $this->render('order/create', [
            'judul'          => 'Order Baru',
            'pelanggan'      => Pelanggan::cari(),
            'layanan'        => Layanan::semua(),
            'pilihPelanggan' => (int) $this->request->query('pelanggan', '0'),
            'estimasiBawaan' => (new DateTimeImmutable('tomorrow 09:00'))->format('Y-m-d\TH:i'),
            'kelipatan'      => OrderCucian::KELIPATAN_PEMBULATAN,
        ]);
    }

    public function store(): void
    {
        $input = $this->request->semuaInput();
        try {
            $data = Validator::make($input, OrderCucian::rules() + [
                'nama_pelanggan_baru' => 'nullable|max:' . Pelanggan::PANJANG_NAMA_MAKS,
                'no_hp_baru'          => 'nullable|phone|max:20',
            ])->validasi();
            $barisLayanan = $this->validasiBarisLayanan($input);

            $order = Model::transaksi(function () use ($data, $barisLayanan): OrderCucian {
                $order = new OrderCucian(
                    $this->tentukanPelanggan($data),
                    new DateTimeImmutable('today'),
                    $data['estimasi_selesai'] !== null ? new DateTimeImmutable($data['estimasi_selesai']) : null,
                );
                foreach ($barisLayanan as [$idLayanan, $jumlah]) {
                    $order->tambahDetail(DetailOrder::dariLayanan($this->layanan($idLayanan), $jumlah));
                }
                $order->simpanBaru();

                return $order;
            });
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/order/create', $e, $input);

            return;
        }

        $this->suksesKe('/order/show/' . $order->getId(), 'Order #' . $order->getId() . ' tersimpan. Total ' . rupiah($order->getTotalHarga()) . '.');
    }

    public function show(int $id): void
    {
        $order = OrderCucian::temukan($id);
        $this->render('order/show', [
            'judul'      => 'Order #' . $id,
            'order'      => $order,
            'statusBerikutnya' => $order->statusBerikutnya(),
            'pembayaran' => Pembayaran::untukOrder($id),
            'metode'     => Pembayaran::DAFTAR_METODE,
        ]);
    }

    public function status(int $id): void
    {
        $order = OrderCucian::temukan($id);
        try {
            $order->ubahStatusCucian((string) $this->request->input('status_cucian', ''));
            $order->simpanStatusCucian();
        } catch (ValidationException $e) {
            $this->gagalKe('/order/show/' . $id, implode(' ', $e->errors()));

            return;
        } catch (DatabaseException $e) {
            if (!$e->isCheckViolation()) {
                throw $e;
            }
            $this->gagalKe('/order/show/' . $id, 'Waktu ambil tidak boleh sebelum tanggal masuk.');

            return;
        }

        $pesan = 'Status cucian menjadi ' . $order->getStatusCucian() . '.';
        if ($order->getStatusCucian() === OrderCucian::STATUS_DIAMBIL && $order->getSisaTagihan() > 0) {
            $pesan .= ' Catatan: masih ada sisa tagihan ' . rupiah($order->getSisaTagihan()) . '.';
        }
        $this->suksesKe('/order/show/' . $id, $pesan);
    }

    public function nota(int $id): void
    {
        $this->render('order/nota', [
            'judul'      => 'Nota Order #' . $id,
            'order'      => OrderCucian::temukan($id),
            'pembayaran' => Pembayaran::untukOrder($id),
            'namaToko'   => 'Laundry Fitrah Express',
        ], 'layouts/cetak');
    }

    /**
     * Membaca pasangan layanan[] + jumlah[] dari form. Baris kosong diabaikan,
     * setiap baris divalidasi dengan DetailOrder::rules().
     *
     * @param array<string, mixed> $input
     * @return list<array{0: int, 1: float}>
     */
    private function validasiBarisLayanan(array $input): array
    {
        $idLayanan = is_array($input['layanan'] ?? null) ? $input['layanan'] : [];
        $jumlah = is_array($input['jumlah'] ?? null) ? $input['jumlah'] : [];
        $hasil = [];

        foreach ($idLayanan as $i => $id) {
            $baris = ['id_layanan' => $id, 'jumlah' => $jumlah[$i] ?? ''];
            if (trim((string) $baris['id_layanan']) === '' && trim((string) $baris['jumlah']) === '') {
                continue;
            }
            $validator = Validator::make($baris, DetailOrder::rules());
            if ($validator->gagal()) {
                throw ValidationException::untuk('detail', 'Baris layanan ke-' . ($i + 1) . ': ' . implode(' ', $validator->errors()));
            }
            $bersih = $validator->validasi();
            $hasil[] = [(int) $bersih['id_layanan'], (float) $bersih['jumlah']];
        }

        if ($hasil === []) {
            throw ValidationException::untuk('detail', 'Pilih minimal satu layanan beserta berat/jumlahnya.');
        }

        return $hasil;
    }

    /**
     * Pelanggan baru (bila nama diisi) dibuat di dalam transaksi yang sama dengan order.
     *
     * @param array<string, mixed> $data
     */
    private function tentukanPelanggan(array $data): int
    {
        if ($data['nama_pelanggan_baru'] !== null) {
            $baru = Pelanggan::buat($data['nama_pelanggan_baru'], $data['no_hp_baru']);
            $baru->simpan();

            return (int) $baru->getId();
        }
        if ($data['id_pelanggan'] === null) {
            throw ValidationException::untuk('id_pelanggan', 'Pilih pelanggan atau isi nama pelanggan baru.');
        }
        try {
            return (int) Pelanggan::temukan((int) $data['id_pelanggan'])->getId();
        } catch (NotFoundException) {
            throw ValidationException::untuk('id_pelanggan', 'Pelanggan yang dipilih tidak ditemukan.');
        }
    }

    private function layanan(int $id): Layanan
    {
        try {
            return Layanan::temukan($id);
        } catch (NotFoundException) {
            throw ValidationException::untuk('detail', 'Layanan yang dipilih tidak ditemukan.');
        }
    }
}
