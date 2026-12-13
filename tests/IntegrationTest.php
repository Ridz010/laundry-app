<?php

declare(strict_types=1);

namespace Tests;

use App\Controllers\AntarJemputController;
use App\Controllers\AuthController;
use App\Controllers\BerandaController;
use App\Controllers\DashboardController;
use App\Controllers\LaporanController;
use App\Controllers\LayananController;
use App\Controllers\OrderController;
use App\Controllers\PelangganController;
use App\Controllers\PembayaranController;
use App\Controllers\PenggunaController;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\AppException;
use App\Exceptions\ValidationException;
use App\Laporan\Laporan;
use App\Laporan\LaporanBulanan;
use App\Laporan\LaporanHarian;
use App\Laporan\LaporanSisaTagihan;
use App\Models\AntarJemput;
use App\Models\OrderCucian;
use App\Models\Pelanggan;
use App\Models\Pengguna;
use DateTimeImmutable;
use Tests\Support\BasisDataUji;

final class IntegrationTest extends TestCase
{
    private Session $session;

    public function __construct(private readonly array $config)
    {
        $this->session = new Session();
    }

    public function testAlurOrderPembayaranStatus(): void
    {
        $db = BasisDataUji::koneksi($this->config['db'], 'pdo');

        BasisDataUji::dalamRollback($db, function (): void {

            $c = $this->controller(OrderController::class, 'POST', [], [
                'nama_pelanggan_baru' => 'Uji Integrasi',
                'no_hp_baru'          => '',
                'lokasi_baru'         => 'Alamat Uji Order',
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
            $this->assertSame('Alamat Uji Order', \App\Models\Pelanggan::cari('Alamat Uji Order')[0]->getLokasi());
            $this->session->ambilFlash('sukses');

            $this->bayar($id, 'QRIS', '20000');
            $this->assertSame('DP', OrderCucian::temukan($id)->getStatusPembayaran());

            $this->bayar($id, 'Tunai', '50000');
            $this->assertTrue(isset($this->session->ambilFlash('errors')['jumlah_bayar']), 'Harus ada error jumlah_bayar');
            $this->assertSame(20000.0, OrderCucian::temukan($id)->getTotalDibayar());

            $this->bayar($id, 'Tunai', '36000');
            $order = OrderCucian::temukan($id);
            $this->assertSame('Lunas', $order->getStatusPembayaran());
            $this->assertSame(0.0, $order->getSisaTagihan());

            $this->controller(OrderController::class, 'POST', [], ['status_cucian' => 'Diambil'])->jalankan('status', [$id]);
            $order = OrderCucian::temukan($id);
            $this->assertSame('Diambil', $order->getStatusCucian());
            $this->assertTrue($order->getWaktuAmbil() !== null);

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

    public function testPermintaanJemputDariWebsiteSampaiJadiOrder(): void
    {
        BasisDataUji::dalamRollback(BasisDataUji::koneksi($this->config['db'], 'pdo'), function (): void {
            $this->session->hapus('jemput_terakhir');
            $kirim = [
                'nama_pelanggan' => 'Uji Jemput',
                'no_hp'          => '0899-1234-5678',
                'alamat'         => 'Jl. Uji Jemput No. 1',
                'jadwal'         => (new DateTimeImmutable('tomorrow 10:00'))->format('Y-m-d\TH:i'),
                'catatan'        => '2 bed cover',
                'situs'          => '',
            ];
            $c = $this->controller(BerandaController::class, 'POST', [], $kirim);
            $c->jalankan('kirimJemput');
            $this->assertSame('/jemput/terkirim', $c->redirectTerakhir());
            $html = $this->tangkap(fn () => $this->controller(BerandaController::class, 'GET')->jalankan('jemputTerkirim'));
            $this->assertTrue(str_contains($html, 'Uji Jemput') && str_contains($html, '089912345678'));

            $pelanggan = Pelanggan::cariNoHp('089912345678');
            $this->assertTrue($pelanggan !== null, 'Pelanggan baru dibuat dari nomor HP');
            $this->assertSame('Jl. Uji Jemput No. 1', $pelanggan->getLokasi());

            $jemput = array_values(array_filter(
                AntarJemput::daftar('menunggu'),
                static fn (AntarJemput $j): bool => $j->getIdPelanggan() === $pelanggan->getId(),
            ));
            $this->assertSame(1, count($jemput));
            $this->assertSame('Pelanggan', $jemput[0]->getSumber());
            $idJemput = (int) $jemput[0]->getId();

            $c = $this->controller(BerandaController::class, 'POST', [], $kirim);
            $c->jalankan('kirimJemput');
            $this->assertSame('/jemput', $c->redirectTerakhir(), 'Kiriman beruntun ditahan');
            $this->session->ambilFlash('gagal');
            $this->session->hapus('jemput_terakhir');

            $buatOrder = fn () => $this->controller(OrderController::class, 'POST', [], [
                'id_antar_jemput'  => (string) $idJemput,
                'id_pelanggan'     => (string) $pelanggan->getId(),
                'estimasi_selesai' => '',
                'layanan'          => ['1'],
                'jumlah'           => ['3'],
            ]);
            $c = $buatOrder();
            $c->jalankan('store');
            $this->assertSame('/order/create?jemput=' . $idJemput, $c->redirectTerakhir(), 'Order belum boleh dibuat sebelum kurir berangkat');
            $this->bersihkanFlash();

            $this->controller(AntarJemputController::class, 'POST', [], [
                'jadwal' => (new DateTimeImmutable('tomorrow 11:00'))->format('Y-m-d\TH:i'),
                'kurir'  => '',
            ])->jalankan('jadwal', [$idJemput]);
            $this->assertTrue(str_contains((string) $this->session->ambilFlash('sukses'), 'dikonfirmasi'));

            $this->controller(AntarJemputController::class, 'POST')->jalankan('berangkat', [$idJemput]);
            $this->assertTrue(str_contains((string) $this->session->ambilFlash('gagal'), 'kurir'), 'Berangkat tanpa kurir ditolak');

            $this->controller(AntarJemputController::class, 'POST', [], ['kurir' => 'Andi'])->jalankan('berangkat', [$idJemput]);
            $this->assertSame('Dalam Perjalanan', AntarJemput::temukan($idJemput)->getStatus());
            $this->session->ambilFlash('sukses');

            $c = $buatOrder();
            $c->jalankan('store');
            $this->assertTrue((bool) preg_match('#^/order/show/(\d+)$#', (string) $c->redirectTerakhir(), $m));
            $this->session->ambilFlash('sukses');

            $setelah = AntarJemput::temukan($idJemput);
            $this->assertSame((int) $m[1], $setelah->getIdOrder());
            $this->assertSame('Selesai', $setelah->getStatus());
        });
    }

    public function testAntarHanyaBerangkatSetelahCucianSelesai(): void
    {
        BasisDataUji::dalamRollback(BasisDataUji::koneksi($this->config['db'], 'pdo'), function (): void {
            $idOrder = OrderCucian::daftar(OrderCucian::STATUS_DITERIMA)[0]->getId();
            $jadwal = (new DateTimeImmutable('tomorrow 15:00'))->format('Y-m-d\TH:i');
            $c = $this->controller(AntarJemputController::class, 'POST', [], [
                'id_order' => (string) $idOrder,
                'alamat'   => 'Alamat Antar Uji',
                'jadwal'   => $jadwal,
                'kurir'    => 'Andi',
            ]);
            $c->jalankan('store');
            $this->assertTrue(
                (bool) preg_match('#^/antar-jemput/show/(\d+)$#', (string) $c->redirectTerakhir(), $m),
                'Harus redirect ke detail antar, didapat ' . $c->redirectTerakhir() . ' ' . json_encode($this->session->ambilFlash('errors')),
            );
            $this->session->ambilFlash('sukses');
            $idAntar = (int) $m[1];

            $this->controller(AntarJemputController::class, 'POST', [], ['id_order' => (string) $idOrder, 'alamat' => 'Alamat Lain', 'jadwal' => $jadwal])
                ->jalankan('store');
            $this->assertTrue(isset($this->session->ambilFlash('errors')['id_order']), 'Satu order hanya punya satu antar aktif');
            $this->bersihkanFlash();

            $this->controller(AntarJemputController::class, 'POST')->jalankan('berangkat', [$idAntar]);
            $this->assertTrue(str_contains((string) $this->session->ambilFlash('gagal'), 'belum berstatus Selesai'));

            $this->controller(OrderController::class, 'POST', [], ['status_cucian' => 'Selesai'])->jalankan('status', [$idOrder]);
            $this->session->ambilFlash('sukses');
            $this->controller(AntarJemputController::class, 'POST')->jalankan('berangkat', [$idAntar]);
            $this->session->ambilFlash('sukses');

            $this->controller(AntarJemputController::class, 'POST')->jalankan('selesai', [$idAntar]);
            $this->assertTrue(str_contains((string) $this->session->ambilFlash('sukses'), 'Diambil'));
            $this->assertSame('Diambil', OrderCucian::temukan($idOrder)->getStatusCucian());

            $html = $this->tangkap(fn () => $this->controller(OrderController::class, 'GET')->jalankan('show', [$idOrder]));
            $this->assertTrue(str_contains($html, 'Alamat Antar Uji'), 'Detail order menampilkan jadwal antar');
        });
    }

    public function testBerandaDanFormJemputTanpaLogin(): void
    {
        BasisDataUji::dalamRollback(BasisDataUji::koneksi($this->config['db'], 'pdo'), function (): void {
            foreach (['index' => 'Cuci Lipat', 'formJemput' => 'name="no_hp"'] as $aksi => $harapan) {
                $c = new BerandaController(new Request('GET', '/'), $this->session, new View(dirname(__DIR__) . '/app/Views', [
                    'namaAplikasi' => 'Uji',
                    'csrfToken'    => 'token-uji',
                    'pengguna'     => null,
                ]), $this->config);
                $html = $this->tangkap(fn () => $c->jalankan($aksi));
                $this->assertSame(null, $c->redirectTerakhir(), "{$aksi} tidak meminta login");
                $this->assertTrue(str_contains($html, $harapan), "{$aksi} memuat {$harapan}");
            }
        });
    }

    public function testKasirTidakBisaMasukHalamanKhususPemilik(): void
    {
        BasisDataUji::dalamRollback(BasisDataUji::koneksi($this->config['db'], 'pdo'), function (): void {
            $kasir = Pengguna::baru('kasir_uji', 'passwordKasir', 'kasir');
            $kasir->simpanBaru();
            $sesi = $kasir->dataSesi();

            $ditolak = [
                [PenggunaController::class, 'GET', 'index', []],
                [LayananController::class, 'GET', 'create', []],
                [PelangganController::class, 'POST', 'delete', [8]],
            ];
            foreach ($ditolak as [$kelas, $method, $aksi, $param]) {
                $e = $this->assertThrows(AppException::class, fn () => $this->controller($kelas, $method, [], [], $sesi)->jalankan($aksi, $param));
                $this->assertSame(403, $e->statusHttp(), "{$kelas}::{$aksi} harus 403 untuk kasir");
            }

            $html = $this->tangkap(fn () => $this->controller(AntarJemputController::class, 'GET', [], [], $sesi)->jalankan('index'));
            $this->assertTrue(str_contains($html, 'Antar Jemput') && !str_contains($html, '/pengguna"'), 'Kasir bisa kerja operasional, menu Pengguna tidak tampil');
        });
    }

    public function testPemilikMenambahDanMenonaktifkanKasir(): void
    {
        BasisDataUji::dalamRollback(BasisDataUji::koneksi($this->config['db'], 'pdo'), function (): void {
            $data = ['username' => 'kasir_baru', 'peran' => 'kasir', 'password' => 'rahasiaKasir', 'konfirmasi_password' => 'rahasiaBeda'];
            $this->controller(PenggunaController::class, 'POST', [], $data)->jalankan('store');
            $this->assertTrue(isset($this->session->ambilFlash('errors')['konfirmasi_password']));
            $this->assertTrue(!isset($this->session->ambilFlash('old')['password']), 'Password tidak disimpan di old input');
            $this->session->ambilFlash('gagal');

            $c = $this->controller(PenggunaController::class, 'POST', [], ['konfirmasi_password' => 'rahasiaKasir'] + $data);
            $c->jalankan('store');
            $this->assertSame('/pengguna', $c->redirectTerakhir());
            $this->session->ambilFlash('sukses');
            $kasir = Pengguna::cariUsername('kasir_baru');
            $this->assertTrue($kasir !== null && $kasir->isAktif() && $kasir->cocokkanPassword('rahasiaKasir'));

            $this->controller(PenggunaController::class, 'POST')->jalankan('status', [$kasir->getId()]);
            $this->session->ambilFlash('sukses');
            $this->assertTrue(!Pengguna::cariUsername('kasir_baru')->isAktif());

            $c = $this->controller(DashboardController::class, 'GET', [], [], $kasir->dataSesi());
            $c->jalankan('index');
            $this->assertSame('/login', $c->redirectTerakhir(), 'Sesi kasir nonaktif langsung berakhir');
            $this->assertTrue(str_contains((string) $this->session->ambilFlash('gagal'), 'dinonaktifkan'));

            $this->session->hapus('login_terkunci_sampai');
            $c = $this->controller(AuthController::class, 'POST', [], ['username' => 'kasir_baru', 'password' => 'rahasiaKasir']);
            $c->jalankan('login');
            $this->assertTrue(str_contains((string) $this->session->ambilFlash('gagal'), 'dinonaktifkan'), 'Akun nonaktif tidak bisa login');

            $this->controller(PenggunaController::class, 'POST')->jalankan('status', [1]);
            $this->assertTrue(str_contains((string) $this->session->ambilFlash('gagal'), 'akun sendiri'));
            $this->assertThrows(ValidationException::class, fn () => Pengguna::temukan(1)->ubahPeran('kasir'));
        });
    }

    private function bersihkanFlash(): void
    {
        foreach (['errors', 'old', 'gagal', 'sukses'] as $kunci) {
            $this->session->ambilFlash($kunci);
        }
    }

    private function bayar(int $idOrder, string $metode, string $jumlah): void
    {
        $this->controller(PembayaranController::class, 'POST', [], ['metode_pembayaran' => $metode, 'jumlah_bayar' => $jumlah])
            ->jalankan('store', [$idOrder]);
    }

    private function controller(string $kelas, string $method, array $get = [], array $post = [], ?array $akun = null): Controller
    {
        $this->session->start();
        $this->session->set('pengguna', $akun ?? ['id' => 1, 'username' => 'samsudin', 'peran' => 'pemilik']);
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
