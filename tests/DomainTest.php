<?php

declare(strict_types=1);

namespace Tests;

use App\Exceptions\ValidationException;
use App\Models\AntarJemput;
use App\Models\DetailOrder;
use App\Models\Layanan;
use App\Models\OrderCucian;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengguna;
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

    public function testPasswordSeedKasirJugaDihashSaatLoginPertama(): void
    {
        $db = new \Tests\Support\FakeDatabase();
        \App\Core\Model::setConnection($db);
        $p = new Pengguna('kasir01', 'kasir123', 'kasir', 2);
        $this->assertTrue(!$p->cocokkanPassword('fitrah123'));
        $this->assertTrue(!$p->cocokkanPassword(''));
        $this->assertSame('', $db->sqlTerakhir, 'Password salah tidak mengubah database');
        $this->assertTrue($p->cocokkanPassword('kasir123'));
        $this->assertTrue(str_starts_with($db->sqlTerakhir, 'UPDATE pengguna SET password_hash'));
    }

    public function testHashTidakBisaDipakaiSebagaiPassword(): void
    {
        $hash = password_hash('rahasiaKasir', PASSWORD_DEFAULT);
        $p = new Pengguna('kasir02', $hash, 'kasir', 3);
        $this->assertTrue(!$p->cocokkanPassword($hash));
        $this->assertTrue($p->cocokkanPassword('rahasiaKasir'));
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

    public function testPermintaanPelangganHarusDikonfirmasiSebelumBerangkat(): void
    {
        $besok = new DateTimeImmutable('tomorrow 09:00');
        $jemput = AntarJemput::permintaanPelanggan(1, '  Kilo 15, pagar hijau ', $besok, ' ');
        $this->assertSame('Kilo 15, pagar hijau', $jemput->getAlamat());
        $this->assertSame(null, $jemput->getCatatan());
        $this->assertSame('Menunggu', $jemput->getStatus());
        $this->assertSame('Pelanggan', $jemput->getSumber());
        $this->assertThrows(ValidationException::class, fn () => $jemput->berangkat('Andi'));

        $jemput->jadwalkan($besok->setTime(10, 0), null);
        $this->assertSame('Dijadwalkan', $jemput->getStatus());
        $e = $this->assertThrows(ValidationException::class, fn () => $jemput->berangkat());
        $this->assertTrue(isset($e->errors()['kurir']), 'Kurir wajib sebelum berangkat');

        $jemput->berangkat('Andi');
        $this->assertSame('Dalam Perjalanan', $jemput->getStatus());
        $this->assertTrue($jemput->bisaDijadikanOrder());
        $this->assertThrows(ValidationException::class, fn () => $jemput->selesaikanAntar());

        $jemput->jadwalkan($besok->setTime(15, 0), 'Andi');
        $this->assertSame('Dijadwalkan', $jemput->getStatus(), 'Pelanggan tidak di tempat bisa dijadwalkan ulang');
    }

    public function testJemputSelesaiHanyaLewatOrderPelangganYangSama(): void
    {
        $jemput = AntarJemput::jemput(1, 'Kilo 15', new DateTimeImmutable('tomorrow 09:00'), 'Andi');
        $this->assertSame('Dijadwalkan', $jemput->getStatus(), 'Jemput dari petugas langsung terjadwal');
        $this->assertTrue(!$jemput->bisaDijadikanOrder(), 'Order dibuat setelah kurir berangkat');

        $jemput->berangkat();
        $e = $this->assertThrows(ValidationException::class, fn () => $jemput->hubungkanOrder(new OrderCucian(2)));
        $this->assertTrue(isset($e->errors()['id_pelanggan']));

        $jemput->hubungkanOrder(new OrderCucian(1));
        $this->assertSame('Selesai', $jemput->getStatus());
        $this->assertTrue($jemput->getWaktuSelesai() !== null);
        $this->assertThrows(ValidationException::class, fn () => $jemput->batalkan('Terlambat'));
    }

    public function testAntarMenungguCucianSelesai(): void
    {
        $order = new OrderCucian(1);
        $this->assertThrows(ValidationException::class, fn () => AntarJemput::antar($order, 'Kilo 15', new DateTimeImmutable('tomorrow 09:00')));

        $id = new \ReflectionProperty(OrderCucian::class, 'id');
        $id->setValue($order, 5);
        $antar = AntarJemput::antar($order, 'Kilo 15', new DateTimeImmutable('tomorrow 09:00'), 'Andi');
        $this->assertSame(5, $antar->getIdOrder());

        $this->assertThrows(ValidationException::class, fn () => $antar->berangkat(null, $order));
        $order->ubahStatusCucian('Selesai');
        $antar->berangkat(null, $order);
        $antar->selesaikanAntar();
        $this->assertSame('Selesai', $antar->getStatus());

        $order->ubahStatusCucian('Diambil');
        $this->assertThrows(ValidationException::class, fn () => AntarJemput::antar($order, 'Kilo 15', new DateTimeImmutable('tomorrow 09:00')));
    }

    public function testJemputDitolakJikaDataTidakLengkap(): void
    {
        $besok = new DateTimeImmutable('tomorrow 09:00');
        $this->assertThrows(ValidationException::class, fn () => AntarJemput::jemput(1, '   ', $besok));
        $this->assertThrows(ValidationException::class, fn () => AntarJemput::jemput(1, str_repeat('a', 256), $besok));
        $this->assertThrows(ValidationException::class, fn () => AntarJemput::jemput(0, 'Kilo 15', $besok));
        $this->assertThrows(ValidationException::class, fn () => AntarJemput::jemput(1, 'Kilo 15', new DateTimeImmutable('yesterday')));
        $this->assertThrows(ValidationException::class, fn () => AntarJemput::jemput(1, 'Kilo 15', $besok, str_repeat('a', 101)));
    }

    public function testBatalWajibAlasan(): void
    {
        $jemput = AntarJemput::permintaanPelanggan(1, 'Kilo 15', new DateTimeImmutable('tomorrow 09:00'));
        $e = $this->assertThrows(ValidationException::class, fn () => $jemput->batalkan('  '));
        $this->assertTrue(isset($e->errors()['alasan_batal']));

        $jemput->batalkan('Pelanggan antar sendiri ke toko');
        $this->assertSame('Batal', $jemput->getStatus());
        $this->assertSame('Pelanggan antar sendiri ke toko', $jemput->getAlasanBatal());
        $this->assertThrows(ValidationException::class, fn () => $jemput->jadwalkan(new DateTimeImmutable('tomorrow 10:00'), 'Andi'));
    }

    public function testHakAksesPerPeran(): void
    {
        $this->assertTrue(Pengguna::boleh('pemilik', Pengguna::HAK_KELOLA_PENGGUNA));
        $this->assertTrue(!Pengguna::boleh('kasir', Pengguna::HAK_KELOLA_PENGGUNA));
        $this->assertTrue(!Pengguna::boleh('kasir', Pengguna::HAK_KELOLA_LAYANAN));
        $this->assertTrue(!Pengguna::boleh('kasir', Pengguna::HAK_HAPUS_PELANGGAN));
        $this->assertTrue(!Pengguna::boleh(null, Pengguna::HAK_KELOLA_LAYANAN));
        $this->assertTrue(!Pengguna::boleh('pemilik', 'hak_tidak_dikenal'));
        $this->assertThrows(ValidationException::class, fn () => Pengguna::baru('kasir02', 'pendek', 'kasir'));
        $this->assertThrows(ValidationException::class, fn () => Pengguna::baru('kasir02', 'cukupPanjang', 'kurir'));
    }

    public function testTautanWhatsappMemakaiKodeNegara(): void
    {
        $this->assertSame('https://wa.me/6281234567890', tautan_wa('0812-3456-7890'));
        $this->assertSame('https://wa.me/6281234567890?text=Halo%20kak', tautan_wa('+62 812 3456 7890', 'Halo kak'));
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
