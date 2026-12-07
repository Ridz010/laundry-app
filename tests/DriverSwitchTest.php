<?php

declare(strict_types=1);

namespace Tests;

use App\Database\DatabaseInterface;
use App\Database\MysqliConnection;
use App\Database\PdoConnection;
use App\Exceptions\DatabaseException;
use App\Models\OrderCucian;
use App\Models\Pelanggan;
use Tests\Support\BasisDataUji;

final class DriverSwitchTest extends TestCase
{

    public function __construct(private readonly array $config)
    {
    }

    public function testCrudPelangganDiAtasPdo(): void
    {
        $db = BasisDataUji::koneksi($this->config['db'], 'pdo');
        $this->assertTrue($db instanceof PdoConnection);
        $this->ujiCrud($db);
    }

    public function testCrudPelangganDiAtasMysqli(): void
    {
        $db = BasisDataUji::koneksi($this->config['db'], 'mysqli');
        $this->assertTrue($db instanceof MysqliConnection);
        $this->ujiCrud($db);
    }

    private function ujiCrud(DatabaseInterface $db): void
    {
        BasisDataUji::dalamRollback($db, function (): void {

            $baru = Pelanggan::buat('Pelanggan Uji', '081299990000', 'Lokasi Uji 123');
            $baru->simpan();
            $id = (int) $baru->getId();
            $this->assertTrue($id > 0, 'Insert harus menghasilkan id');

            $this->assertSame('Pelanggan Uji', Pelanggan::temukan($id)->getNama());
            $this->assertSame('Lokasi Uji 123', Pelanggan::temukan($id)->getLokasi());
            $this->assertSame($id, Pelanggan::cari('Lokasi Uji 123')[0]->getId());
            $hasil = array_map(static fn (Pelanggan $p): string => $p->getNama(), Pelanggan::cari('99990000'));
            $this->assertSame(['Pelanggan Uji'], $hasil);

            $baru->setNama('Pelanggan Uji Diubah');
            $baru->setLokasi(null);
            $baru->simpan();
            $this->assertSame('Pelanggan Uji Diubah', Pelanggan::temukan($id)->getNama());
            $this->assertSame(null, Pelanggan::temukan($id)->getLokasi());

            $baru->hapus();
            $this->assertSame([], Pelanggan::cari('99990000'));

            $e = $this->assertThrows(DatabaseException::class, fn () => Pelanggan::temukan(8)->hapus());
            $this->assertTrue($e->isForeignKeyViolation(), 'Kode error harus 1451');

            $this->assertSame(44000.0, OrderCucian::temukan(3)->getTotalHarga());
            $this->assertSame('Lunas', OrderCucian::temukan(3)->getStatusPembayaran());
            $this->assertSame(282000.0, OrderCucian::rekapBulanan(2026)[10]['nilai_order']);
        });
    }
}
