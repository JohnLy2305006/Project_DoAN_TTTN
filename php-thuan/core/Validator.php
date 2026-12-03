<?php

declare(strict_types=1);

class Validator
{
    public static function validateUnique(string $table, string $column, string $value, ?int $ignoreId = null, bool $softDeletes = false): bool
    {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
        $params = [$value];

        if ($ignoreId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $ignoreId;
        }

        if ($softDeletes) {
            $sql .= ' AND deleted_at IS NULL';
        }

        return (int) Database::fetchValue($sql, $params, 0) === 0;
    }

    public static function exists(string $table, int $id, bool $softDeletes = false): bool
    {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE id = ?";
        if ($softDeletes) {
            $sql .= ' AND deleted_at IS NULL';
        }

        return (int) Database::fetchValue($sql, [$id], 0) > 0;
    }

    public static function isValidDate(string $value): bool
    {
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $d !== false && $d->format('Y-m-d') === $value;
    }

    public static function isValidTime(string $value): bool
    {
        $d = DateTimeImmutable::createFromFormat('H:i', $value);

        return $d !== false && $d->format('H:i') === $value;
    }
}

