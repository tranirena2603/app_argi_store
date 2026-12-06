<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Model Unit: quan ly don vi tinh chuan
 */
class Unit extends Model
{
    protected string $table = 'units';

    public function getAllWithStats(?string $keyword = null, ?string $status = null): array
    {
        $where = ['1=1'];
        $params = [];

        if ($keyword !== null && trim($keyword) !== '') {
            $kw = '%' . trim($keyword) . '%';
            $where[] = '(u.code LIKE :kw_code OR u.name LIKE :kw_name)';
            $params['kw_code'] = $kw;
            $params['kw_name'] = $kw;
        }

        if ($status === '1' || $status === '0') {
            $where[] = 'u.is_active = :is_active';
            $params['is_active'] = (int) $status;
        }

        $sql = 'SELECT u.*,
                       (SELECT COUNT(*) FROM products p WHERE p.base_unit_id = u.id) AS base_product_count,
                       (SELECT COUNT(DISTINCT pu.product_id) FROM product_units pu WHERE pu.unit_id = u.id) AS unit_usage_count
                FROM units u
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY u.is_active DESC, u.name ASC';

        return $this->db->fetchAll($sql, $params);
    }

    public function getActiveList(): array
    {
        return $this->db->fetchAll('SELECT * FROM units WHERE is_active = 1 ORDER BY name ASC');
    }

    public function existsByCodeOrName(string $code, string $name, ?int $ignoreId = null): ?string
    {
        $sqlCode = 'SELECT COUNT(*) FROM units WHERE code = :code';
        $paramsCode = ['code' => $code];
        if ($ignoreId !== null) {
            $sqlCode .= ' AND id <> :id';
            $paramsCode['id'] = $ignoreId;
        }
        if ((int) $this->db->fetchColumn($sqlCode, $paramsCode) > 0) {
            return 'Mã đơn vị tính đã tồn tại.';
        }

        $sqlName = 'SELECT COUNT(*) FROM units WHERE name = :name';
        $paramsName = ['name' => $name];
        if ($ignoreId !== null) {
            $sqlName .= ' AND id <> :id';
            $paramsName['id'] = $ignoreId;
        }
        if ((int) $this->db->fetchColumn($sqlName, $paramsName) > 0) {
            return 'Tên đơn vị tính đã tồn tại.';
        }

        return null;
    }
}
