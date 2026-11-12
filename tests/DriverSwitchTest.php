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

/**
 * Tahap E dan F: modul CRUD Pelanggan yang SAMA dijalankan di atas MySQLi dan PDO.
 * Membutuhkan database laundry_fitrah berisi seed.sql; dilewati bila MySQL tidak tersedia.
 */
final class DriverSwitchTest extends TestCase
{
    /** @param array<string, mixed> $config */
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

    /** Kode uji tidak tahu driver apa yang dipakai: hanya DatabaseInterface (polymorphism). */
    private function ujiCrud(DatabaseInterface $db): void
    {
        BasisDataUji::dalamRollback($db, function (): void {
            // Create
            $baru = Pelanggan::buat('Pelanggan Uji', '081299990000');
            $baru->simpan();
            $id = (int) $baru->getId();
            $this->assertTrue($id > 0, 'Insert harus menghasilkan id');

            // Read + cari
            $this->assertSame('Pelanggan Uji', Pelanggan::temukan($id)->getNama());
            $hasil = array_map(static fn (Pelanggan $p): string => $p->getNama(), Pelanggan::cari('99990000'));
            $this->assertSame(['Pelanggan Uji'], $hasil);

            // Update
            $baru->setNama('Pelanggan Uji Diubah');
            $baru->simpan();
            $this->assertSame('Pelanggan Uji Diubah', Pelanggan::temukan($id)->getNama());

            // Delete (belum punya order, jadi boleh)
            $baru->hapus();
            $this->assertSame([], Pelanggan::cari('99990000'));

            // Delete pelanggan yang punya order ditolak FK RESTRICT
            $e = $this->assertThrows(DatabaseException::class, fn () => Pelanggan::temukan(8)->hapus());
            $this->assertTrue($e->isForeignKeyViolation(), 'Kode error harus 1451');

            // Data seed laporan
            $this->assertSame(44000.0, OrderCucian::temukan(3)->getTotalHarga());
            $this->assertSame('Lunas', OrderCucian::temukan(3)->getStatusPembayaran());
            $this->assertSame(282000.0, OrderCucian::rekapBulanan(2026)[10]['nilai_order']);
        });
    }
}
