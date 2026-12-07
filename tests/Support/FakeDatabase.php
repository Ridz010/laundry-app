<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Database\DatabaseInterface;

final class FakeDatabase implements DatabaseInterface
{
    public string $sqlTerakhir = '';

    public array $paramTerakhir = [];

    public function __construct(private readonly array $hasil = [])
    {
    }

    public function connect(): void
    {
    }

    public function query(string $sql, array $params = []): array
    {
        $this->sqlTerakhir = $sql;
        $this->paramTerakhir = $params;

        return $this->hasil;
    }

    public function execute(string $sql, array $params = []): int
    {
        $this->sqlTerakhir = $sql;
        $this->paramTerakhir = $params;

        return 1;
    }

    public function lastInsertId(): int
    {
        return 42;
    }

    public function beginTransaction(): void
    {
    }

    public function commit(): void
    {
    }

    public function rollback(): void
    {
    }
}
