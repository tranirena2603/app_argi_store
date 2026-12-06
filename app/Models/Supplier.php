<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;

/**
 * Model Supplier: quan ly nha cung cap va cong no phai tra
 */
class Supplier extends Model
{
    protected string $table = 'suppliers';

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
            $where[] = '(s.code LIKE :q1 OR s.name LIKE :q2 OR s.phone LIKE :q3 OR s.tax_code LIKE :q4)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
            $params['q4'] = $kw;
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === '1' || $status === '0') {
            $where[] = 's.is_active = :active';
            $params['active'] = (int) $status;
        }

        if (!empty($filters['has_debt'])) {
            $where[] = 's.current_debt > 0';
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM suppliers s WHERE {$whereSql}", $params);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $items = $this->db->fetchAll(
            "SELECT s.*,
                    (SELECT COUNT(*) FROM purchase_receipts pr WHERE pr.supplier_id = s.id AND pr.status = 'confirmed') AS receipt_count
             FROM suppliers s
             WHERE {$whereSql}
             ORDER BY s.is_active DESC, s.id DESC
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
        $sql = 'SELECT COUNT(*) FROM suppliers WHERE code = :code';
        $params = ['code' => $code];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        return (int) $this->db->fetchColumn($sql, $params) > 0;
    }

    public function createSupplier(array $data, int $userId): int
    {
        return (int) $this->db->transaction(function () use ($data, $userId): int {
            $openingDebt = max(0, (float) ($data['opening_debt'] ?? 0));
            $data['opening_debt'] = $openingDebt;
            $data['current_debt'] = $openingDebt;

            $supplierId = $this->insert($data);

            if ($openingDebt > 0) {
                $this->db->execute(
                    "INSERT INTO supplier_debts (supplier_id, transaction_date, reference_type, reference_id, reference_code, debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                     VALUES (:supplier_id, NOW(), 'opening', NULL, :ref_code, :debit, 0.00, 0.00, :balance_after, :note, :created_by)",
                    [
                        'supplier_id' => $supplierId,
                        'ref_code' => 'DK-' . $data['code'],
                        'debit' => $openingDebt,
                        'balance_after' => $openingDebt,
                        'note' => 'Nợ đầu kỳ nhà cung cấp ' . $data['name'],
                        'created_by' => $userId,
                    ]
                );
            }

            AuditLogger::log('create', 'suppliers', $supplierId, null, $data, $userId);
            return $supplierId;
        });
    }

    public function findDetail(int $id): ?array
    {
        $supplier = $this->find($id);
        if ($supplier === null) {
            return null;
        }

        $supplier['receipts'] = $this->db->fetchAll(
            'SELECT pr.*, w.name AS warehouse_name
             FROM purchase_receipts pr
             INNER JOIN warehouses w ON w.id = pr.warehouse_id
             WHERE pr.supplier_id = :sid
             ORDER BY pr.receipt_date DESC, pr.id DESC
             LIMIT 20',
            ['sid' => $id]
        );

        $supplier['debts'] = $this->db->fetchAll(
            'SELECT sd.*, u.full_name AS staff_name
             FROM supplier_debts sd
             LEFT JOIN users u ON u.id = sd.created_by
             WHERE sd.supplier_id = :sid
             ORDER BY sd.transaction_date DESC, sd.id DESC
             LIMIT 30',
            ['sid' => $id]
        );

        return $supplier;
    }
}
