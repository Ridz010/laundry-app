<?php

declare(strict_types=1);

namespace App\Database;

use App\Exceptions\DatabaseException;
use PDO;
use PDOException;
use PDOStatement;

/**
 * Implementasi DatabaseInterface dengan PDO (Tahap F).
 * - DSN utf8mb4, ERRMODE_EXCEPTION, FETCH_ASSOC, EMULATE_PREPARES=false
 *   (prepared statement asli dari server MySQL).
 * - Tanpa parameter: exec() untuk perintah dan query() untuk SELECT.
 * - Dengan parameter: prepare() + bindValue() dengan named binding (:nama).
 * Polymorphism: menggantikan MysqliConnection tanpa perubahan di Model/Controller.
 */
final class PdoConnection implements DatabaseInterface
{
    private ?PDO $pdo = null;

    /** @param array{host: string, port: int, name: string, user: string, pass: string, charset: string} $config */
    public function __construct(private readonly array $config)
    {
    }

    public function connect(): void
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $this->config['host'],
            $this->config['port'],
            $this->config['name'],
            $this->config['charset'],
        );

        try {
            $this->pdo = new PDO($dsn, $this->config['user'], $this->config['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $this->pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            throw new DatabaseException('Koneksi PDO gagal: ' . $e->getMessage(), $this->kodeMysql($e), $e);
        }
    }

    public function query(string $sql, array $params = []): array
    {
        try {
            if ($params === []) {
                return $this->koneksi()->query($sql)->fetchAll();
            }

            return $this->siapkan($sql, $params)->fetchAll();
        } catch (PDOException $e) {
            throw new DatabaseException('Query PDO gagal: ' . $e->getMessage(), $this->kodeMysql($e), $e);
        }
    }

    public function execute(string $sql, array $params = []): int
    {
        try {
            if ($params === []) {
                return (int) $this->koneksi()->exec($sql);
            }

            return $this->siapkan($sql, $params)->rowCount();
        } catch (PDOException $e) {
            throw new DatabaseException('Perintah PDO gagal: ' . $e->getMessage(), $this->kodeMysql($e), $e);
        }
    }

    public function lastInsertId(): int
    {
        return (int) $this->koneksi()->lastInsertId();
    }

    public function beginTransaction(): void
    {
        $this->bungkus(fn () => $this->koneksi()->beginTransaction());
    }

    public function commit(): void
    {
        $this->bungkus(fn () => $this->koneksi()->commit());
    }

    public function rollback(): void
    {
        $this->bungkus(fn () => $this->koneksi()->rollBack());
    }

    /** @param array<int|string, mixed> $params */
    private function siapkan(string $sql, array $params): PDOStatement
    {
        $stmt = $this->koneksi()->prepare($sql);

        foreach ($params as $kunci => $nilai) {
            // List posisional dimulai dari 1 pada PDO; named binding memakai ":nama".
            $placeholder = is_int($kunci) ? $kunci + 1 : (str_starts_with($kunci, ':') ? $kunci : ':' . $kunci);
            $stmt->bindValue($placeholder, $nilai, match (true) {
                is_int($nilai) => PDO::PARAM_INT,
                is_bool($nilai) => PDO::PARAM_BOOL,
                $nilai === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            });
        }
        $stmt->execute();

        return $stmt;
    }

    private function bungkus(callable $aksi): void
    {
        try {
            $aksi();
        } catch (PDOException $e) {
            throw new DatabaseException('Transaksi PDO gagal: ' . $e->getMessage(), $this->kodeMysql($e), $e);
        }
    }

    /** errorInfo[1] berisi kode error asli MySQL (mis. 1451). */
    private function kodeMysql(PDOException $e): int
    {
        return (int) ($e->errorInfo[1] ?? 0);
    }

    private function koneksi(): PDO
    {
        if ($this->pdo === null) {
            $this->connect();
        }

        return $this->pdo;
    }
}
