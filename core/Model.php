<?php

declare(strict_types=1);

namespace Core;

abstract class Model
{
    protected string $table;
    protected string $primaryKey = 'id';

    public function find(int $id): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?",
            [$id]
        );
    }

    public function all(string $orderBy = 'id DESC'): array
    {
        return Database::fetchAll("SELECT * FROM {$this->table} ORDER BY {$orderBy}");
    }

    public function create(array $data): int
    {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');

        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $this->table,
            implode(', ', array_map(fn($f) => "`$f`", $fields)),
            implode(', ', $placeholders)
        );

        Database::query($sql, array_values($data));
        return Database::lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $setClauses = [];
        $values = [];

        foreach ($data as $column => $value) {
            $setClauses[] = "`$column` = ?";
            $values[] = $value;
        }

        $values[] = $id;
        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s = ?",
            $this->table,
            implode(', ', $setClauses),
            $this->primaryKey
        );

        Database::query($sql, $values);
        return true;
    }

    public function delete(int $id): bool
    {
        Database::query("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?", [$id]);
        return true;
    }
}
