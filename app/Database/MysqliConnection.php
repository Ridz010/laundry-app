<?php

declare(strict_types=1);

namespace App\Database;

use App\Exceptions\DatabaseException;
use mysqli;
use mysqli_sql_exception;

final class MysqliConnection implements DatabaseInterface
{
    private ?mysqli $mysqli = null;

    public function __construct(private readonly array $config)
    {
    }

    public function connect(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->mysqli = new mysqli(
                $this->config['host'],
                $this->config['user'],
                $this->config['pass'],
                $this->config['name'],
                $this->config['port'],
            );
            $this->mysqli->set_charset($this->config['charset']);
            $this->mysqli->query("SET time_zone = '" . date('P') . "'");
        } catch (mysqli_sql_exception $e) {
            throw new DatabaseException('Koneksi MySQLi gagal: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    public function query(string $sql, array $params = []): array
    {
        return $this->jalankan($sql, $params, static function (\mysqli_stmt $stmt): array {
            $result = $stmt->get_result();
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $result->free();

            return $rows;
        });
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->jalankan($sql, $params, static fn (\mysqli_stmt $stmt): int => $stmt->affected_rows);
    }

    public function lastInsertId(): int
    {
        return (int) $this->koneksi()->insert_id;
    }

    public function beginTransaction(): void
    {
        $this->bungkus(fn () => $this->koneksi()->begin_transaction());
    }

    public function commit(): void
    {
        $this->bungkus(fn () => $this->koneksi()->commit());
    }

    public function rollback(): void
    {
        $this->bungkus(fn () => $this->koneksi()->rollback());
    }

    public static function keParameterPosisional(string $sql, array $params): array
    {
        if (array_is_list($params)) {
            return [$sql, $params];
        }

        $urut = [];
        $sqlBaru = preg_replace_callback(
            "/'(?:[^'\\\\]|\\\\.)*'|:([A-Za-z_][A-Za-z0-9_]*)/",
            static function (array $m) use ($params, &$urut): string {
                if (!isset($m[1])) {
                    return $m[0];
                }
                $nama = $m[1];
                if (!array_key_exists($nama, $params) && !array_key_exists(':' . $nama, $params)) {
                    throw new DatabaseException("Parameter :{$nama} tidak diberi nilai.");
                }
                $urut[] = $params[$nama] ?? $params[':' . $nama];

                return '?';
            },
            $sql,
        );

        return [$sqlBaru, $urut];
    }

    private function jalankan(string $sql, array $params, callable $ambilHasil): mixed
    {
        [$sql, $nilai] = self::keParameterPosisional($sql, $params);

        try {
            $stmt = $this->koneksi()->prepare($sql);
            try {
                if ($nilai !== []) {
                    $stmt->bind_param($this->tipeBind($nilai), ...$nilai);
                }
                $stmt->execute();

                return $ambilHasil($stmt);
            } finally {
                $stmt->close();
            }
        } catch (mysqli_sql_exception $e) {
            throw new DatabaseException('Query MySQLi gagal: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    private function tipeBind(array $nilai): string
    {
        $tipe = '';
        foreach ($nilai as $v) {
            $tipe .= match (true) {
                is_int($v), is_bool($v) => 'i',
                is_float($v) => 'd',
                default => 's',
            };
        }

        return $tipe;
    }

    private function bungkus(callable $aksi): void
    {
        try {
            $aksi();
        } catch (mysqli_sql_exception $e) {
            throw new DatabaseException('Transaksi MySQLi gagal: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    private function koneksi(): mysqli
    {
        if ($this->mysqli === null) {
            $this->connect();
        }

        return $this->mysqli;
    }
}
