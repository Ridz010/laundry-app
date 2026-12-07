<?php

declare(strict_types=1);

namespace App\Database;

interface DatabaseInterface
{
    public function connect(): void;

    public function query(string $sql, array $params = []): array;

    public function execute(string $sql, array $params = []): int;

    public function lastInsertId(): int;

    public function beginTransaction(): void;

    public function commit(): void;

    public function rollback(): void;
}
