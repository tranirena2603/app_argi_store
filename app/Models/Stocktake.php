<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model Stocktake: kiem ke kho theo lo va tu dong can bang chenh lech ton kho
 */
class Stocktake extends Model
{
    protected string $table = 'stocktakes';

    public function getAll(): array
    {
        return $this->db->fetchAll(
            'SELECT st.*, w.name AS warehouse_name, u.full_name AS created_by_name
             FROM stocktakes st
             INNER JOIN warehouses w ON w.id = st.warehouse_id
             INNER JOIN users u ON u.id = st.created_by
             ORDER BY st.stocktake_date DESC, st.id DESC'
        );
    }

    public function findDetail(int $id): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT st.*, w.name AS warehouse_name, u1.full_name AS created_by_name, u2.full_name AS confirmed_by_name
             FROM stocktakes st
             INNER JOIN warehouses w ON w.id = st.warehouse_id
             INNER JOIN users u1 ON u1.id = st.created_by
             LEFT JOIN users u2 ON u2.id = st.confirmed_by
             WHERE st.id = :id LIMIT 1',
            ['id' => $id]
        );
        if ($row === null) {
            return null;
        }

        $row['details'] = $this->db->fetchAll(
            'SELECT sd.*, p.sku, p.name AS product_name, pb.batch_code, pb.expiry_date, u.name AS unit_name
             FROM stocktake_details sd
             INNER JOIN products p ON p.id = sd.product_id
             INNER JOIN product_batches pb ON pb.id = sd.batch_id
             INNER JOIN units u ON u.id = p.base_unit_id
             WHERE sd.stocktake_id = :sid
             ORDER BY p.name ASC',
            ['sid' => $id]
        );
        return $row;
    }

    public function createStocktake(int $warehouseId, array $lines, string $note, bool $confirmNow, int $userId): int
    {
        if ($warehouseId <= 0 || $lines === []) {
            throw new RuntimeException('Vui lòng chọn kho kiểm kê và nhập số lượng thực tế.');
        }

        return (int) $this->db->transaction(function () use ($warehouseId, $lines, $note, $confirmNow, $userId): int {
            $code = CodeGenerator::nextDailyCode('stocktakes', 'stocktake_code', 'KK', 3);

            $stocktakeId = $this->insert([
                'stocktake_code' => $code,
                'warehouse_id' => $warehouseId,
                'stocktake_date' => date('Y-m-d H:i:s'),
                'status' => 'draft',
                'note' => $note !== '' ? $note : null,
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $pid = (int) ($line['product_id'] ?? 0);
                $bid = (int) ($line['batch_id'] ?? 0);
                $actual = max(0.0, round((float) ($line['actual_quantity'] ?? 0), 4));
                $reason = trim((string) ($line['reason'] ?? ''));

                if ($pid <= 0 || $bid <= 0) {
                    continue;
                }

                $sysQty = (float) $this->db->fetchColumn(
                    'SELECT COALESCE(quantity, 0) FROM warehouse_stocks WHERE warehouse_id = :wh AND product_id = :pid AND batch_id = :bid',
                    ['wh' => $warehouseId, 'pid' => $pid, 'bid' => $bid]
                );
                $unitCost = (float) $this->db->fetchColumn('SELECT cost_price FROM product_batches WHERE id = :id', ['id' => $bid]);
                $diffQty = round($actual - $sysQty, 4);
                $diffVal = round($diffQty * $unitCost, 2);

                $this->db->execute(
                    'INSERT INTO stocktake_details
                        (stocktake_id, product_id, batch_id, system_quantity, actual_quantity, difference_quantity, unit_cost, difference_value, reason)
                     VALUES
                        (:sid, :pid, :bid, :sys, :act, :diff, :cost, :val, :reason)',
                    [
                        'sid' => $stocktakeId,
                        'pid' => $pid,
                        'bid' => $bid,
                        'sys' => $sysQty,
                        'act' => $actual,
                        'diff' => $diffQty,
                        'cost' => $unitCost,
                        'val' => $diffVal,
                        'reason' => $reason !== '' ? $reason : null,
                    ]
                );
            }

            if ($confirmNow) {
                $this->confirmInternal($stocktakeId, $userId);
            }

            AuditLogger::log('create', 'stocktakes', $stocktakeId, null, ['stocktake_code' => $code], $userId);
            return $stocktakeId;
        });
    }

    public function confirmStocktake(int $id, int $userId): void
    {
        $this->db->transaction(function () use ($id, $userId): void {
            $this->confirmInternal($id, $userId);
        });
    }

    private function confirmInternal(int $id, int $userId): void
    {
        $st = $this->db->fetchOne('SELECT * FROM stocktakes WHERE id = :id FOR UPDATE', ['id' => $id]);
        if ($st === null || $st['status'] !== 'draft') {
            throw new RuntimeException('Phiếu kiểm kê không tồn tại hoặc không ở trạng thái Nháp.');
        }

        $details = $this->db->fetchAll('SELECT * FROM stocktake_details WHERE stocktake_id = :id', ['id' => $id]);
        $inventory = new Inventory();

        foreach ($details as $d) {
            $diff = (float) $d['difference_quantity'];
            if (abs($diff) < 0.0001) {
                continue;
            }

            $inventory->adjustStock(
                (int) $st['warehouse_id'],
                (int) $d['product_id'],
                (int) $d['batch_id'],
                $diff,
                'stocktake_adjust',
                'stocktakes',
                $id,
                $st['stocktake_code'],
                (float) $d['unit_cost'],
                'Cân bằng kiểm kê ' . $st['stocktake_code'] . (!empty($d['reason']) ? ': ' . $d['reason'] : ''),
                $userId
            );
        }

        $this->db->execute(
            "UPDATE stocktakes SET status = 'completed', confirmed_by = :uid, confirmed_at = NOW() WHERE id = :id",
            ['uid' => $userId, 'id' => $id]
        );
    }
}
