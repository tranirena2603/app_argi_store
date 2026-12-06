<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model Purchase: phieu nhap hang, tao lo/HSD, xac nhan nhap kho & huy phieu dao but toan
 */
class Purchase extends Model
{
    protected string $table = 'purchase_receipts';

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
            $where[] = '(pr.receipt_code LIKE :q1 OR s.name LIKE :q2 OR s.code LIKE :q3)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
        }

        if (!empty($filters['supplier_id'])) {
            $where[] = 'pr.supplier_id = :sup_id';
            $params['sup_id'] = (int) $filters['supplier_id'];
        }

        if (!empty($filters['warehouse_id'])) {
            $where[] = 'pr.warehouse_id = :wh_id';
            $params['wh_id'] = (int) $filters['warehouse_id'];
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['draft', 'confirmed', 'cancelled'], true)) {
            $where[] = 'pr.status = :status';
            $params['status'] = $status;
        }

        if (!empty($filters['from_date'])) {
            $where[] = 'DATE(pr.receipt_date) >= :from_date';
            $params['from_date'] = (string) $filters['from_date'];
        }

        if (!empty($filters['to_date'])) {
            $where[] = 'DATE(pr.receipt_date) <= :to_date';
            $params['to_date'] = (string) $filters['to_date'];
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM purchase_receipts pr INNER JOIN suppliers s ON s.id = pr.supplier_id WHERE {$whereSql}",
            $params
        );
        $totalPages = max(1, (int) ceil($total / $perPage));

        $items = $this->db->fetchAll(
            "SELECT pr.*, s.name AS supplier_name, s.code AS supplier_code,
                    w.name AS warehouse_name, u.full_name AS created_by_name
             FROM purchase_receipts pr
             INNER JOIN suppliers s ON s.id = pr.supplier_id
             INNER JOIN warehouses w ON w.id = pr.warehouse_id
             INNER JOIN users u ON u.id = pr.created_by
             WHERE {$whereSql}
             ORDER BY pr.receipt_date DESC, pr.id DESC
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

    public function findDetail(int $id): ?array
    {
        $sql = 'SELECT pr.*,
                       s.name AS supplier_name, s.code AS supplier_code, s.phone AS supplier_phone, s.address AS supplier_address,
                       w.name AS warehouse_name, w.code AS warehouse_code,
                       st.name AS store_name, st.address AS store_address, st.phone AS store_phone,
                       u1.full_name AS created_by_name,
                       u2.full_name AS confirmed_by_name,
                       u3.full_name AS cancelled_by_name
                FROM purchase_receipts pr
                INNER JOIN suppliers s ON s.id = pr.supplier_id
                INNER JOIN warehouses w ON w.id = pr.warehouse_id
                INNER JOIN stores st ON st.id = pr.store_id
                INNER JOIN users u1 ON u1.id = pr.created_by
                LEFT JOIN users u2 ON u2.id = pr.confirmed_by
                LEFT JOIN users u3 ON u3.id = pr.cancelled_by
                WHERE pr.id = :id
                LIMIT 1';

        $receipt = $this->db->fetchOne($sql, ['id' => $id]);
        if ($receipt === null) {
            return null;
        }

        $receipt['details'] = $this->db->fetchAll(
            'SELECT pd.*, p.sku, p.name AS product_name,
                    u.name AS unit_name, bu.name AS base_unit_name
             FROM purchase_details pd
             INNER JOIN products p ON p.id = pd.product_id
             INNER JOIN units u ON u.id = pd.unit_id
             INNER JOIN units bu ON bu.id = p.base_unit_id
             WHERE pd.purchase_receipt_id = :rid
             ORDER BY pd.id ASC',
            ['rid' => $id]
        );

        $receipt['payments'] = $this->db->fetchAll(
            'SELECT pp.*, ca.name AS cash_account_name, usr.full_name AS staff_name
             FROM purchase_payments pp
             INNER JOIN cash_accounts ca ON ca.id = pp.cash_account_id
             INNER JOIN users usr ON usr.id = pp.created_by
             WHERE pp.purchase_receipt_id = :rid
             ORDER BY pp.payment_date DESC, pp.id DESC',
            ['rid' => $id]
        );

        return $receipt;
    }

    public function getProductsForPurchase(): array
    {
        $products = $this->db->fetchAll(
            "SELECT p.id, p.sku, p.barcode, p.name, p.cost_price, p.base_unit_id, p.track_batch,
                    u.name AS base_unit_name
             FROM products p
             INNER JOIN units u ON u.id = p.base_unit_id
             WHERE p.status = 'active'
             ORDER BY p.name ASC"
        );

        $unitsRows = $this->db->fetchAll(
            'SELECT pu.product_id, pu.unit_id, pu.conversion_rate, pu.is_base_unit, pu.is_default_purchase,
                    u.name AS unit_name
             FROM product_units pu
             INNER JOIN units u ON u.id = pu.unit_id
             WHERE pu.is_active = 1
             ORDER BY pu.is_default_purchase DESC, pu.is_base_unit DESC, pu.conversion_rate ASC'
        );

        $unitsByProduct = [];
        foreach ($unitsRows as $row) {
            $unitsByProduct[(int) $row['product_id']][] = [
                'unit_id' => (int) $row['unit_id'],
                'unit_name' => $row['unit_name'],
                'conversion_rate' => (float) $row['conversion_rate'],
                'is_base_unit' => (int) $row['is_base_unit'],
                'is_default_purchase' => (int) $row['is_default_purchase'],
            ];
        }

        foreach ($products as &$prod) {
            $pid = (int) $prod['id'];
            $prod['units'] = $unitsByProduct[$pid] ?? [[
                'unit_id' => (int) $prod['base_unit_id'],
                'unit_name' => $prod['base_unit_name'],
                'conversion_rate' => 1.0,
                'is_base_unit' => 1,
                'is_default_purchase' => 1,
            ]];
        }

        return $products;
    }

    public function getActiveCashAccounts(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM cash_accounts WHERE is_active = 1 ORDER BY is_default DESC, id ASC'
        );
    }

    public function createReceipt(array $header, array $items, bool $confirmNow, int $userId, int $cashAccountId = 1, string $paymentMethod = 'cash'): int
    {
        if ($items === []) {
            throw new RuntimeException('Phiếu nhập hàng phải có ít nhất 1 sản phẩm.');
        }

        return (int) $this->db->transaction(function () use ($header, $items, $confirmNow, $userId, $cashAccountId, $paymentMethod): int {
            $receiptCode = CodeGenerator::nextDailyCode('purchase_receipts', 'receipt_code', 'PN', 3);

            $subtotal = 0.0;
            $itemTaxTotal = 0.0;
            $normalizedItems = [];

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $unitId = (int) ($item['unit_id'] ?? 0);
                $qty = round((float) ($item['quantity'] ?? 0), 4);
                $unitPrice = round(max(0, (float) ($item['unit_price'] ?? 0)), 2);
                $discPct = round(max(0, min(100, (float) ($item['discount_percent'] ?? 0))), 2);
                $taxPct = round(max(0, min(100, (float) ($item['tax_percent'] ?? 0))), 2);
                $batchCode = trim((string) ($item['batch_code'] ?? ''));

                if ($productId <= 0 || $unitId <= 0 || $qty <= 0) {
                    throw new RuntimeException('Dữ liệu dòng sản phẩm nhập hàng không hợp lệ.');
                }

                $pu = $this->db->fetchOne(
                    'SELECT conversion_rate FROM product_units WHERE product_id = :pid AND unit_id = :uid LIMIT 1',
                    ['pid' => $productId, 'uid' => $unitId]
                );
                $conversionRate = $pu !== null ? (float) $pu['conversion_rate'] : 1.0;
                if ($conversionRate <= 0) {
                    $conversionRate = 1.0;
                }

                if ($batchCode === '') {
                    $batchCode = 'LOT-' . date('ymd') . '-' . $productId;
                }

                $baseQty = round($qty * $conversionRate, 4);
                $gross = round($qty * $unitPrice, 2);
                $discAmt = round($gross * ($discPct / 100), 2);
                $afterDisc = max(0.0, round($gross - $discAmt, 2));
                $taxAmt = round($afterDisc * ($taxPct / 100), 2);
                $lineTotal = round($afterDisc + $taxAmt, 2);

                $subtotal = round($subtotal + $afterDisc, 2);
                $itemTaxTotal = round($itemTaxTotal + $taxAmt, 2);

                $normalizedItems[] = [
                    'product_id' => $productId,
                    'unit_id' => $unitId,
                    'batch_code' => $batchCode,
                    'manufacture_date' => !empty($item['manufacture_date']) ? (string) $item['manufacture_date'] : null,
                    'expiry_date' => !empty($item['expiry_date']) ? (string) $item['expiry_date'] : null,
                    'quantity' => $qty,
                    'conversion_rate' => $conversionRate,
                    'base_quantity' => $baseQty,
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discPct,
                    'discount_amount' => $discAmt,
                    'tax_percent' => $taxPct,
                    'tax_amount' => $taxAmt,
                    'line_total' => $lineTotal,
                ];
            }

            $discountAmount = round(max(0, (float) ($header['discount_amount'] ?? 0)), 2);
            $totalAmount = max(0.0, round($subtotal - $discountAmount + $itemTaxTotal, 2));

            $paidAmount = round(max(0, (float) ($header['paid_amount'] ?? 0)), 2);
            if ($paidAmount > $totalAmount) {
                $paidAmount = $totalAmount;
            }
            $debtAmount = round($totalAmount - $paidAmount, 2);

            $paymentStatus = 'unpaid';
            if ($paidAmount >= $totalAmount && $totalAmount > 0) {
                $paymentStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }

            $receiptId = $this->insert([
                'receipt_code' => $receiptCode,
                'store_id' => (int) ($header['store_id'] ?? 1),
                'warehouse_id' => (int) $header['warehouse_id'],
                'supplier_id' => (int) $header['supplier_id'],
                'receipt_date' => $header['receipt_date'] ?? date('Y-m-d H:i:s'),
                'status' => 'draft',
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $itemTaxTotal,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'debt_amount' => $debtAmount,
                'payment_status' => $paymentStatus,
                'note' => $header['note'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($normalizedItems as $row) {
                $this->db->execute(
                    'INSERT INTO purchase_details
                        (purchase_receipt_id, product_id, unit_id, batch_id, batch_code, manufacture_date, expiry_date,
                         quantity, conversion_rate, base_quantity, unit_price, discount_percent, discount_amount,
                         tax_percent, tax_amount, line_total)
                     VALUES
                        (:rid, :pid, :uid, NULL, :batch_code, :mfg_date, :exp_date,
                         :qty, :rate, :base_qty, :unit_price, :disc_pct, :disc_amt,
                         :tax_pct, :tax_amt, :line_total)',
                    [
                        'rid' => $receiptId,
                        'pid' => $row['product_id'],
                        'uid' => $row['unit_id'],
                        'batch_code' => $row['batch_code'],
                        'mfg_date' => $row['manufacture_date'],
                        'exp_date' => $row['expiry_date'],
                        'qty' => $row['quantity'],
                        'rate' => $row['conversion_rate'],
                        'base_qty' => $row['base_quantity'],
                        'unit_price' => $row['unit_price'],
                        'disc_pct' => $row['discount_percent'],
                        'disc_amt' => $row['discount_amount'],
                        'tax_pct' => $row['tax_percent'],
                        'tax_amt' => $row['tax_amount'],
                        'line_total' => $row['line_total'],
                    ]
                );
            }

            AuditLogger::log('create', 'purchase_receipts', $receiptId, null, [
                'receipt_code' => $receiptCode,
                'total_amount' => $totalAmount,
                'status' => 'draft',
            ], $userId);

            if ($confirmNow) {
                $this->confirmReceiptInternal($receiptId, $userId, $cashAccountId, $paymentMethod);
            }

            return $receiptId;
        });
    }

    public function confirmReceipt(int $receiptId, int $userId, int $cashAccountId = 1, string $paymentMethod = 'cash'): void
    {
        $this->db->transaction(function () use ($receiptId, $userId, $cashAccountId, $paymentMethod): void {
            $this->confirmReceiptInternal($receiptId, $userId, $cashAccountId, $paymentMethod);
        });
    }

    private function confirmReceiptInternal(int $receiptId, int $userId, int $cashAccountId, string $paymentMethod): void
    {
        $receipt = $this->db->fetchOne(
            'SELECT * FROM purchase_receipts WHERE id = :id FOR UPDATE',
            ['id' => $receiptId]
        );

        if ($receipt === null) {
            throw new RuntimeException('Không tìm thấy phiếu nhập hàng.');
        }

        if ($receipt['status'] !== 'draft') {
            throw new RuntimeException('Chỉ có thể xác nhận phiếu nhập đang ở trạng thái Nháp.');
        }

        $details = $this->db->fetchAll(
            'SELECT * FROM purchase_details WHERE purchase_receipt_id = :rid ORDER BY id ASC',
            ['rid' => $receiptId]
        );

        if ($details === []) {
            throw new RuntimeException('Phiếu nhập không có dòng chi tiết sản phẩm.');
        }

        $inventory = new Inventory();
        $warehouseId = (int) $receipt['warehouse_id'];
        $supplierId = (int) $receipt['supplier_id'];

        foreach ($details as $line) {
            $productId = (int) $line['product_id'];
            $baseQty = (float) $line['base_quantity'];
            $lineTotal = (float) $line['line_total'];
            $unitCost = $baseQty > 0 ? round($lineTotal / $baseQty, 2) : 0.0;

            $batch = $this->db->fetchOne(
                'SELECT * FROM product_batches WHERE product_id = :pid AND batch_code = :bcode FOR UPDATE',
                ['pid' => $productId, 'bcode' => $line['batch_code']]
            );

            if ($batch === null) {
                $this->db->execute(
                    'INSERT INTO product_batches (product_id, supplier_id, batch_code, manufacture_date, expiry_date, cost_price, notes)
                     VALUES (:pid, :sid, :bcode, :mfg, :exp, :cost, :notes)',
                    [
                        'pid' => $productId,
                        'sid' => $supplierId,
                        'bcode' => $line['batch_code'],
                        'mfg' => $line['manufacture_date'],
                        'exp' => $line['expiry_date'],
                        'cost' => $unitCost,
                        'notes' => 'Nhập từ ' . $receipt['receipt_code'],
                    ]
                );
                $batchId = (int) $this->db->lastInsertId();
            } else {
                $batchId = (int) $batch['id'];
                $this->db->execute(
                    'UPDATE product_batches
                     SET cost_price = :cost,
                         manufacture_date = COALESCE(:mfg, manufacture_date),
                         expiry_date = COALESCE(:exp, expiry_date)
                     WHERE id = :id',
                    [
                        'cost' => $unitCost,
                        'mfg' => $line['manufacture_date'],
                        'exp' => $line['expiry_date'],
                        'id' => $batchId,
                    ]
                );
            }

            $this->db->execute(
                'UPDATE purchase_details SET batch_id = :bid WHERE id = :id',
                ['bid' => $batchId, 'id' => (int) $line['id']]
            );

            $inventory->adjustStock(
                $warehouseId,
                $productId,
                $batchId,
                $baseQty,
                'purchase_in',
                'purchase_receipts',
                $receiptId,
                $receipt['receipt_code'],
                $unitCost,
                'Nhập kho theo ' . $receipt['receipt_code'],
                $userId
            );

            // Cap nhat gia von san pham va ghi lich su gia neu thay doi
            $prod = $this->db->fetchOne('SELECT cost_price FROM products WHERE id = :id FOR UPDATE', ['id' => $productId]);
            if ($prod !== null && (float) $prod['cost_price'] !== $unitCost && $unitCost > 0) {
                $this->db->execute(
                    'UPDATE products SET cost_price = :cost WHERE id = :id',
                    ['cost' => $unitCost, 'id' => $productId]
                );
                $this->db->execute(
                    "INSERT INTO product_prices (product_id, product_unit_id, price_type, old_price, new_price, reason, changed_by)
                     VALUES (:pid, NULL, 'cost', :old_p, :new_p, :reason, :uid)",
                    [
                        'pid' => $productId,
                        'old_p' => (float) $prod['cost_price'],
                        'new_p' => $unitCost,
                        'reason' => 'Nhập hàng theo ' . $receipt['receipt_code'],
                        'uid' => $userId,
                    ]
                );
            }
        }

        $paidAmount = (float) $receipt['paid_amount'];
        $debtAmount = (float) $receipt['debt_amount'];
        $supplier = $this->db->fetchOne('SELECT id, name, current_debt FROM suppliers WHERE id = :id FOR UPDATE', ['id' => $supplierId]);

        if ($paidAmount > 0) {
            $account = $this->db->fetchOne(
                'SELECT * FROM cash_accounts WHERE id = :id AND is_active = 1 FOR UPDATE',
                ['id' => $cashAccountId]
            );
            if ($account === null) {
                $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1 FOR UPDATE');
            }
            if ($account === null) {
                throw new RuntimeException('Không tìm thấy tài khoản quỹ tiền hợp lệ.');
            }

            $balanceBefore = (float) $account['current_balance'];
            $balanceAfter = round($balanceBefore - $paidAmount, 2);
            if ($balanceAfter < 0) {
                throw new RuntimeException('Số dư quỹ "' . $account['name'] . '" không đủ để thanh toán (' . number_format($balanceBefore, 0, ',', '.') . ' ₫).');
            }

            $this->db->execute(
                'UPDATE cash_accounts SET current_balance = :bal WHERE id = :id',
                ['bal' => $balanceAfter, 'id' => (int) $account['id']]
            );

            $method = in_array($paymentMethod, ['cash', 'bank_transfer'], true)
                ? $paymentMethod
                : ($account['account_type'] === 'bank' ? 'bank_transfer' : 'cash');

            $this->db->execute(
                "INSERT INTO purchase_payments (purchase_receipt_id, payment_id, cash_account_id, payment_method, amount, payment_date, status, note, created_by)
                 VALUES (:rid, NULL, :ca_id, :method, :amount, NOW(), 'confirmed', :note, :uid)",
                [
                    'rid' => $receiptId,
                    'ca_id' => (int) $account['id'],
                    'method' => $method,
                    'amount' => $paidAmount,
                    'note' => 'Thanh toán khi nhập kho ' . $receipt['receipt_code'],
                    'uid' => $userId,
                ]
            );

            $txCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', 'PC', 3);
            $this->db->execute(
                "INSERT INTO cash_transactions
                    (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                     amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                 VALUES
                    (:code, :ca_id, 'out', 'purchase', 'purchase_receipts', :rid, :rcode,
                     :amount, :b_before, :b_after, NOW(), :receiver, :desc, 'confirmed', :uid)",
                [
                    'code' => $txCode,
                    'ca_id' => (int) $account['id'],
                    'rid' => $receiptId,
                    'rcode' => $receipt['receipt_code'],
                    'amount' => $paidAmount,
                    'b_before' => $balanceBefore,
                    'b_after' => $balanceAfter,
                    'receiver' => $supplier['name'] ?? 'Nhà cung cấp',
                    'desc' => 'Chi thanh toán phiếu nhập ' . $receipt['receipt_code'],
                    'uid' => $userId,
                ]
            );
        }

        if ($debtAmount > 0 && $supplier !== null) {
            $debtBefore = (float) $supplier['current_debt'];
            $debtAfter = round($debtBefore + $debtAmount, 2);

            $this->db->execute(
                'UPDATE suppliers SET current_debt = :debt WHERE id = :id',
                ['debt' => $debtAfter, 'id' => $supplierId]
            );

            $this->db->execute(
                "INSERT INTO supplier_debts
                    (supplier_id, transaction_date, reference_type, reference_id, reference_code,
                     debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                 VALUES
                    (:sid, NOW(), 'purchase_receipt', :rid, :rcode,
                     :debit, 0.00, :b_before, :b_after, :note, :uid)",
                [
                    'sid' => $supplierId,
                    'rid' => $receiptId,
                    'rcode' => $receipt['receipt_code'],
                    'debit' => $debtAmount,
                    'b_before' => $debtBefore,
                    'b_after' => $debtAfter,
                    'note' => 'Phát sinh công nợ nhập hàng ' . $receipt['receipt_code'],
                    'uid' => $userId,
                ]
            );
        }

        $this->db->execute(
            "UPDATE purchase_receipts
             SET status = 'confirmed', confirmed_by = :uid, confirmed_at = NOW()
             WHERE id = :id",
            ['uid' => $userId, 'id' => $receiptId]
        );

        AuditLogger::log('confirm', 'purchase_receipts', $receiptId, ['status' => 'draft'], [
            'status' => 'confirmed',
            'total_amount' => (float) $receipt['total_amount'],
        ], $userId);
    }

    public function cancelReceipt(int $receiptId, int $userId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Vui lòng nhập lý do hủy phiếu nhập.');
        }

        $this->db->transaction(function () use ($receiptId, $userId, $reason): void {
            $receipt = $this->db->fetchOne(
                'SELECT * FROM purchase_receipts WHERE id = :id FOR UPDATE',
                ['id' => $receiptId]
            );

            if ($receipt === null) {
                throw new RuntimeException('Không tìm thấy phiếu nhập hàng.');
            }

            if ($receipt['status'] === 'cancelled') {
                throw new RuntimeException('Phiếu nhập này đã bị hủy trước đó.');
            }

            if ($receipt['status'] === 'confirmed') {
                $details = $this->db->fetchAll(
                    'SELECT * FROM purchase_details WHERE purchase_receipt_id = :rid ORDER BY id ASC',
                    ['rid' => $receiptId]
                );

                $inventory = new Inventory();
                $warehouseId = (int) $receipt['warehouse_id'];

                foreach ($details as $line) {
                    if (empty($line['batch_id'])) {
                        continue;
                    }
                    $baseQty = (float) $line['base_quantity'];
                    $unitCost = $baseQty > 0 ? round((float) $line['line_total'] / $baseQty, 2) : 0.0;

                    $inventory->adjustStock(
                        $warehouseId,
                        (int) $line['product_id'],
                        (int) $line['batch_id'],
                        -$baseQty,
                        'purchase_cancel_out',
                        'purchase_receipts',
                        $receiptId,
                        $receipt['receipt_code'],
                        $unitCost,
                        'Hủy phiếu nhập ' . $receipt['receipt_code'] . ': ' . $reason,
                        $userId
                    );
                }

                // Dao nguoc cong no NCC neu con no tren phieu nhap
                $debtAmount = (float) $receipt['debt_amount'];
                $supplierId = (int) $receipt['supplier_id'];
                $supplier = $this->db->fetchOne('SELECT id, name, current_debt FROM suppliers WHERE id = :id FOR UPDATE', ['id' => $supplierId]);

                if ($debtAmount > 0 && $supplier !== null) {
                    $debtBefore = (float) $supplier['current_debt'];
                    $debtAfter = max(0.0, round($debtBefore - $debtAmount, 2));

                    $this->db->execute(
                        'UPDATE suppliers SET current_debt = :debt WHERE id = :id',
                        ['debt' => $debtAfter, 'id' => $supplierId]
                    );

                    $this->db->execute(
                        "INSERT INTO supplier_debts
                            (supplier_id, transaction_date, reference_type, reference_id, reference_code,
                             debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                         VALUES
                            (:sid, NOW(), 'purchase_cancel', :rid, :rcode,
                             0.00, :credit, :b_before, :b_after, :note, :uid)",
                        [
                            'sid' => $supplierId,
                            'rid' => $receiptId,
                            'rcode' => $receipt['receipt_code'],
                            'credit' => $debtAmount,
                            'b_before' => $debtBefore,
                            'b_after' => $debtAfter,
                            'note' => 'Giảm nợ do hủy phiếu nhập ' . $receipt['receipt_code'],
                            'uid' => $userId,
                        ]
                    );
                }

                // Hoan lai tien da thanh toan vao quy
                $payments = $this->db->fetchAll(
                    "SELECT * FROM purchase_payments WHERE purchase_receipt_id = :rid AND status = 'confirmed' FOR UPDATE",
                    ['rid' => $receiptId]
                );

                foreach ($payments as $pay) {
                    $payAmt = (float) $pay['amount'];
                    $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE id = :id FOR UPDATE', ['id' => (int) $pay['cash_account_id']]);
                    if ($account !== null && $payAmt > 0) {
                        $bBefore = (float) $account['current_balance'];
                        $bAfter = round($bBefore + $payAmt, 2);

                        $this->db->execute(
                            'UPDATE cash_accounts SET current_balance = :bal WHERE id = :id',
                            ['bal' => $bAfter, 'id' => (int) $account['id']]
                        );

                        $txCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', 'PT', 3);
                        $this->db->execute(
                            "INSERT INTO cash_transactions
                                (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                                 amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                             VALUES
                                (:code, :ca_id, 'in', 'other_in', 'purchase_receipts', :rid, :rcode,
                                 :amount, :b_before, :b_after, NOW(), :payer, :desc, 'confirmed', :uid)",
                            [
                                'code' => $txCode,
                                'ca_id' => (int) $account['id'],
                                'rid' => $receiptId,
                                'rcode' => $receipt['receipt_code'],
                                'amount' => $payAmt,
                                'b_before' => $bBefore,
                                'b_after' => $bAfter,
                                'payer' => $supplier['name'] ?? 'Nhà cung cấp',
                                'desc' => 'Hoàn tiền hủy phiếu nhập ' . $receipt['receipt_code'],
                                'uid' => $userId,
                            ]
                        );
                    }

                    $this->db->execute(
                        "UPDATE purchase_payments SET status = 'cancelled' WHERE id = :id",
                        ['id' => (int) $pay['id']]
                    );
                }
            }

            $this->db->execute(
                "UPDATE purchase_receipts
                 SET status = 'cancelled', cancelled_by = :uid, cancelled_at = NOW(), cancel_reason = :reason
                 WHERE id = :id",
                ['uid' => $userId, 'reason' => $reason, 'id' => $receiptId]
            );

            AuditLogger::log('cancel', 'purchase_receipts', $receiptId, ['status' => $receipt['status']], [
                'status' => 'cancelled',
                'cancel_reason' => $reason,
            ], $userId);
        });
    }
}
