<?php

declare(strict_types=1);

namespace Tests;

use App\Exceptions\ValidationException;
use App\Models\DetailOrder;
use App\Models\Layanan;
use App\Models\OrderCucian;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Validation\Validator;
use DateTimeImmutable;

final class DomainTest extends TestCase
{
    public function testPelangganDibuatLewatStaticBuat(): void
    {
        $p = Pelanggan::buat('  Alif ', '0812-3456 789');
        $this->assertSame('Alif', $p->getNama());
        $this->assertSame('08123456789', $p->getNoHp());
        $this->assertSame(null, $p->getId());
    }

    public function testLokasiPelangganOpsionalDanTervalidasi(): void
    {
        $p = Pelanggan::buat('Contoh', null, '  Kilo 15, Balikpapan  ');
        $this->assertSame('Kilo 15, Balikpapan', $p->getLokasi());
        $p->setLokasi('  ');
        $this->assertSame(null, $p->getLokasi());
        $this->assertSame(null, Pelanggan::buat('Contoh')->getLokasi());
        $this->assertThrows(ValidationException::class, fn () => $p->setLokasi(str_repeat('a', 256)));
        $this->assertThrows(ValidationException::class, fn () => Validator::make(['nama_pelanggan' => 'Contoh', 'lokasi' => str_repeat('a', 256)], Pelanggan::rules())->validasi());
    }

    public function testAkunDemoMemverifikasiPassword(): void
    {
        $p = \App\Models\Pengguna::baru('demo', 'fitrah123', 'pemilik');
        $this->assertTrue($p->cocokkanPassword('fitrah123'));
        $this->assertTrue(!$p->cocokkanPassword('salah123'));
    }

    public function testPasswordSeedDihashSaatLoginPertama(): void
    {
        $db = new \Tests\Support\FakeDatabase();
        \App\Core\Model::setConnection($db);
        $p = new \App\Models\Pengguna('samsudin', 'fitrah123', 'pemilik', 1);
        $this->assertTrue(!$p->cocokkanPassword('salah123'));
        $this->assertSame('', $db->sqlTerakhir);
        $this->assertTrue($p->cocokkanPassword('fitrah123'));
        $this->assertTrue(str_starts_with($db->sqlTerakhir, 'UPDATE pengguna SET password_hash'));
        $hash = array_values(array_filter($db->paramTerakhir, fn ($v) => is_string($v) && password_verify('fitrah123', $v)));
        $this->assertSame(1, count($hash));
        $db->sqlTerakhir = '';
        $this->assertTrue($p->cocokkanPassword('fitrah123'));
        $this->assertSame('', $db->sqlTerakhir);
    }

    public function testPasswordPolosSelainSeedDitolak(): void
    {
        $p = new \App\Models\Pengguna('kasir01', 'fitrah123', 'kasir', 2);
        $this->assertTrue(!$p->cocokkanPassword('fitrah123'));
    }

    public function testNamaPelangganKosongDitolak(): void
    {
        $e = $this->assertThrows(ValidationException::class, fn () => Pelanggan::buat('   '));
        $this->assertTrue(isset($e->errors()['nama_pelanggan']));
        $this->assertThrows(ValidationException::class, fn () => Pelanggan::buat('Nabila', 'abc'));
    }

    public function testTarifNegatifDitolak(): void
    {
        $this->assertThrows(ValidationException::class, fn () => new Layanan('Cuci Lipat', 'Reguler', 'kg', -1));
        $l = new Layanan('Jas', '', 'pcs', 7000);
        $this->assertSame(null, $l->getVarian(), 'Varian kosong disimpan sebagai NULL');
        $this->assertSame('Jas', $l->getLabel());
    }

    public function testPembulatanKeBawahKelipatanSeribu(): void
    {
        $this->assertSame(44000.0, OrderCucian::bulatkan(3.7 * 12000));
        $this->assertSame(36000.0, OrderCucian::bulatkan(4.6 * 8000));
        $this->assertSame(36000.0, OrderCucian::bulatkan(35999.999999), 'Galat float tidak boleh menurunkan nilai');
        $this->assertSame(0.0, OrderCucian::bulatkan(800));
    }

    public function testDataLaporanTotal282Ribu(): void
    {

        $data = [[2.5, 8000, 20000], [6, 8000, 48000], [3.7, 12000, 44000], [4.6, 8000, 36000], [2.8, 8000, 22000],
            [1.6, 8000, 12000], [5, 8000, 40000], [4, 8000, 32000], [3.5, 8000, 28000]];
        $total = 0.0;
        foreach ($data as [$jumlah, $harga, $subtotal]) {
            $d = new DetailOrder(1, $jumlah, $harga);
            $this->assertSame((float) $subtotal, $d->getSubtotal(), "Subtotal {$jumlah} x {$harga}");
            $total += $d->getSubtotal();
        }
        $this->assertSame(282000.0, $total);
    }

    public function testJumlahDetailHarusPositif(): void
    {
        $this->assertThrows(ValidationException::class, fn () => new DetailOrder(1, 0, 8000));
        $this->assertThrows(ValidationException::class, fn () => new DetailOrder(1, 2, -5));
    }

    public function testDetailMenyalinTarifLayanan(): void
    {
        $layanan = new Layanan('Cuci Lipat', 'Express', 'kg', 12000, 2);
        $detail = DetailOrder::dariLayanan($layanan, 3.7);
        $layanan->setTarif(15000);
        $this->assertSame(12000.0, $detail->getHargaSatuan(), 'Ubah tarif tidak mengubah detail yang sudah dibuat');
    }

    public function testOrderMenjumlahkanTotalDanMenolakLayananGanda(): void
    {
        $order = new OrderCucian(1, new DateTimeImmutable('2026-10-16'));
        $order->tambahDetail(new DetailOrder(1, 2.5, 8000));
        $order->tambahDetail(new DetailOrder(14, 1, 12000));
        $this->assertSame(32000.0, $order->getTotalHarga());
        $this->assertThrows(ValidationException::class, fn () => $order->tambahDetail(new DetailOrder(1, 1, 8000)));
    }

    public function testStatusCucianHanyaMajuDanDiambilMengisiWaktuAmbil(): void
    {
        $order = new OrderCucian(1, new DateTimeImmutable('2026-10-16'));
        $this->assertSame(OrderCucian::STATUS_DITERIMA, $order->getStatusCucian());
        $order->ubahStatusCucian(OrderCucian::STATUS_DIPROSES);
        $this->assertThrows(ValidationException::class, fn () => $order->ubahStatusCucian(OrderCucian::STATUS_DITERIMA));

        $order->ubahStatusCucian(OrderCucian::STATUS_DIAMBIL, new DateTimeImmutable('2026-10-16 15:30'));
        $this->assertSame('2026-10-16 15:30', $order->getWaktuAmbil()?->format('Y-m-d H:i'));
        $this->assertSame([], $order->statusBerikutnya());
    }

    public function testWaktuAmbilSebelumTanggalMasukDitolak(): void
    {
        $order = new OrderCucian(1, new DateTimeImmutable('2026-10-16'));
        $this->assertThrows(ValidationException::class, fn () => $order->setWaktuAmbil(new DateTimeImmutable('2026-10-15 23:59')));
        $this->assertThrows(ValidationException::class, fn () => $order->setEstimasiSelesai(new DateTimeImmutable('2026-10-01')));
    }

    public function testStatusPembayaranDihitungDariTotalDibayar(): void
    {
        $this->assertSame('Belum Bayar', OrderCucian::statusPembayaranDari(0, 44000));
        $this->assertSame('DP', OrderCucian::statusPembayaranDari(20000, 44000));
        $this->assertSame('Lunas', OrderCucian::statusPembayaranDari(44000, 44000));
    }

    public function testPembayaranHarusPositifDanMetodeDikenal(): void
    {
        $this->assertThrows(ValidationException::class, fn () => new Pembayaran(1, 'Tunai', 0));
        $this->assertThrows(ValidationException::class, fn () => new Pembayaran(1, 'Cek', 1000));
        $this->assertSame('QRIS', (new Pembayaran(1, 'QRIS', 1000))->getMetode());
    }

    public function testValidatorAngkaIndonesiaDanError(): void
    {
        $data = Validator::make(['jumlah' => '2,5', 'id_layanan' => '3'], DetailOrder::rules())->validasi();
        $this->assertSame('2.5', $data['jumlah']);

        $v = Validator::make(['jumlah' => '0', 'id_layanan' => ''], DetailOrder::rules());
        $this->assertTrue($v->gagal());
        $this->assertSame(['id_layanan', 'jumlah'], array_keys($v->errors()));

        $v = Validator::make(['estimasi_selesai' => '2026-13-40T09:00'], OrderCucian::rules());
        $this->assertTrue($v->gagal(), 'Tanggal tidak valid harus ditolak');
    }
}
