<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Model Category: quan ly cay danh muc san pham
 */
class Category extends Model
{
    protected string $table = 'product_categories';

    public function getAllWithStats(?string $keyword = null, ?string $status = null): array
    {
        $where = ['1=1'];
        $params = [];

        if ($keyword !== null && trim($keyword) !== '') {
            $kw = '%' . trim($keyword) . '%';
            $where[] = '(c.code LIKE :kw_code OR c.name LIKE :kw_name)';
            $params['kw_code'] = $kw;
            $params['kw_name'] = $kw;
        }

        if ($status === '1' || $status === '0') {
            $where[] = 'c.is_active = :is_active';
            $params['is_active'] = (int) $status;
        }

        $sql = 'SELECT c.*, p.name AS parent_name,
                       (SELECT COUNT(*) FROM products pr WHERE pr.category_id = c.id) AS product_count
                FROM product_categories c
                LEFT JOIN product_categories p ON p.id = c.parent_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY COALESCE(c.parent_id, c.id) ASC, c.parent_id IS NOT NULL ASC, c.sort_order ASC, c.name ASC';

        return $this->db->fetchAll($sql, $params);
    }

    public function getActiveList(): array
    {
        return $this->db->fetchAll(
            'SELECT c.*, p.name AS parent_name
             FROM product_categories c
             LEFT JOIN product_categories p ON p.id = c.parent_id
             WHERE c.is_active = 1
             ORDER BY c.sort_order ASC, c.name ASC'
        );
    }

    public function getParentOptions(?int $excludeId = null): array
    {
        if ($excludeId !== null) {
            return $this->db->fetchAll(
                'SELECT id, code, name FROM product_categories WHERE parent_id IS NULL AND id <> :id ORDER BY sort_order ASC, name ASC',
                ['id' => $excludeId]
            );
        }

        return $this->db->fetchAll(
            'SELECT id, code, name FROM product_categories WHERE parent_id IS NULL ORDER BY sort_order ASC, name ASC'
        );
    }

    public function existsByCode(string $code, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM product_categories WHERE code = :code';
        $params = ['code' => $code];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        return (int) $this->db->fetchColumn($sql, $params) > 0;
    }

    public function hasActiveChildren(int $id): bool
    {
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM product_categories WHERE parent_id = :id AND is_active = 1',
            ['id' => $id]
        ) > 0;
    }
}
