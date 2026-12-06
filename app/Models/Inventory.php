<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model Inventory: quan ly ton kho theo kho/lo, xuat kho FEFO va so cai bien dong kho bat bien
 */
class Inventory extends Model
{
    protected string $table = 'warehouse_stocks';

    /**
     * Phuong thuc chuan duy nhat de thay doi ton kho (bat buoc chay trong DB Transaction)
     */
    public function adjustStock(
        int $warehouseId,
        int $productId,
        int $batchId,
        float $quantityChange,
        string $transactionType,
        ?string $referenceType,
        ?int $referenceId,
        ?string $referenceCode,
        float $unitCost,
        string $note,
        int $userId
    ): array {
        if (abs($quantityChange) < 0.00001) {
            throw new RuntimeException('Số lượng biến động kho phải khác 0.');
        }

        $row = $this->db->fetchOne(
            'SELECT id, quantity
             FROM warehouse_stocks
             WHERE warehouse_id = :wh AND product_id = :pid AND batch_id = :bid
             FOR UPDATE',
            [
                'wh' => $warehouseId,
                'pid' => $productId,
                'bid' => $batchId,
            ]
        );

        if ($row === null) {
            if ($quantityChange < 0) {
                throw new RuntimeException('Lô hàng không có tồn tại kho để xuất.');
            }
            $qtyBefore = 0.0;
            $qtyAfter = round($quantityChange, 4);
            $this->db->execute(
                'INSERT INTO warehouse_stocks (warehouse_id, product_id, batch_id, quantity)
                 VALUES (:wh, :pid, :bid, :qty)',
                [
                    'wh' => $warehouseId,
                    'pid' => $productId,
                    'bid' => $batchId,
                    'qty' => $qtyAfter,
                ]
            );
        } else {
            $qtyBefore = (float) $row['quantity'];
            $qtyAfter = round($qtyBefore + $quantityChange, 4);
            if ($qtyAfter < -0.00001) {
                throw new RuntimeException(
                    sprintf('Tồn kho lô hàng không đủ (hiện có: %s, cần xuất: %s).', $qtyBefore, abs($quantityChange))
                );
            }
            if ($qtyAfter < 0) {
                $qtyAfter = 0.0;
            }
            $this->db->execute(
                'UPDATE warehouse_stocks SET quantity = :qty WHERE id = :id',
                [
                    'qty' => $qtyAfter,
                    'id' => (int) $row['id'],
                ]
            );
        }

        $txCode = CodeGenerator::nextDailyCode('stock_transactions', 'transaction_code', 'STK', 3);

        $this->db->execute(
            'INSERT INTO stock_transactions
                (transaction_code, warehouse_id, product_id, batch_id, transaction_type,
                 reference_type, reference_id, reference_code,
                 quantity_change, quantity_before, quantity_after, unit_cost, note, created_by)
             VALUES
                (:tx_code, :wh, :pid, :bid, :tx_type,
                 :ref_type, :ref_id, :ref_code,
                 :qty_change, :qty_before, :qty_after, :unit_cost, :note, :created_by)',
            [
                'tx_code' => $txCode,
                'wh' => $warehouseId,
                'pid' => $productId,
                'bid' => $batchId,
                'tx_type' => $transactionType,
                'ref_type' => $referenceType,
                'ref_id' => $referenceId,
                'ref_code' => $referenceCode,
                'qty_change' => round($quantityChange, 4),
                'qty_before' => $qtyBefore,
                'qty_after' => $qtyAfter,
                'unit_cost' => round($unitCost, 2),
                'note' => $note,
                'created_by' => $userId,
            ]
        );

        return [
            'transaction_code' => $txCode,
            'quantity_before' => $qtyBefore,
            'quantity_after' => $qtyAfter,
        ];
    }

    /**
     * Phan bo danh sach lo xuat theo quy tac FEFO (First Expired First Out)
     *
     * @return array<int, array<string, mixed>>
     */
    public function allocateFefo(
        int $warehouseId,
        int $productId,
        float $requiredBaseQty,
        bool $allowExpired = false,
        bool $forUpdate = false
    ): array {
        if ($requiredBaseQty <= 0) {
            throw new RuntimeException('Số lượng cần xuất kho phải lớn hơn 0.');
        }

        $expiryClause = $allowExpired ? '' : 'AND (pb.expiry_date IS NULL OR pb.expiry_date >= CURDATE())';
        $lockClause = $forUpdate ? 'FOR UPDATE' : '';

        $sql = "SELECT ws.id AS stock_id, ws.batch_id, ws.quantity,
                       pb.batch_code, pb.expiry_date, pb.cost_price
                FROM warehouse_stocks ws
                INNER JOIN product_batches pb ON pb.id = ws.batch_id
                WHERE ws.warehouse_id = :wh
                  AND ws.product_id = :pid
                  AND ws.quantity > 0
                  {$expiryClause}
                ORDER BY CASE WHEN pb.expiry_date IS NULL THEN 1 ELSE 0 END,
                         pb.expiry_date ASC,
                         pb.id ASC
                {$lockClause}";

        $batches = $this->db->fetchAll($sql, [
            'wh' => $warehouseId,
            'pid' => $productId,
        ]);

        $remaining = round($requiredBaseQty, 4);
        $allocations = [];

        foreach ($batches as $batch) {
            if ($remaining <= 0.00001) {
                break;
            }
            $available = (float) $batch['quantity'];
            $take = min($available, $remaining);
            $take = round($take, 4);

            $allocations[] = [
                'batch_id' => (int) $batch['batch_id'],
                'batch_code' => $batch['batch_code'],
                'expiry_date' => $batch['expiry_date'],
                'cost_price' => (float) $batch['cost_price'],
                'available_quantity' => $available,
                'allocated_quantity' => $take,
            ];

            $remaining = round($remaining - $take, 4);
        }

        if ($remaining > 0.00001) {
            throw new RuntimeException('Tồn kho khả dụng (chưa hết hạn) không đủ để xuất theo FEFO.');
        }

        return $allocations;
    }

    public function getActiveWarehouses(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM warehouses WHERE is_active = 1 ORDER BY is_default DESC, id ASC'
        );
    }

    public function paginateBatchStocks(array $filters = [], int $page = 1, int $perPage = 20, int $warningDays = 30): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['ws.quantity > 0'];
        $params = [];

        if (!empty($filters['warehouse_id'])) {
            $where[] = 'ws.warehouse_id = :wh_id';
            $params['wh_id'] = (int) $filters['warehouse_id'];
        }

        if (!empty($filters['category_id'])) {
            $catId = (int) $filters['category_id'];
            $where[] = '(p.category_id = :cat_id OR c.parent_id = :cat_parent)';
            $params['cat_id'] = $catId;
            $params['cat_parent'] = $catId;
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $kw = '%' . $q . '%';
            $where[] = '(p.sku LIKE :q1 OR p.name LIKE :q2 OR pb.batch_code LIKE :q3)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
        }

        $expiryFilter = (string) ($filters['expiry_status'] ?? '');
        if ($expiryFilter === 'expired') {
            $where[] = 'pb.expiry_date IS NOT NULL AND pb.expiry_date < CURDATE()';
        } elseif ($expiryFilter === 'expiring') {
            $where[] = 'pb.expiry_date IS NOT NULL AND pb.expiry_date >= CURDATE() AND pb.expiry_date <= DATE_ADD(CURDATE(), INTERVAL :warn_days DAY)';
            $params['warn_days'] = $warningDays;
        } elseif ($expiryFilter === 'valid') {
            $where[] = '(pb.expiry_date IS NULL OR pb.expiry_date > DATE_ADD(CURDATE(), INTERVAL :warn_days DAY))';
            $params['warn_days'] = $warningDays;
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*)
                     FROM warehouse_stocks ws
                     INNER JOIN products p ON p.id = ws.product_id
                     INNER JOIN product_categories c ON c.id = p.category_id
                     INNER JOIN product_batches pb ON pb.id = ws.batch_id
                     WHERE {$whereSql}";

        $total = (int) $this->db->fetchColumn($countSql, $params);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $sql = "SELECT ws.id, ws.warehouse_id, ws.product_id, ws.batch_id, ws.quantity,
                       w.name AS warehouse_name, w.code AS warehouse_code,
                       p.sku, p.name AS product_name, p.min_stock_level,
                       c.name AS category_name,
                       u.name AS unit_name,
                       pb.batch_code, pb.manufacture_date, pb.expiry_date, pb.cost_price,
                       (ws.quantity * pb.cost_price) AS stock_value,
                       DATEDIFF(pb.expiry_date, CURDATE()) AS days_left
                FROM warehouse_stocks ws
                INNER JOIN warehouses w ON w.id = ws.warehouse_id
                INNER JOIN products p ON p.id = ws.product_id
                INNER JOIN product_categories c ON c.id = p.category_id
                INNER JOIN units u ON u.id = p.base_unit_id
                INNER JOIN product_batches pb ON pb.id = ws.batch_id
                WHERE {$whereSql}
                ORDER BY CASE WHEN pb.expiry_date IS NULL THEN 1 ELSE 0 END,
                         pb.expiry_date ASC,
                         p.name ASC
                LIMIT {$perPage} OFFSET {$offset}";

        $items = $this->db->fetchAll($sql, $params);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public function paginateTransactions(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        if (!empty($filters['warehouse_id'])) {
            $where[] = 'st.warehouse_id = :wh_id';
            $params['wh_id'] = (int) $filters['warehouse_id'];
        }

        if (!empty($filters['tx_type'])) {
            $where[] = 'st.transaction_type = :tx_type';
            $params['tx_type'] = (string) $filters['tx_type'];
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $kw = '%' . $q . '%';
            $where[] = '(st.transaction_code LIKE :q1 OR st.reference_code LIKE :q2 OR p.sku LIKE :q3 OR p.name LIKE :q4 OR pb.batch_code LIKE :q5)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
            $params['q4'] = $kw;
            $params['q5'] = $kw;
        }

        if (!empty($filters['from_date'])) {
            $where[] = 'DATE(st.created_at) >= :from_date';
            $params['from_date'] = (string) $filters['from_date'];
        }

        if (!empty($filters['to_date'])) {
            $where[] = 'DATE(st.created_at) <= :to_date';
            $params['to_date'] = (string) $filters['to_date'];
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*)
             FROM stock_transactions st
             INNER JOIN products p ON p.id = st.product_id
             INNER JOIN product_batches pb ON pb.id = st.batch_id
             WHERE {$whereSql}",
            $params
        );
        $totalPages = max(1, (int) ceil($total / $perPage));

        $items = $this->db->fetchAll(
            "SELECT st.*, w.name AS warehouse_name, p.sku, p.name AS product_name,
                    u.name AS unit_name, pb.batch_code, usr.full_name AS staff_name
             FROM stock_transactions st
             INNER JOIN warehouses w ON w.id = st.warehouse_id
             INNER JOIN products p ON p.id = st.product_id
             INNER JOIN units u ON u.id = p.base_unit_id
             INNER JOIN product_batches pb ON pb.id = st.batch_id
             LEFT JOIN users usr ON usr.id = st.created_by
             WHERE {$whereSql}
             ORDER BY st.created_at DESC, st.id DESC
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

    public function getInventorySummary(): array
    {
        return $this->db->fetchOne(
            "SELECT COALESCE(SUM(ws.quantity * pb.cost_price), 0) AS total_value,
                    COUNT(DISTINCT ws.product_id) AS product_count,
                    COUNT(DISTINCT ws.batch_id) AS batch_count
             FROM warehouse_stocks ws
             INNER JOIN product_batches pb ON pb.id = ws.batch_id
             WHERE ws.quantity > 0"
        ) ?? ['total_value' => 0, 'product_count' => 0, 'batch_count' => 0];
    }
}
