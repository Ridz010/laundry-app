<?php

declare(strict_types=1);

namespace App\Database;

/**
 * Kontrak koneksi basis data (Tahap C: interface + polymorphism).
 * Seluruh aplikasi hanya mengenal interface ini, sehingga MysqliConnection
 * dan PdoConnection dapat saling menggantikan tanpa mengubah Model/Controller.
 *
 * Parameter query boleh berupa:
 *  - array bernama  ['p0' => 5]  untuk placeholder :p0 (dipakai QueryBuilder), atau
 *  - list posisional [5]          untuk placeholder ?.
 * Semua kegagalan dilempar sebagai App\Exceptions\DatabaseException.
 */
interface DatabaseInterface
{
    public function connect(): void;

    /**
     * Menjalankan SELECT dan mengembalikan semua baris.
     *
     * @param array<int|string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function query(string $sql, array $params = []): array;

    /**
     * Menjalankan INSERT/UPDATE/DELETE dan mengembalikan jumlah baris terpengaruh.
     *
     * @param array<int|string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int;

    public function lastInsertId(): int;

    public function beginTransaction(): void;

    public function commit(): void;

    public function rollback(): void;
}
