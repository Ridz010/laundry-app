<?php

declare(strict_types=1);

namespace Tests;

use App\Controllers\DashboardController;
use App\Controllers\LaporanController;
use App\Controllers\OrderController;
use App\Controllers\PelangganController;
use App\Controllers\PembayaranController;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Laporan\Laporan;
use App\Laporan\LaporanBulanan;
use App\Laporan\LaporanHarian;
use App\Laporan\LaporanSisaTagihan;
use App\Models\OrderCucian;
use DateTimeImmutable;
use Tests\Support\BasisDataUji;

/**
 * Tahap H: alur lengkap Controller -> Validator -> Model -> QueryBuilder -> PDO.
 * Controller dijalankan dengan Request buatan (tanpa web server) dan semua
 * perubahan di-rollback di akhir.
 */
final class IntegrationTest extends TestCase
{
    private Session $session;

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config)
    {
        $this->session = new Session();
    }

    public function testAlurOrderPembayaranStatus(): void
    {
        $db = BasisDataUji::koneksi($this->config['db'], 'pdo');

        BasisDataUji::dalamRollback($db, function (): void {
            // 1. Order baru untuk pelanggan baru, dua layanan.
            $c = $this->controller(OrderController::class, 'POST', [], [
                'nama_pelanggan_baru' => 'Uji Integrasi',
                'no_hp_baru'          => '',
                'estimasi_selesai'    => (new DateTimeImmutable('tomorrow 09:00'))->format('Y-m-d\TH:i'),
                'layanan'             => ['2', '14', ''],
                'jumlah'              => ['3,7', '1', ''],
            ]);
            $c->jalankan('store');
            $this->assertTrue(
                (bool) preg_match('#^/order/show/(\d+)$#', (string) $c->redirectTerakhir(), $m),
                'Harus redirect ke detail order, didapat ' . $c->redirectTerakhir() . ' ' . json_encode($this->session->ambilFlash('errors')),
            );
            $id = (int) $m[1];
            $order = OrderCucian::temukan($id);
            $this->assertSame(56000.0, $order->getTotalHarga(), '44.000 (3,7 kg Express) + 12.000 (Selimut Kecil)');
            $this->assertSame(2, count($order->getDetail()));
            $this->session->ambilFlash('sukses');

            // 2. DP Rp20.000 lewat QRIS.
            $this->bayar($id, 'QRIS', '20000');
            $this->assertSame('DP', OrderCucian::temukan($id)->getStatusPembayaran());

            // 3. Nominal melebihi sisa (Rp36.000) ditolak.
            $this->bayar($id, 'Tunai', '50000');
            $this->assertTrue(isset($this->session->ambilFlash('errors')['jumlah_bayar']), 'Harus ada error jumlah_bayar');
            $this->assertSame(20000.0, OrderCucian::temukan($id)->getTotalDibayar());

            // 4. Pelunasan.
            $this->bayar($id, 'Tunai', '36000');
            $order = OrderCucian::temukan($id);
            $this->assertSame('Lunas', $order->getStatusPembayaran());
            $this->assertSame(0.0, $order->getSisaTagihan());

            // 5. Status langsung ke Diambil mengisi waktu_ambil.
            $this->controller(OrderController::class, 'POST', [], ['status_cucian' => 'Diambil'])->jalankan('status', [$id]);
            $order = OrderCucian::temukan($id);
            $this->assertSame('Diambil', $order->getStatusCucian());
            $this->assertTrue($order->getWaktuAmbil() !== null);

            // 6. Halaman detail ter-render tanpa error.
            $html = $this->tangkap(fn () => $this->controller(OrderController::class, 'GET')->jalankan('show', [$id]));
            $this->assertTrue(str_contains($html, 'Uji Integrasi') && str_contains($html, 'Rp56.000'));
        });
    }

    public function testOrderTanpaLayananDitolakValidator(): void
    {
        $db = BasisDataUji::koneksi($this->config['db'], 'pdo');
        BasisDataUji::dalamRollback($db, function (): void {
            $c = $this->controller(OrderController::class, 'POST', [], ['id_pelanggan' => '1', 'layanan' => [''], 'jumlah' => ['']]);
            $c->jalankan('store');
            $this->assertSame('/order/create', $c->redirectTerakhir());
            $this->assertTrue(isset($this->session->ambilFlash('errors')['detail']));
            $this->session->ambilFlash('old');
            $this->session->ambilFlash('gagal');
        });
    }

    public function testHapusPelangganBerorderMenampilkanPesanRamah(): void
    {
        $db = BasisDataUji::koneksi($this->config['db'], 'pdo');
        BasisDataUji::dalamRollback($db, function (): void {
            $c = $this->controller(PelangganController::class, 'POST');
            $c->jalankan('delete', [8]);
            $this->assertSame('/pelanggan/show/8', $c->redirectTerakhir());
            $this->assertTrue(str_contains((string) $this->session->ambilFlash('gagal'), 'riwayat order'));
        });
    }

    public function testLaporanDipanggilLewatSatuInterface(): void
    {
        BasisDataUji::dalamRollback(BasisDataUji::koneksi($this->config['db'], 'pdo'), function (): void {
            /** @var list<Laporan> $daftar */
            $daftar = [
                new LaporanBulanan(2026),
                new LaporanHarian(new DateTimeImmutable('2026-10-16'), 30000),
                new LaporanSisaTagihan(false),
            ];
            foreach ($daftar as $laporan) {
                $this->assertTrue($laporan->judul() !== '' && $laporan->kolom() !== [] && $laporan->ringkasan() !== []);
            }
            $this->assertSame('Rp282.000', $daftar[0]->ringkasan()['Total nilai order']);
            $this->assertSame('Rp44.000', $daftar[0]->ringkasan()['Total uang diterima']);
            // Laporan Query 1: lima transaksi di atas Rp30.000, terbesar Nabila Rp48.000
            $besar = $daftar[1]->transaksiBesar();
            $this->assertSame(5, count($besar));
            $this->assertSame('Nabila', $besar[0]->getNamaPelanggan());
            $this->assertSame('Rp238.000', $daftar[2]->ringkasan()['Sisa tagihan']);

            $html = $this->tangkap(fn () => $this->controller(LaporanController::class, 'GET', ['tahun' => '2026'])->jalankan('lihat', ['bulanan']));
            $this->assertTrue(str_contains($html, 'Rp282.000'), 'Halaman laporan bulanan memuat total');
            $html = $this->tangkap(fn () => $this->controller(DashboardController::class, 'GET', ['tanggal' => '2026-10-16'])->jalankan('index'));
            $this->assertTrue(str_contains($html, 'Nabila'), 'Dashboard menampilkan transaksi besar');
        });
    }

    private function bayar(int $idOrder, string $metode, string $jumlah): void
    {
        $this->controller(PembayaranController::class, 'POST', [], ['metode_pembayaran' => $metode, 'jumlah_bayar' => $jumlah])
            ->jalankan('store', [$idOrder]);
    }

    /**
     * @param class-string<Controller> $kelas
     * @param array<string, mixed> $get
     * @param array<string, mixed> $post
     */
    private function controller(string $kelas, string $method, array $get = [], array $post = []): Controller
    {
        $this->session->start();
        $this->session->set('pengguna', ['id' => 1, 'username' => 'samsudin', 'peran' => 'pemilik']);
        $view = new View(dirname(__DIR__) . '/app/Views', [
            'namaAplikasi' => 'Uji',
            'csrfToken'    => 'token-uji',
            'pengguna'     => $this->session->get('pengguna'),
        ]);

        return new $kelas(new Request($method, '/', $get, $post), $this->session, $view, $this->config);
    }

    private function tangkap(callable $aksi): string
    {
        ob_start();
        try {
            $aksi();
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
