<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model ReturnOrder: xu ly Tra hang khach hang (good/damaged/expired) & Tra hang NCC
 */
class ReturnOrder extends Model
{
    protected string $table = 'sales_returns';

    public function getSalesReturns(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        return $this->db->fetchAll(
            "SELECT sr.*, s.invoice_code, COALESCE(c.name, 'Khách lẻ') AS customer_name,
                    w.name AS warehouse_name, u.full_name AS staff_name
             FROM sales_returns sr
             INNER JOIN sales s ON s.id = sr.sale_id
             LEFT JOIN customers c ON c.id = sr.customer_id
             INNER JOIN warehouses w ON w.id = sr.warehouse_id
             INNER JOIN users u ON u.id = sr.created_by
             ORDER BY sr.return_date DESC, sr.id DESC
             LIMIT {$limit}"
        );
    }

    public function getPurchaseReturns(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        return $this->db->fetchAll(
            "SELECT prt.*, pr.receipt_code, sup.name AS supplier_name,
                    w.name AS warehouse_name, u.full_name AS staff_name
             FROM purchase_returns prt
             INNER JOIN purchase_receipts pr ON pr.id = prt.purchase_receipt_id
             INNER JOIN suppliers sup ON sup.id = prt.supplier_id
             INNER JOIN warehouses w ON w.id = prt.warehouse_id
             INNER JOIN users u ON u.id = prt.created_by
             ORDER BY prt.return_date DESC, prt.id DESC
             LIMIT {$limit}"
        );
    }

    public function getCompletedSalesForReturn(): array
    {
        return $this->db->fetchAll(
            "SELECT s.id, s.invoice_code, s.sale_date, s.total_amount, s.debt_amount,
                    COALESCE(c.name, 'Khách lẻ') AS customer_name
             FROM sales s
             LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.status = 'completed'
             ORDER BY s.sale_date DESC, s.id DESC
             LIMIT 100"
        );
    }

    public function getConfirmedPurchasesForReturn(): array
    {
        return $this->db->fetchAll(
            "SELECT pr.id, pr.receipt_code, pr.receipt_date, pr.total_amount, pr.debt_amount,
                    sup.name AS supplier_name
             FROM purchase_receipts pr
             INNER JOIN suppliers sup ON sup.id = pr.supplier_id
             WHERE pr.status = 'confirmed'
             ORDER BY pr.receipt_date DESC, pr.id DESC
             LIMIT 100"
        );
    }

    public function findSalesReturnDetail(int $id): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT sr.*, s.invoice_code, COALESCE(c.name, 'Khách lẻ') AS customer_name,
                    w.name AS warehouse_name, u.full_name AS staff_name
             FROM sales_returns sr
             INNER JOIN sales s ON s.id = sr.sale_id
             LEFT JOIN customers c ON c.id = sr.customer_id
             INNER JOIN warehouses w ON w.id = sr.warehouse_id
             INNER JOIN users u ON u.id = sr.created_by
             WHERE sr.id = :id
             LIMIT 1",
            ['id' => $id]
        );
        if ($row === null) {
            return null;
        }

        $row['details'] = $this->db->fetchAll(
            'SELECT srd.*, p.sku, p.name AS product_name, u.name AS unit_name, pb.batch_code
             FROM sales_return_details srd
             INNER JOIN products p ON p.id = srd.product_id
             INNER JOIN units u ON u.id = srd.unit_id
             INNER JOIN product_batches pb ON pb.id = srd.batch_id
             WHERE srd.sales_return_id = :id',
            ['id' => $id]
        );

        return $row;
    }

    public function findPurchaseReturnDetail(int $id): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT prt.*, pr.receipt_code, sup.name AS supplier_name,
                    w.name AS warehouse_name, u.full_name AS staff_name
             FROM purchase_returns prt
             INNER JOIN purchase_receipts pr ON pr.id = prt.purchase_receipt_id
             INNER JOIN suppliers sup ON sup.id = prt.supplier_id
             INNER JOIN warehouses w ON w.id = prt.warehouse_id
             INNER JOIN users u ON u.id = prt.created_by
             WHERE prt.id = :id
             LIMIT 1",
            ['id' => $id]
        );
        if ($row === null) {
            return null;
        }

        $row['details'] = $this->db->fetchAll(
            'SELECT prd.*, p.sku, p.name AS product_name, u.name AS unit_name, pb.batch_code
             FROM purchase_return_details prd
             INNER JOIN products p ON p.id = prd.product_id
             INNER JOIN units u ON u.id = prd.unit_id
             INNER JOIN product_batches pb ON pb.id = prd.batch_id
             WHERE prd.purchase_return_id = :id',
            ['id' => $id]
        );

        return $row;
    }

    public function createSalesReturn(int $saleId, array $returnLines, string $refundMethod, int $cashAccountId, string $reason, int $userId): int
    {
        if ($returnLines === []) {
            throw new RuntimeException('Vui lòng chọn ít nhất 1 sản phẩm trả lại.');
        }

        return (int) $this->db->transaction(function () use ($saleId, $returnLines, $refundMethod, $cashAccountId, $reason, $userId): int {
            $sale = $this->db->fetchOne("SELECT * FROM sales WHERE id = :id AND status = 'completed' FOR UPDATE", ['id' => $saleId]);
            if ($sale === null) {
                throw new RuntimeException('Hóa đơn gốc không tồn tại hoặc không ở trạng thái hoàn tất.');
            }

            $returnCode = CodeGenerator::nextDailyCode('sales_returns', 'return_code', 'THK', 3);
            $totalAmount = 0.0;
            $normalizedLines = [];

            foreach ($returnLines as $item) {
                $saleDetailId = (int) ($item['sale_detail_id'] ?? 0);
                $retQty = round((float) ($item['quantity'] ?? 0), 4);
                $condition = in_array($item['condition_status'] ?? 'good', ['good', 'damaged', 'expired'], true)
                    ? (string) $item['condition_status']
                    : 'good';

                if ($saleDetailId <= 0 || $retQty <= 0) {
                    continue;
                }

                $sd = $this->db->fetchOne(
                    'SELECT * FROM sale_details WHERE id = :id AND sale_id = :sid FOR UPDATE',
                    ['id' => $saleDetailId, 'sid' => $saleId]
                );
                if ($sd === null) {
                    throw new RuntimeException('Dòng hóa đơn gốc không hợp lệ.');
                }

                $alreadyReturned = (float) $this->db->fetchColumn(
                    "SELECT COALESCE(SUM(srd.quantity), 0)
                     FROM sales_return_details srd
                     INNER JOIN sales_returns sr ON sr.id = srd.sales_return_id
                     WHERE srd.sale_detail_id = :sd_id AND sr.status = 'completed'",
                    ['sd_id' => $saleDetailId]
                );

                $maxReturnable = round((float) $sd['quantity'] - $alreadyReturned, 4);
                if ($retQty > $maxReturnable + 0.0001) {
                    throw new RuntimeException('Số lượng trả vượt quá số lượng đã mua còn lại trên hóa đơn.');
                }

                $convRate = (float) $sd['conversion_rate'];
                $baseQty = round($retQty * $convRate, 4);
                $effectiveUnitPrice = (float) $sd['quantity'] > 0
                    ? round((float) $sd['line_total'] / (float) $sd['quantity'], 2)
                    : (float) $sd['unit_price'];
                $lineTotal = round($retQty * $effectiveUnitPrice, 2);
                $totalAmount = round($totalAmount + $lineTotal, 2);

                $normalizedLines[] = [
                    'sale_detail_id' => $saleDetailId,
                    'product_id' => (int) $sd['product_id'],
                    'batch_id' => (int) $sd['batch_id'],
                    'unit_id' => (int) $sd['unit_id'],
                    'quantity' => $retQty,
                    'conversion_rate' => $convRate,
                    'base_quantity' => $baseQty,
                    'unit_price' => $effectiveUnitPrice,
                    'cost_price' => (float) $sd['cost_price'],
                    'line_total' => $lineTotal,
                    'condition_status' => $condition,
                ];
            }

            if ($normalizedLines === []) {
                throw new RuntimeException('Số lượng trả phải lớn hơn 0.');
            }

            $customerId = $sale['customer_id'] !== null ? (int) $sale['customer_id'] : null;
            $customer = $customerId !== null
                ? $this->db->fetchOne('SELECT * FROM customers WHERE id = :id FOR UPDATE', ['id' => $customerId])
                : null;

            $debtReduced = 0.0;
            $refundCash = 0.0;

            if ($refundMethod === 'reduce_debt') {
                if ($customer === null || (float) $customer['current_debt'] <= 0) {
                    throw new RuntimeException('Khách hàng không có công nợ để khấu trừ.');
                }
                $debtReduced = min($totalAmount, (float) $customer['current_debt']);
                $refundCash = round($totalAmount - $debtReduced, 2);
                if ($refundCash > 0) {
                    $refundMethod = 'mixed';
                }
            } elseif ($refundMethod === 'mixed') {
                $custDebt = $customer !== null ? (float) $customer['current_debt'] : 0.0;
                $debtReduced = min($totalAmount, $custDebt);
                $refundCash = round($totalAmount - $debtReduced, 2);
            } else {
                $refundCash = $totalAmount;
            }

            $this->db->execute(
                "INSERT INTO sales_returns
                    (return_code, sale_id, store_id, warehouse_id, customer_id, return_date, status, total_amount,
                     refund_method, cash_account_id, refund_amount, debt_reduced_amount, reason, created_by, confirmed_by, confirmed_at)
                 VALUES
                    (:code, :sid, :store_id, :wh_id, :cid, NOW(), 'completed', :total,
                     :rmethod, :ca_id, :refund_amt, :debt_red, :reason, :uid, :uid2, NOW())",
                [
                    'code' => $returnCode,
                    'sid' => $saleId,
                    'store_id' => (int) $sale['store_id'],
                    'wh_id' => (int) $sale['warehouse_id'],
                    'cid' => $customerId,
                    'total' => $totalAmount,
                    'rmethod' => $refundMethod,
                    'ca_id' => $refundCash > 0 ? $cashAccountId : null,
                    'refund_amt' => $refundCash,
                    'debt_red' => $debtReduced,
                    'reason' => $reason !== '' ? $reason : 'Khách trả hàng',
                    'uid' => $userId,
                    'uid2' => $userId,
                ]
            );
            $returnId = (int) $this->db->lastInsertId();

            $inventory = new Inventory();
            foreach ($normalizedLines as $line) {
                $this->db->execute(
                    'INSERT INTO sales_return_details
                        (sales_return_id, sale_detail_id, product_id, batch_id, unit_id, quantity, conversion_rate, base_quantity,
                         unit_price, cost_price, line_total, condition_status)
                     VALUES
                        (:ret_id, :sd_id, :pid, :bid, :uid, :qty, :rate, :base_qty, :uprice, :cprice, :ltotal, :cond)',
                    [
                        'ret_id' => $returnId,
                        'sd_id' => $line['sale_detail_id'],
                        'pid' => $line['product_id'],
                        'bid' => $line['batch_id'],
                        'uid' => $line['unit_id'],
                        'qty' => $line['quantity'],
                        'rate' => $line['conversion_rate'],
                        'base_qty' => $line['base_quantity'],
                        'uprice' => $line['unit_price'],
                        'cprice' => $line['cost_price'],
                        'ltotal' => $line['line_total'],
                        'cond' => $line['condition_status'],
                    ]
                );

                // Chi nhap lai kho ban tiep neu tinh trang hang la 'good'
                if ($line['condition_status'] === 'good') {
                    $inventory->adjustStock(
                        (int) $sale['warehouse_id'],
                        $line['product_id'],
                        $line['batch_id'],
                        $line['base_quantity'],
                        'sale_return_in',
                        'sales_returns',
                        $returnId,
                        $returnCode,
                        $line['cost_price'],
                        'Khách trả hàng tốt nhập lại kho theo ' . $returnCode,
                        $userId
                    );
                }
            }

            if ($debtReduced > 0 && $customer !== null) {
                $dBefore = (float) $customer['current_debt'];
                $dAfter = max(0.0, round($dBefore - $debtReduced, 2));
                $this->db->execute('UPDATE customers SET current_debt = :debt WHERE id = :id', ['debt' => $dAfter, 'id' => $customerId]);
                $this->db->execute(
                    "INSERT INTO customer_debts
                        (customer_id, transaction_date, reference_type, reference_id, reference_code,
                         debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                     VALUES
                        (:cid, NOW(), 'sales_return', :rid, :rcode,
                         0.00, :credit, :b_before, :b_after, :note, :uid)",
                    [
                        'cid' => $customerId,
                        'rid' => $returnId,
                        'rcode' => $returnCode,
                        'credit' => $debtReduced,
                        'b_before' => $dBefore,
                        'b_after' => $dAfter,
                        'note' => 'Giảm nợ do khách trả hàng ' . $returnCode,
                        'uid' => $userId,
                    ]
                );
            }

            if ($refundCash > 0) {
                $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE id = :id AND is_active = 1 FOR UPDATE', ['id' => $cashAccountId]);
                if ($account === null) {
                    $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1 FOR UPDATE');
                }
                if ($account === null) {
                    throw new RuntimeException('Không tìm thấy tài khoản quỹ hoàn tiền.');
                }

                $bBefore = (float) $account['current_balance'];
                $bAfter = round($bBefore - $refundCash, 2);
                if ($bAfter < 0) {
                    throw new RuntimeException('Số dư quỹ "' . $account['name'] . '" không đủ để hoàn tiền cho khách.');
                }

                $this->db->execute('UPDATE cash_accounts SET current_balance = :bal WHERE id = :id', ['bal' => $bAfter, 'id' => (int) $account['id']]);
                $txCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', 'PC', 3);
                $this->db->execute(
                    "INSERT INTO cash_transactions
                        (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                         amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                     VALUES
                        (:code, :ca_id, 'out', 'sales_return', 'sales_returns', :rid, :rcode,
                         :amount, :b_before, :b_after, NOW(), :receiver, :desc, 'confirmed', :uid)",
                    [
                        'code' => $txCode,
                        'ca_id' => (int) $account['id'],
                        'rid' => $returnId,
                        'rcode' => $returnCode,
                        'amount' => $refundCash,
                        'b_before' => $bBefore,
                        'b_after' => $bAfter,
                        'receiver' => $customer['name'] ?? 'Khách lẻ',
                        'desc' => 'Chi hoàn tiền khách trả hàng ' . $returnCode,
                        'uid' => $userId,
                    ]
                );
            }

            AuditLogger::log('create', 'sales_returns', $returnId, null, [
                'return_code' => $returnCode,
                'sale_id' => $saleId,
                'total_amount' => $totalAmount,
            ], $userId);

            return $returnId;
        });
    }

    public function createPurchaseReturn(int $receiptId, array $returnLines, string $settlementMethod, int $cashAccountId, string $reason, int $userId): int
    {
        if ($returnLines === []) {
            throw new RuntimeException('Vui lòng chọn ít nhất 1 sản phẩm trả lại nhà cung cấp.');
        }

        return (int) $this->db->transaction(function () use ($receiptId, $returnLines, $settlementMethod, $cashAccountId, $reason, $userId): int {
            $receipt = $this->db->fetchOne("SELECT * FROM purchase_receipts WHERE id = :id AND status = 'confirmed' FOR UPDATE", ['id' => $receiptId]);
            if ($receipt === null) {
                throw new RuntimeException('Phiếu nhập gốc không tồn tại hoặc chưa xác nhận nhập kho.');
            }

            $returnCode = CodeGenerator::nextDailyCode('purchase_returns', 'return_code', 'THN', 3);
            $totalAmount = 0.0;
            $normalizedLines = [];

            foreach ($returnLines as $item) {
                $pDetailId = (int) ($item['purchase_detail_id'] ?? 0);
                $retQty = round((float) ($item['quantity'] ?? 0), 4);
                if ($pDetailId <= 0 || $retQty <= 0) {
                    continue;
                }

                $pd = $this->db->fetchOne(
                    'SELECT * FROM purchase_details WHERE id = :id AND purchase_receipt_id = :rid FOR UPDATE',
                    ['id' => $pDetailId, 'rid' => $receiptId]
                );
                if ($pd === null || empty($pd['batch_id'])) {
                    throw new RuntimeException('Dòng phiếu nhập gốc không hợp lệ.');
                }

                $alreadyReturned = (float) $this->db->fetchColumn(
                    "SELECT COALESCE(SUM(prd.quantity), 0)
                     FROM purchase_return_details prd
                     INNER JOIN purchase_returns prt ON prt.id = prd.purchase_return_id
                     WHERE prd.purchase_detail_id = :pd_id AND prt.status = 'completed'",
                    ['pd_id' => $pDetailId]
                );

                $maxReturnable = round((float) $pd['quantity'] - $alreadyReturned, 4);
                if ($retQty > $maxReturnable + 0.0001) {
                    throw new RuntimeException('Số lượng trả NCC vượt quá số lượng đã nhập còn lại.');
                }

                $convRate = (float) $pd['conversion_rate'];
                $baseQty = round($retQty * $convRate, 4);
                $unitPrice = (float) $pd['quantity'] > 0
                    ? round((float) $pd['line_total'] / (float) $pd['quantity'], 2)
                    : (float) $pd['unit_price'];
                $lineTotal = round($retQty * $unitPrice, 2);
                $totalAmount = round($totalAmount + $lineTotal, 2);

                $normalizedLines[] = [
                    'purchase_detail_id' => $pDetailId,
                    'product_id' => (int) $pd['product_id'],
                    'batch_id' => (int) $pd['batch_id'],
                    'unit_id' => (int) $pd['unit_id'],
                    'quantity' => $retQty,
                    'conversion_rate' => $convRate,
                    'base_quantity' => $baseQty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'unit_cost' => $baseQty > 0 ? round($lineTotal / $baseQty, 2) : 0.0,
                ];
            }

            if ($normalizedLines === []) {
                throw new RuntimeException('Số lượng trả NCC phải lớn hơn 0.');
            }

            $supplierId = (int) $receipt['supplier_id'];
            $supplier = $this->db->fetchOne('SELECT * FROM suppliers WHERE id = :id FOR UPDATE', ['id' => $supplierId]);

            $debtReduced = 0.0;
            $refundReceived = 0.0;
            $suppDebt = $supplier !== null ? (float) $supplier['current_debt'] : 0.0;

            if ($settlementMethod === 'reduce_debt') {
                $debtReduced = min($totalAmount, $suppDebt);
                $refundReceived = round($totalAmount - $debtReduced, 2);
                if ($refundReceived > 0) {
                    $settlementMethod = 'mixed';
                }
            } elseif ($settlementMethod === 'mixed') {
                $debtReduced = min($totalAmount, $suppDebt);
                $refundReceived = round($totalAmount - $debtReduced, 2);
            } else {
                $refundReceived = $totalAmount;
            }

            $this->db->execute(
                "INSERT INTO purchase_returns
                    (return_code, purchase_receipt_id, store_id, warehouse_id, supplier_id, return_date, status, total_amount,
                     settlement_method, cash_account_id, refund_received_amount, debt_reduced_amount, reason, created_by, confirmed_by, confirmed_at)
                 VALUES
                    (:code, :rid, :store_id, :wh_id, :sid, NOW(), 'completed', :total,
                     :smethod, :ca_id, :refund_rec, :debt_red, :reason, :uid, :uid2, NOW())",
                [
                    'code' => $returnCode,
                    'rid' => $receiptId,
                    'store_id' => (int) $receipt['store_id'],
                    'wh_id' => (int) $receipt['warehouse_id'],
                    'sid' => $supplierId,
                    'total' => $totalAmount,
                    'smethod' => $settlementMethod,
                    'ca_id' => $refundReceived > 0 ? $cashAccountId : null,
                    'refund_rec' => $refundReceived,
                    'debt_red' => $debtReduced,
                    'reason' => $reason !== '' ? $reason : 'Trả hàng nhà cung cấp',
                    'uid' => $userId,
                    'uid2' => $userId,
                ]
            );
            $returnId = (int) $this->db->lastInsertId();

            $inventory = new Inventory();
            foreach ($normalizedLines as $line) {
                $this->db->execute(
                    'INSERT INTO purchase_return_details
                        (purchase_return_id, purchase_detail_id, product_id, batch_id, unit_id, quantity, conversion_rate, base_quantity, unit_price, line_total, reason)
                     VALUES
                        (:ret_id, :pd_id, :pid, :bid, :uid, :qty, :rate, :base_qty, :uprice, :ltotal, :reason)',
                    [
                        'ret_id' => $returnId,
                        'pd_id' => $line['purchase_detail_id'],
                        'pid' => $line['product_id'],
                        'bid' => $line['batch_id'],
                        'uid' => $line['unit_id'],
                        'qty' => $line['quantity'],
                        'rate' => $line['conversion_rate'],
                        'base_qty' => $line['base_quantity'],
                        'uprice' => $line['unit_price'],
                        'ltotal' => $line['line_total'],
                        'reason' => $reason !== '' ? $reason : null,
                    ]
                );

                $inventory->adjustStock(
                    (int) $receipt['warehouse_id'],
                    $line['product_id'],
                    $line['batch_id'],
                    -$line['base_quantity'],
                    'purchase_return_out',
                    'purchase_returns',
                    $returnId,
                    $returnCode,
                    $line['unit_cost'],
                    'Xuất trả hàng NCC theo ' . $returnCode,
                    $userId
                );
            }

            if ($debtReduced > 0 && $supplier !== null) {
                $dBefore = (float) $supplier['current_debt'];
                $dAfter = max(0.0, round($dBefore - $debtReduced, 2));
                $this->db->execute('UPDATE suppliers SET current_debt = :debt WHERE id = :id', ['debt' => $dAfter, 'id' => $supplierId]);
                $this->db->execute(
                    "INSERT INTO supplier_debts
                        (supplier_id, transaction_date, reference_type, reference_id, reference_code,
                         debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                     VALUES
                        (:sid, NOW(), 'purchase_return', :rid, :rcode,
                         0.00, :credit, :b_before, :b_after, :note, :uid)",
                    [
                        'sid' => $supplierId,
                        'rid' => $returnId,
                        'rcode' => $returnCode,
                        'credit' => $debtReduced,
                        'b_before' => $dBefore,
                        'b_after' => $dAfter,
                        'note' => 'Giảm nợ NCC do trả hàng ' . $returnCode,
                        'uid' => $userId,
                    ]
                );
            }

            if ($refundReceived > 0) {
                $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE id = :id AND is_active = 1 FOR UPDATE', ['id' => $cashAccountId]);
                if ($account === null) {
                    $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1 FOR UPDATE');
                }
                if ($account !== null) {
                    $bBefore = (float) $account['current_balance'];
                    $bAfter = round($bBefore + $refundReceived, 2);
                    $this->db->execute('UPDATE cash_accounts SET current_balance = :bal WHERE id = :id', ['bal' => $bAfter, 'id' => (int) $account['id']]);
                    $txCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', 'PT', 3);
                    $this->db->execute(
                        "INSERT INTO cash_transactions
                            (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                             amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                         VALUES
                            (:code, :ca_id, 'in', 'purchase_return', 'purchase_returns', :rid, :rcode,
                             :amount, :b_before, :b_after, NOW(), :payer, :desc, 'confirmed', :uid)",
                        [
                            'code' => $txCode,
                            'ca_id' => (int) $account['id'],
                            'rid' => $returnId,
                            'rcode' => $returnCode,
                            'amount' => $refundReceived,
                            'b_before' => $bBefore,
                            'b_after' => $bAfter,
                            'payer' => $supplier['name'] ?? 'Nhà cung cấp',
                            'desc' => 'Thu hoàn tiền trả hàng NCC ' . $returnCode,
                            'uid' => $userId,
                        ]
                    );
                }
            }

            AuditLogger::log('create', 'purchase_returns', $returnId, null, [
                'return_code' => $returnCode,
                'purchase_receipt_id' => $receiptId,
                'total_amount' => $totalAmount,
            ], $userId);

            return $returnId;
        });
    }
}
