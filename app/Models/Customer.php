<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;

/**
 * Model Customer: quan ly khach hang nong dan/dai ly/HTX, vung trong, cay trong, han muc no
 */
class Customer extends Model
{
    protected string $table = 'customers';

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $kw = '%' . $q . '%';
            $where[] = '(c.code LIKE :q1 OR c.name LIKE :q2 OR c.phone LIKE :q3 OR c.growing_area LIKE :q4 OR c.crop_type LIKE :q5)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
            $params['q4'] = $kw;
            $params['q5'] = $kw;
        }

        $type = (string) ($filters['customer_type'] ?? '');
        if (in_array($type, ['retail', 'farmer', 'agent', 'cooperative'], true)) {
            $where[] = 'c.customer_type = :ctype';
            $params['ctype'] = $type;
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === '1' || $status === '0') {
            $where[] = 'c.is_active = :active';
            $params['active'] = (int) $status;
        }

        if (!empty($filters['has_debt'])) {
            $where[] = 'c.current_debt > 0';
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM customers c WHERE {$whereSql}", $params);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $items = $this->db->fetchAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM sales s WHERE s.customer_id = c.id AND s.status = 'completed') AS order_count
             FROM customers c
             WHERE {$whereSql}
             ORDER BY c.is_walk_in DESC, c.is_active DESC, c.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public function existsByCode(string $code, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM customers WHERE code = :code';
        $params = ['code' => $code];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        return (int) $this->db->fetchColumn($sql, $params) > 0;
    }

    public function createCustomer(array $data, int $userId): int
    {
        return (int) $this->db->transaction(function () use ($data, $userId): int {
            $openingDebt = max(0, (float) ($data['opening_debt'] ?? 0));
            $data['opening_debt'] = $openingDebt;
            $data['current_debt'] = $openingDebt;

            $customerId = $this->insert($data);

            if ($openingDebt > 0) {
                $this->db->execute(
                    "INSERT INTO customer_debts (customer_id, transaction_date, reference_type, reference_id, reference_code, debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                     VALUES (:customer_id, NOW(), 'opening', NULL, :ref_code, :debit, 0.00, 0.00, :balance_after, :note, :created_by)",
                    [
                        'customer_id' => $customerId,
                        'ref_code' => 'DK-' . $data['code'],
                        'debit' => $openingDebt,
                        'balance_after' => $openingDebt,
                        'note' => 'Nợ đầu kỳ khách hàng ' . $data['name'],
                        'created_by' => $userId,
                    ]
                );
            }

            AuditLogger::log('create', 'customers', $customerId, null, $data, $userId);
            return $customerId;
        });
    }

    public function findDetail(int $id): ?array
    {
        $customer = $this->find($id);
        if ($customer === null) {
            return null;
        }

        $customer['sales'] = $this->db->fetchAll(
            'SELECT s.*, w.name AS warehouse_name
             FROM sales s
             INNER JOIN warehouses w ON w.id = s.warehouse_id
             WHERE s.customer_id = :cid
             ORDER BY s.sale_date DESC, s.id DESC
             LIMIT 20',
            ['cid' => $id]
        );

        $customer['debts'] = $this->db->fetchAll(
            'SELECT cd.*, u.full_name AS staff_name
             FROM customer_debts cd
             LEFT JOIN users u ON u.id = cd.created_by
             WHERE cd.customer_id = :cid
             ORDER BY cd.transaction_date DESC, cd.id DESC
             LIMIT 30',
            ['cid' => $id]
        );

        return $customer;
    }
}
