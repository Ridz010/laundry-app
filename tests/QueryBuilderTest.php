<?php

declare(strict_types=1);

namespace Tests;

use App\Database\MysqliConnection;
use App\Database\QueryBuilder;
use App\Exceptions\DatabaseException;
use Tests\Support\FakeDatabase;

/** Tahap G: memeriksa SQL yang dihasilkan QueryBuilder dan binding-nya. */
final class QueryBuilderTest extends TestCase
{
    private function qb(?FakeDatabase $db = null): QueryBuilder
    {
        return new QueryBuilder($db ?? new FakeDatabase());
    }

    public function testSelectWhereOrderLimit(): void
    {
        $q = $this->qb()->table('order_cucian')
            ->select('id_order', 'total_harga')
            ->where('total_harga', '>', 30000)
            ->orderBy('total_harga', 'desc')
            ->limit(5);

        $this->assertSame(
            'SELECT id_order, total_harga FROM order_cucian WHERE total_harga > :p0 ORDER BY total_harga DESC LIMIT 5',
            $q->toSql(),
        );
        $this->assertSame(['p0' => 30000], $q->getBindings());
    }

    public function testOrWhereLikeDanIsNull(): void
    {
        $q = $this->qb()->table('pelanggan')
            ->where('nama_pelanggan', 'like', '%ali%')
            ->orWhere('no_hp', 'LIKE', '%08%');

        $this->assertSame('SELECT * FROM pelanggan WHERE nama_pelanggan LIKE :p0 OR no_hp LIKE :p1', $q->toSql());
        $this->assertSame(['p0' => '%ali%', 'p1' => '%08%'], $q->getBindings());

        $q = $this->qb()->table('order_cucian')->where('waktu_ambil', 'is null');
        $this->assertSame('SELECT * FROM order_cucian WHERE waktu_ambil IS NULL', $q->toSql());
        $this->assertSame([], $q->getBindings());
    }

    public function testJoinEmpatTabel(): void
    {
        $q = $this->qb()->table('order_cucian', 'o')
            ->select('o.id_order', 'p.nama_pelanggan', 'd.jumlah AS berat_kg')
            ->join('pelanggan p', 'p.id_pelanggan', '=', 'o.id_pelanggan')
            ->join('detail_order d', 'd.id_order', '=', 'o.id_order')
            ->join('layanan l', 'l.id_layanan', '=', 'd.id_layanan')
            ->orderBy('o.id_order');

        $this->assertSame(
            'SELECT o.id_order, p.nama_pelanggan, d.jumlah AS berat_kg FROM order_cucian o'
            . ' INNER JOIN pelanggan p ON p.id_pelanggan = o.id_pelanggan'
            . ' INNER JOIN detail_order d ON d.id_order = o.id_order'
            . ' INNER JOIN layanan l ON l.id_layanan = d.id_layanan ORDER BY o.id_order ASC',
            $q->toSql(),
        );
    }

    public function testLeftJoinGroupBySisaTagihan(): void
    {
        $q = $this->qb()->table('order_cucian', 'o')
            ->select('o.id_order')
            ->selectRaw('COALESCE(SUM(b.jumlah_bayar), 0) AS total_dibayar')
            ->leftJoin('pembayaran b', 'b.id_order', '=', 'o.id_order')
            ->where('o.status_pembayaran', '!=', 'Lunas')
            ->groupBy('o.id_order');

        $this->assertSame(
            'SELECT o.id_order, COALESCE(SUM(b.jumlah_bayar), 0) AS total_dibayar FROM order_cucian o'
            . ' LEFT JOIN pembayaran b ON b.id_order = o.id_order WHERE o.status_pembayaran != :p0 GROUP BY o.id_order',
            $q->toSql(),
        );
        $this->assertSame(['p0' => 'Lunas'], $q->getBindings());
    }

    public function testWhereIn(): void
    {
        $q = $this->qb()->table('order_cucian')->where('status_cucian', 'IN', ['Diterima', 'Diproses']);
        $this->assertSame('SELECT * FROM order_cucian WHERE status_cucian IN (:p0, :p1)', $q->toSql());
        $this->assertSame(['p0' => 'Diterima', 'p1' => 'Diproses'], $q->getBindings());
    }

    public function testInsertMemakaiBindingDanMengembalikanId(): void
    {
        $db = new FakeDatabase();
        $id = $this->qb($db)->table('pelanggan')->insert(['nama_pelanggan' => "O'Neil", 'no_hp' => null]);

        $this->assertSame(42, $id);
        $this->assertSame('INSERT INTO pelanggan (nama_pelanggan, no_hp) VALUES (:p0, :p1)', $db->sqlTerakhir);
        $this->assertSame(['p0' => "O'Neil", 'p1' => null], $db->paramTerakhir);
    }

    public function testUpdateDanDelete(): void
    {
        $db = new FakeDatabase();
        $this->qb($db)->table('layanan')->where('id_layanan', '=', 3)->update(['tarif' => 9000]);
        $this->assertSame('UPDATE layanan SET tarif = :p1 WHERE id_layanan = :p0', $db->sqlTerakhir);
        $this->assertSame(['p0' => 3, 'p1' => 9000], $db->paramTerakhir);

        $this->qb($db)->table('pelanggan')->where('id_pelanggan', '=', 10)->delete();
        $this->assertSame('DELETE FROM pelanggan WHERE id_pelanggan = :p0', $db->sqlTerakhir);
    }

    public function testCountDanSum(): void
    {
        $db = new FakeDatabase([['agregat' => '7']]);
        $this->assertSame(7, $this->qb($db)->table('order_cucian')->where('status_cucian', '!=', 'Diambil')->count());
        $this->assertSame('SELECT COUNT(*) AS agregat FROM order_cucian WHERE status_cucian != :p0', $db->sqlTerakhir);

        $this->assertSame(7.0, $this->qb($db)->table('pembayaran')->sum('jumlah_bayar'));
        $this->assertSame('SELECT COALESCE(SUM(jumlah_bayar), 0) AS agregat FROM pembayaran', $db->sqlTerakhir);
    }

    public function testFirstMenambahLimitDanLockForUpdate(): void
    {
        $db = new FakeDatabase([['id_order' => 1]]);
        $baris = $this->qb($db)->table('order_cucian')->where('id_order', '=', 1)->lockForUpdate()->first();
        $this->assertSame(['id_order' => 1], $baris);
        $this->assertSame('SELECT * FROM order_cucian WHERE id_order = :p0 LIMIT 1 FOR UPDATE', $db->sqlTerakhir);
    }

    public function testNilaiBerbahayaTetapMenjadiBinding(): void
    {
        $serangan = "x' OR '1'='1";
        $q = $this->qb()->table('pengguna')->where('username', '=', $serangan);
        $this->assertTrue(!str_contains($q->toSql(), $serangan), 'Nilai tidak boleh masuk ke SQL');
        $this->assertSame(['p0' => $serangan], $q->getBindings());
    }

    public function testIdentifierTidakValidDitolak(): void
    {
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan; DROP TABLE x'));
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->where('nama = 1 OR 1', '=', 1));
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->select('nama_pelanggan, (SELECT 1)'));
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->orderBy('nama_pelanggan', 'DESC; --'));
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->join('x', 'a.b', '= 1 OR', 'c.d'));
    }

    public function testOperatorDanRawTidakValidDitolak(): void
    {
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->where('id_pelanggan', 'OR 1=1 --', 1));
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->selectRaw("SLEEP(5) -- '"));
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->where('id_pelanggan', 'IN', []));
    }

    public function testUpdateDeleteTanpaWhereDitolak(): void
    {
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->update(['nama_pelanggan' => 'x']));
        $this->assertThrows(DatabaseException::class, fn () => $this->qb()->table('pelanggan')->delete());
    }

    public function testKonversiNamedKePosisionalUntukMysqli(): void
    {
        [$sql, $nilai] = MysqliConnection::keParameterPosisional(
            "UPDATE layanan SET tarif = :p1 WHERE id_layanan = :p0 AND satuan != ':bukan'",
            ['p0' => 3, 'p1' => 9000],
        );
        $this->assertSame("UPDATE layanan SET tarif = ? WHERE id_layanan = ? AND satuan != ':bukan'", $sql);
        $this->assertSame([9000, 3], $nilai, 'Urutan nilai mengikuti urutan placeholder di SQL');
    }
}
