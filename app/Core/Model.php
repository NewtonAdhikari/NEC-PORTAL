<?php
declare(strict_types=1);

namespace App\Core;

/** Base model with generic CRUD helpers. */
abstract class Model
{
    protected static string $table = '';

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM `' . static::$table . '` WHERE id = ?', [$id]);
    }

    public static function all(array $where = [], string $order = '', int $limit = 0): array
    {
        $sql = 'SELECT * FROM `' . static::$table . '`';
        $params = [];
        if ($where) {
            $clauses = [];
            foreach (array_keys($where) as $col) { $clauses[] = '`' . $col . '` = ?'; $params[] = $where[$col]; }
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }
        if ($order !== '') $sql .= ' ORDER BY ' . $order;
        if ($limit > 0) $sql .= ' LIMIT ' . $limit;
        return Database::fetchAll($sql, $params);
    }

    public static function create(array $data): int
    {
        return Database::insert(static::$table, $data);
    }

    public static function updateById(int $id, array $data): void
    {
        Database::update(static::$table, $data, 'id = ?', [$id]);
    }

    public static function deleteById(int $id): void
    {
        Database::query('DELETE FROM `' . static::$table . '` WHERE id = ?', [$id]);
    }

    public static function count(string $where = '1=1', array $params = []): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM `' . static::$table . '` WHERE ' . $where, $params);
    }
}
