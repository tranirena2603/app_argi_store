<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model Transfer: chuyen kho noi bo dich danh san pham & lo hang trong 1 transaction
 */
class Transfer extends Model
{
    protected string $table = 'stock_transfers';

    public function getAll(): array
    {
        return $this->db->fetchAll(
            'SELECT st.*, wf.name AS from_warehouse_name, wt.name AS to_warehouse_name, u.full_name AS created_by_name
             FROM stock_transfers st
             INNER JOIN warehouses wf ON wf.id = st.from_warehouse_id
             INNER JOIN warehouses wt ON wt.id = st.to_warehouse_id
             INNER JOIN users u ON u.id = st.created_by
             ORDER BY st.transfer_date DESC, st.id DESC'
        );
    }

    public function findDetail(int $id): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT st.*, wf.name AS from_warehouse_name, wt.name AS to_warehouse_name,
                    u1.full_name AS created_by_name, u2.full_name AS confirmed_by_name
             FROM stock_transfers st
             INNER JOIN warehouses wf ON wf.id = st.from_warehouse_id
             INNER JOIN warehouses wt ON wt.id = st.to_warehouse_id
             INNER JOIN users u1 ON u1.id = st.created_by
             LEFT JOIN users u2 ON u2.id = st.confirmed_by
             WHERE st.id = :id LIMIT 1',
            ['id' => $id]
        );
        if ($row === null) {
            return null;
        }

        $row['details'] = $this->db->fetchAll(
            'SELECT td.*, p.sku, p.name AS product_name, pb.batch_code, pb.expiry_date, u.name AS unit_name
             FROM stock_transfer_details td
             INNER JOIN products p ON p.id = td.product_id
             INNER JOIN product_batches pb ON pb.id = td.batch_id
             INNER JOIN units u ON u.id = td.unit_id
             WHERE td.stock_transfer_id = :tid',
            ['tid' => $id]
        );
        return $row;
    }

    public function getWarehouseAvailableBatches(int $warehouseId): array
    {
        return $this->db->fetchAll(
            'SELECT ws.product_id, ws.batch_id, ws.quantity,
                    p.sku, p.name AS product_name, p.base_unit_id,
                    u.name AS unit_name, pb.batch_code, pb.expiry_date, pb.cost_price
             FROM warehouse_stocks ws
             INNER JOIN products p ON p.id = ws.product_id
             INNER JOIN units u ON u.id = p.base_unit_id
             INNER JOIN product_batches pb ON pb.id = ws.batch_id
             WHERE ws.warehouse_id = :wh AND ws.quantity > 0
             ORDER BY p.name ASC, pb.expiry_date ASC',
            ['wh' => $warehouseId]
        );
    }

    public function createAndConfirmTransfer(int $fromWhId, int $toWhId, array $lines, string $note, bool $confirmNow, int $userId): int
    {
        if ($fromWhId <= 0 || $toWhId <= 0 || $fromWhId === $toWhId) {
            throw new RuntimeException('Kho nguồn và Kho đích phải hợp lệ và khác nhau.');
        }
        if ($lines === []) {
            throw new RuntimeException('Vui lòng chọn ít nhất 1 lô hàng để chuyển kho.');
        }

        return (int) $this->db->transaction(function () use ($fromWhId, $toWhId, $lines, $note, $confirmNow, $userId): int {
            $code = CodeGenerator::nextDailyCode('stock_transfers', 'transfer_code', 'CK', 3);

            $transferId = $this->insert([
                'transfer_code' => $code,
                'from_warehouse_id' => $fromWhId,
                'to_warehouse_id' => $toWhId,
                'transfer_date' => date('Y-m-d H:i:s'),
                'status' => 'draft',
                'note' => $note !== '' ? $note : null,
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $pid = (int) ($line['product_id'] ?? 0);
                $bid = (int) ($line['batch_id'] ?? 0);
                $qty = round((float) ($line['quantity'] ?? 0), 4);
                if ($pid <= 0 || $bid <= 0 || $qty <= 0) {
                    continue;
                }

                $baseUnitId = (int) $this->db->fetchColumn('SELECT base_unit_id FROM products WHERE id = :id LIMIT 1', ['id' => $pid]);
                $this->db->execute(
                    'INSERT INTO stock_transfer_details (stock_transfer_id, product_id, batch_id, unit_id, quantity, conversion_rate, base_quantity, note)
                     VALUES (:tid, :pid, :bid, :uid, :qty, 1.0000, :bqty, NULL)',
                    ['tid' => $transferId, 'pid' => $pid, 'bid' => $bid, 'uid' => $baseUnitId, 'qty' => $qty, 'bqty' => $qty]
                );
            }

            if ($confirmNow) {
                $this->confirmInternal($transferId, $userId);
            }

            AuditLogger::log('create', 'stock_transfers', $transferId, null, ['transfer_code' => $code], $userId);
            return $transferId;
        });
    }

    public function confirmTransfer(int $id, int $userId): void
    {
        $this->db->transaction(function () use ($id, $userId): void {
            $this->confirmInternal($id, $userId);
        });
    }

    private function confirmInternal(int $id, int $userId): void
    {
        $transfer = $this->db->fetchOne('SELECT * FROM stock_transfers WHERE id = :id FOR UPDATE', ['id' => $id]);
        if ($transfer === null || $transfer['status'] !== 'draft') {
            throw new RuntimeException('Phiếu chuyển kho không tồn tại hoặc không ở trạng thái Nháp.');
        }

        $details = $this->db->fetchAll('SELECT * FROM stock_transfer_details WHERE stock_transfer_id = :id', ['id' => $id]);
        if ($details === []) {
            throw new RuntimeException('Phiếu chuyển kho không có dòng chi tiết.');
        }

        $inventory = new Inventory();
        foreach ($details as $d) {
            $costPrice = (float) $this->db->fetchColumn('SELECT cost_price FROM product_batches WHERE id = :id', ['id' => (int) $d['batch_id']]);
            $qty = (float) $d['base_quantity'];

            $inventory->adjustStock(
                (int) $transfer['from_warehouse_id'],
                (int) $d['product_id'],
                (int) $d['batch_id'],
                -$qty,
                'transfer_out',
                'stock_transfers',
                $id,
                $transfer['transfer_code'],
                $costPrice,
                'Xuất chuyển kho theo ' . $transfer['transfer_code'],
                $userId
            );

            $inventory->adjustStock(
                (int) $transfer['to_warehouse_id'],
                (int) $d['product_id'],
                (int) $d['batch_id'],
                $qty,
                'transfer_in',
                'stock_transfers',
                $id,
                $transfer['transfer_code'],
                $costPrice,
                'Nhập chuyển kho theo ' . $transfer['transfer_code'],
                $userId
            );
        }

        $this->db->execute(
            "UPDATE stock_transfers SET status = 'completed', confirmed_by = :uid, confirmed_at = NOW() WHERE id = :id",
            ['uid' => $userId, 'id' => $id]
        );
    }
}
