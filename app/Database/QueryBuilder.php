<?php

declare(strict_types=1);

namespace App\Database;

use App\Exceptions\DatabaseException;

/**
 * Query builder dengan method chaining (Tahap G), bekerja di atas DatabaseInterface.
 *
 * Aturan keamanan:
 *  1. NILAI selalu lewat parameter binding bernama (:p0, :p1, ...), tidak pernah
 *     disisipkan ke string SQL.
 *  2. NAMA tabel/kolom/alias divalidasi dengan regex whitelist sebelum dipakai.
 *  3. selectRaw() hanya untuk ekspresi agregat yang ditulis di kode (bukan input
 *     pengguna) dan tetap dibatasi karakter yang diizinkan.
 *  4. update()/delete() tanpa where() ditolak agar tidak mengubah seluruh tabel.
 * Catatan: kondisi digabung berurutan tanpa tanda kurung, jadi jangan mencampur
 * orWhere() dengan where() lain (AND lebih kuat daripada OR di SQL).
 * Setiap pelanggaran melempar DatabaseException.
 *
 * Contoh:
 *   $qb->table('order_cucian', 'o')
 *      ->select('o.id_order', 'p.nama_pelanggan')
 *      ->join('pelanggan p', 'p.id_pelanggan', '=', 'o.id_pelanggan')
 *      ->where('o.total_harga', '>', 30000)
 *      ->orderBy('o.total_harga', 'DESC')
 *      ->get();
 */
final class QueryBuilder
{
    private const POLA_IDENTIFIER = '/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/';
    private const POLA_KOLOM_SELECT = '/^(\*|[A-Za-z_][A-Za-z0-9_]*\.\*|[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?)(\s+AS\s+[A-Za-z_][A-Za-z0-9_]*)?$/i';
    private const POLA_TABEL = '/^[A-Za-z_][A-Za-z0-9_]*(\s+(AS\s+)?[A-Za-z_][A-Za-z0-9_]*)?$/i';
    private const POLA_RAW = '/^[A-Za-z0-9_.*,()\s+\-]+$/';
    private const OPERATOR_WHERE = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE', 'IN', 'IS NULL', 'IS NOT NULL'];
    private const OPERATOR_JOIN = ['=', '<>', '<', '<=', '>', '>='];

    private string $tabel = '';
    /** @var list<string> */
    private array $kolom = [];
    /** @var list<string> */
    private array $joins = [];
    /** @var list<array{0: string, 1: string}> pasangan [AND|OR, potongan SQL] */
    private array $wheres = [];
    /** @var list<string> */
    private array $groups = [];
    /** @var list<string> */
    private array $orders = [];
    private ?int $batas = null;
    private ?int $mulai = null;
    private bool $kunciBaris = false;
    /** @var array<string, mixed> */
    private array $bindings = [];
    private int $penghitung = 0;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function table(string $tabel, ?string $alias = null): self
    {
        $this->tabel = $this->validasi($tabel, self::POLA_IDENTIFIER, 'tabel')
            . ($alias !== null ? ' ' . $this->validasi($alias, self::POLA_IDENTIFIER, 'alias') : '');

        return $this;
    }

    public function select(string ...$kolom): self
    {
        foreach ($kolom as $k) {
            $this->kolom[] = $this->validasi(trim($k), self::POLA_KOLOM_SELECT, 'kolom');
        }

        return $this;
    }

    /** Ekspresi agregat dari kode, mis. 'COALESCE(SUM(b.jumlah_bayar), 0) AS total_dibayar'. */
    public function selectRaw(string $ekspresi): self
    {
        if (!preg_match(self::POLA_RAW, $ekspresi) || str_contains($ekspresi, '--')) {
            throw new DatabaseException("Ekspresi select tidak diizinkan: {$ekspresi}");
        }
        $this->kolom[] = $ekspresi;

        return $this;
    }

    public function where(string $kolom, string $operator, mixed $nilai = null): self
    {
        return $this->tambahWhere('AND', $kolom, $operator, $nilai);
    }

    public function orWhere(string $kolom, string $operator, mixed $nilai = null): self
    {
        return $this->tambahWhere('OR', $kolom, $operator, $nilai);
    }

    public function join(string $tabel, string $kiri, string $operator, string $kanan): self
    {
        return $this->tambahJoin('INNER JOIN', $tabel, $kiri, $operator, $kanan);
    }

    public function leftJoin(string $tabel, string $kiri, string $operator, string $kanan): self
    {
        return $this->tambahJoin('LEFT JOIN', $tabel, $kiri, $operator, $kanan);
    }

    public function groupBy(string ...$kolom): self
    {
        foreach ($kolom as $k) {
            $this->groups[] = $this->validasi($k, self::POLA_IDENTIFIER, 'kolom group by');
        }

        return $this;
    }

    public function orderBy(string $kolom, string $arah = 'ASC'): self
    {
        $arah = strtoupper($arah);
        if (!in_array($arah, ['ASC', 'DESC'], true)) {
            throw new DatabaseException("Arah urutan tidak valid: {$arah}");
        }
        $this->orders[] = $this->validasi($kolom, self::POLA_IDENTIFIER, 'kolom order by') . ' ' . $arah;

        return $this;
    }

    public function limit(int $batas, ?int $mulai = null): self
    {
        if ($batas < 1 || ($mulai !== null && $mulai < 0)) {
            throw new DatabaseException('Nilai LIMIT/OFFSET tidak valid.');
        }
        $this->batas = $batas;
        $this->mulai = $mulai;

        return $this;
    }

    /** SELECT ... FOR UPDATE: mengunci baris sampai transaksi selesai. */
    public function lockForUpdate(): self
    {
        $this->kunciBaris = true;

        return $this;
    }

    /** @return list<array<string, mixed>> */
    public function get(): array
    {
        return $this->db->query($this->toSql(), $this->bindings);
    }

    /** @return array<string, mixed>|null */
    public function first(): ?array
    {
        $this->batas = 1;

        return $this->get()[0] ?? null;
    }

    public function count(): int
    {
        $sql = 'SELECT COUNT(*) AS agregat FROM ' . $this->tabel . $this->sqlJoinWhere();

        return (int) ($this->db->query($sql, $this->bindings)[0]['agregat'] ?? 0);
    }

    public function sum(string $kolom): float
    {
        $kolom = $this->validasi($kolom, self::POLA_IDENTIFIER, 'kolom');
        $sql = "SELECT COALESCE(SUM({$kolom}), 0) AS agregat FROM " . $this->tabel . $this->sqlJoinWhere();

        return (float) ($this->db->query($sql, $this->bindings)[0]['agregat'] ?? 0);
    }

    /**
     * @param array<string, mixed> $data kolom => nilai
     * @return int id baris baru (AUTO_INCREMENT), 0 bila tabel tanpa auto increment
     */
    public function insert(array $data): int
    {
        if ($data === []) {
            throw new DatabaseException('Data insert kosong.');
        }
        $kolom = [];
        $placeholder = [];
        foreach ($data as $k => $v) {
            $kolom[] = $this->validasi($k, self::POLA_IDENTIFIER, 'kolom');
            $placeholder[] = $this->ikat($v);
        }
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $this->tabel, implode(', ', $kolom), implode(', ', $placeholder));
        $this->db->execute($sql, $this->bindings);

        return $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(array $data): int
    {
        if ($data === [] || $this->wheres === []) {
            throw new DatabaseException('UPDATE wajib memiliki data dan kondisi WHERE.');
        }
        $set = [];
        foreach ($data as $k => $v) {
            $set[] = $this->validasi($k, self::POLA_IDENTIFIER, 'kolom') . ' = ' . $this->ikat($v);
        }

        return $this->db->execute('UPDATE ' . $this->tabel . ' SET ' . implode(', ', $set) . $this->sqlWhere(), $this->bindings);
    }

    public function delete(): int
    {
        if ($this->wheres === []) {
            throw new DatabaseException('DELETE wajib memiliki kondisi WHERE.');
        }

        return $this->db->execute('DELETE FROM ' . $this->tabel . $this->sqlWhere(), $this->bindings);
    }

    /** SQL SELECT hasil susunan builder (dipakai get() dan pengujian). */
    public function toSql(): string
    {
        if ($this->tabel === '') {
            throw new DatabaseException('Tabel belum ditentukan, panggil table() lebih dulu.');
        }
        $sql = 'SELECT ' . ($this->kolom === [] ? '*' : implode(', ', $this->kolom))
            . ' FROM ' . $this->tabel
            . $this->sqlJoinWhere();

        if ($this->groups !== []) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groups);
        }
        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }
        if ($this->batas !== null) {
            $sql .= ' LIMIT ' . $this->batas . ($this->mulai !== null ? ' OFFSET ' . $this->mulai : '');
        }
        if ($this->kunciBaris) {
            $sql .= ' FOR UPDATE';
        }

        return $sql;
    }

    /** @return array<string, mixed> */
    public function getBindings(): array
    {
        return $this->bindings;
    }

    private function tambahWhere(string $boolean, string $kolom, string $operator, mixed $nilai): self
    {
        $kolom = $this->validasi($kolom, self::POLA_IDENTIFIER, 'kolom');
        $operator = strtoupper(trim($operator));
        if (!in_array($operator, self::OPERATOR_WHERE, true)) {
            throw new DatabaseException("Operator tidak diizinkan: {$operator}");
        }

        $potongan = match ($operator) {
            'IS NULL', 'IS NOT NULL' => "{$kolom} {$operator}",
            'IN' => $this->potonganIn($kolom, $nilai),
            default => "{$kolom} {$operator} " . $this->ikat($nilai),
        };
        $this->wheres[] = [$boolean, $potongan];

        return $this;
    }

    private function potonganIn(string $kolom, mixed $nilai): string
    {
        if (!is_array($nilai) || $nilai === []) {
            throw new DatabaseException('Operator IN membutuhkan array yang tidak kosong.');
        }

        return $kolom . ' IN (' . implode(', ', array_map(fn ($v) => $this->ikat($v), $nilai)) . ')';
    }

    private function tambahJoin(string $jenis, string $tabel, string $kiri, string $operator, string $kanan): self
    {
        if (!in_array($operator, self::OPERATOR_JOIN, true)) {
            throw new DatabaseException("Operator join tidak diizinkan: {$operator}");
        }
        $this->joins[] = sprintf(
            '%s %s ON %s %s %s',
            $jenis,
            $this->validasi($tabel, self::POLA_TABEL, 'tabel join'),
            $this->validasi($kiri, self::POLA_IDENTIFIER, 'kolom join'),
            $operator,
            $this->validasi($kanan, self::POLA_IDENTIFIER, 'kolom join'),
        );

        return $this;
    }

    private function sqlJoinWhere(): string
    {
        return ($this->joins === [] ? '' : ' ' . implode(' ', $this->joins)) . $this->sqlWhere();
    }

    private function sqlWhere(): string
    {
        if ($this->wheres === []) {
            return '';
        }
        $sql = '';
        foreach ($this->wheres as $i => [$boolean, $potongan]) {
            $sql .= ($i === 0 ? '' : " {$boolean} ") . $potongan;
        }

        return ' WHERE ' . $sql;
    }

    /** Menyimpan nilai sebagai binding dan mengembalikan placeholder-nya. */
    private function ikat(mixed $nilai): string
    {
        $nama = 'p' . $this->penghitung++;
        $this->bindings[$nama] = $nilai;

        return ':' . $nama;
    }

    private function validasi(string $nama, string $pola, string $jenis): string
    {
        if (!preg_match($pola, $nama)) {
            throw new DatabaseException("Nama {$jenis} tidak valid: {$nama}");
        }

        return $nama;
    }
}
