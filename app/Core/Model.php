<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base Model cung cap truy van PDO Prepared Statements co ban
 */
abstract class Model
{
    protected Database $db;
    protected string $table = '';
    protected string $primaryKey = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id LIMIT 1";
        return $this->db->fetchOne($sql, ['id' => $id]);
    }

    public function findAll(string $orderBy = 'id DESC'): array
    {
        $sql = "SELECT * FROM `{$this->table}` ORDER BY {$orderBy}";
        return $this->db->fetchAll($sql);
    }

    public function countAll(): int
    {
        $sql = "SELECT COUNT(*) FROM `{$this->table}`";
        return (int) $this->db->fetchColumn($sql);
    }

    public function insert(array $data): int
    {
        $columns = array_keys($data);
        $colSql = implode(', ', array_map(static fn(string $c): string => "`{$c}`", $columns));
        $paramSql = implode(', ', array_map(static fn(string $c): string => ":{$c}", $columns));

        $sql = "INSERT INTO `{$this->table}` ({$colSql}) VALUES ({$paramSql})";
        $this->db->execute($sql, $data);

        return (int) $this->db->lastInsertId();
    }

    public function updateById(int $id, array $data): int
    {
        if ($data === []) {
            return 0;
        }

        $sets = [];
        foreach (array_keys($data) as $col) {
            $sets[] = "`{$col}` = :{$col}";
        }
        $data['_pk_id'] = $id;

        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $sets) . " WHERE `{$this->primaryKey}` = :_pk_id";
        return $this->db->execute($sql, $data);
    }

    public function deleteById(int $id): int
    {
        $sql = "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id";
        return $this->db->execute($sql, ['id' => $id]);
    }
}
