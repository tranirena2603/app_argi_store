<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model Sale: ban hang POS da DVT, tu dong xuat kho FEFO, thanh toan hon hop/ban chiu & huy hoa don
 */
class Sale extends Model
{
    protected string $table = 'sales';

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
            $where[] = '(s.invoice_code LIKE :q1 OR c.name LIKE :q2 OR c.phone LIKE :q3)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
        }

        if (!empty($filters['warehouse_id'])) {
            $where[] = 's.warehouse_id = :wh_id';
            $params['wh_id'] = (int) $filters['warehouse_id'];
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['draft', 'completed', 'cancelled'], true)) {
            $where[] = 's.status = :status';
            $params['status'] = $status;
        }

        $payStatus = (string) ($filters['payment_status'] ?? '');
        if (in_array($payStatus, ['unpaid', 'partial', 'paid'], true)) {
            $where[] = 's.payment_status = :pstatus';
            $params['pstatus'] = $payStatus;
        }

        if (!empty($filters['from_date'])) {
            $where[] = 'DATE(s.sale_date) >= :from_date';
            $params['from_date'] = (string) $filters['from_date'];
        }

        if (!empty($filters['to_date'])) {
            $where[] = 'DATE(s.sale_date) <= :to_date';
            $params['to_date'] = (string) $filters['to_date'];
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM sales s LEFT JOIN customers c ON c.id = s.customer_id WHERE {$whereSql}",
            $params
        );
        $totalPages = max(1, (int) ceil($total / $perPage));

        $items = $this->db->fetchAll(
            "SELECT s.*,
                    COALESCE(c.name, 'Khách lẻ') AS customer_name,
                    c.code AS customer_code,
                    w.name AS warehouse_name,
                    u.full_name AS staff_name
             FROM sales s
             LEFT JOIN customers c ON c.id = s.customer_id
             INNER JOIN warehouses w ON w.id = s.warehouse_id
             INNER JOIN users u ON u.id = s.created_by
             WHERE {$whereSql}
             ORDER BY s.sale_date DESC, s.id DESC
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
        $sql = "SELECT s.*,
                       COALESCE(c.name, 'Khách lẻ') AS customer_name,
                       c.code AS customer_code, c.phone AS customer_phone, c.address AS customer_address,
                       c.growing_area, c.crop_type,
                       w.name AS warehouse_name,
                       st.name AS store_name, st.address AS store_address, st.phone AS store_phone,
                       st.tax_code AS store_tax_code, st.invoice_footer,
                       u1.full_name AS staff_name,
                       u2.full_name AS cancelled_by_name
                FROM sales s
                LEFT JOIN customers c ON c.id = s.customer_id
                INNER JOIN warehouses w ON w.id = s.warehouse_id
                INNER JOIN stores st ON st.id = s.store_id
                INNER JOIN users u1 ON u1.id = s.created_by
                LEFT JOIN users u2 ON u2.id = s.cancelled_by
                WHERE s.id = :id
                LIMIT 1";

        $sale = $this->db->fetchOne($sql, ['id' => $id]);
        if ($sale === null) {
            return null;
        }

        $sale['details'] = $this->db->fetchAll(
            'SELECT sd.*, p.sku, p.name AS product_name,
                    u.name AS unit_name, bu.name AS base_unit_name,
                    pb.batch_code, pb.expiry_date
             FROM sale_details sd
             INNER JOIN products p ON p.id = sd.product_id
             INNER JOIN units u ON u.id = sd.unit_id
             INNER JOIN units bu ON bu.id = p.base_unit_id
             INNER JOIN product_batches pb ON pb.id = sd.batch_id
             WHERE sd.sale_id = :sid
             ORDER BY sd.id ASC',
            ['sid' => $id]
        );

        $sale['payments'] = $this->db->fetchAll(
            'SELECT sp.*, ca.name AS cash_account_name, usr.full_name AS staff_name
             FROM sale_payments sp
             INNER JOIN cash_accounts ca ON ca.id = sp.cash_account_id
             INNER JOIN users usr ON usr.id = sp.created_by
             WHERE sp.sale_id = :sid
             ORDER BY sp.payment_date DESC, sp.id DESC',
            ['sid' => $id]
        );

        return $sale;
    }

    public function searchPosProducts(int $warehouseId, string $keyword = '', bool $allowExpired = false): array
    {
        $expiryFilter = $allowExpired ? '' : 'AND (pb.expiry_date IS NULL OR pb.expiry_date >= CURDATE())';
        $where = ["p.status = 'active'"];
        $params = ['wh_id' => $warehouseId];

        $q = trim($keyword);
        if ($q !== '') {
            $kw = '%' . $q . '%';
            $where[] = '(p.sku LIKE :q1 OR p.barcode LIKE :q2 OR p.name LIKE :q3 OR p.active_ingredient LIKE :q4 OR EXISTS (SELECT 1 FROM product_units pu2 WHERE pu2.product_id = p.id AND pu2.barcode LIKE :q5))';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
            $params['q4'] = $kw;
            $params['q5'] = $kw;
        }

        $whereSql = implode(' AND ', $where);
        $products = $this->db->fetchAll(
            "SELECT p.id, p.sku, p.barcode, p.name, p.active_ingredient, p.retail_price, p.base_unit_id,
                    u.name AS base_unit_name,
                    COALESCE((
                        SELECT SUM(ws.quantity)
                        FROM warehouse_stocks ws
                        INNER JOIN product_batches pb ON pb.id = ws.batch_id
                        WHERE ws.warehouse_id = :wh_id
                          AND ws.product_id = p.id
                          AND ws.quantity > 0
                          {$expiryFilter}
                    ), 0) AS available_stock
             FROM products p
             INNER JOIN units u ON u.id = p.base_unit_id
             WHERE {$whereSql}
             ORDER BY available_stock DESC, p.name ASC
             LIMIT 40",
            $params
        );

        if ($products === []) {
            return [];
        }

        $unitsRows = $this->db->fetchAll(
            'SELECT pu.product_id, pu.unit_id, pu.conversion_rate, pu.barcode, pu.sale_price,
                    pu.is_base_unit, pu.is_default_sale, u.name AS unit_name
             FROM product_units pu
             INNER JOIN units u ON u.id = pu.unit_id
             WHERE pu.is_active = 1
             ORDER BY pu.is_default_sale DESC, pu.is_base_unit DESC, pu.conversion_rate ASC'
        );

        $unitsByProduct = [];
        foreach ($unitsRows as $row) {
            $unitsByProduct[(int) $row['product_id']][] = [
                'unit_id' => (int) $row['unit_id'],
                'unit_name' => $row['unit_name'],
                'conversion_rate' => (float) $row['conversion_rate'],
                'barcode' => $row['barcode'],
                'sale_price' => (float) $row['sale_price'],
                'is_base_unit' => (int) $row['is_base_unit'],
                'is_default_sale' => (int) $row['is_default_sale'],
            ];
        }

        foreach ($products as &$prod) {
            $pid = (int) $prod['id'];
            $prod['available_stock'] = (float) $prod['available_stock'];
            $prod['units'] = $unitsByProduct[$pid] ?? [[
                'unit_id' => (int) $prod['base_unit_id'],
                'unit_name' => $prod['base_unit_name'],
                'conversion_rate' => 1.0,
                'barcode' => $prod['barcode'],
                'sale_price' => (float) $prod['retail_price'],
                'is_base_unit' => 1,
                'is_default_sale' => 1,
            ]];
        }

        return $products;
    }

    public function getActiveCustomers(): array
    {
        return $this->db->fetchAll(
            'SELECT id, code, name, phone, customer_type, credit_limit, current_debt, is_walk_in
             FROM customers
             WHERE is_active = 1
             ORDER BY is_walk_in DESC, name ASC'
        );
    }

    /**
     * Tao hoa don POS & tu dong xuat kho FEFO trong 1 DB Transaction
     */
    public function createSale(array $payload, int $userId): int
    {
        $items = $payload['items'] ?? [];
        if (!is_array($items) || $items === []) {
            throw new RuntimeException('Giỏ hàng đang trống. Vui lòng chọn ít nhất 1 sản phẩm.');
        }

        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        if ($warehouseId <= 0) {
            throw new RuntimeException('Vui lòng chọn kho xuất hàng.');
        }

        $storeId = (int) ($payload['store_id'] ?? 1);
        $customerId = !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null;
        $discountType = ($payload['discount_type'] ?? 'amount') === 'percent' ? 'percent' : 'amount';
        $discountValue = max(0.0, round((float) ($payload['discount_value'] ?? 0), 2));
        $taxPercent = max(0.0, min(100.0, round((float) ($payload['tax_percent'] ?? 0), 2)));
        $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
        if (!in_array($paymentMethod, ['cash', 'bank_transfer', 'mixed', 'credit'], true)) {
            $paymentMethod = 'cash';
        }
        $note = trim((string) ($payload['note'] ?? ''));

        $settingModel = new Setting();
        $allowExpired = (string) $settingModel->getValue('allow_sell_expired', '0') === '1';

        return (int) $this->db->transaction(function () use (
            $items,
            $warehouseId,
            $storeId,
            $customerId,
            $discountType,
            $discountValue,
            $taxPercent,
            $paymentMethod,
            $note,
            $payload,
            $userId,
            $allowExpired
        ): int {
            // Xac dinh khach hang (mac dinh khach le neu khong chon)
            if ($customerId === null) {
                $walkIn = $this->db->fetchOne('SELECT * FROM customers WHERE is_walk_in = 1 LIMIT 1 FOR UPDATE');
                $customer = $walkIn;
                $customerId = $walkIn !== null ? (int) $walkIn['id'] : null;
            } else {
                $customer = $this->db->fetchOne('SELECT * FROM customers WHERE id = :id AND is_active = 1 FOR UPDATE', ['id' => $customerId]);
                if ($customer === null) {
                    throw new RuntimeException('Khách hàng không tồn tại hoặc đã ngừng hoạt động.');
                }
            }

            $invoiceCode = CodeGenerator::nextDailyCode('sales', 'invoice_code', 'HD', 3);

            $subtotal = 0.0;
            $itemDiscountTotal = 0.0;
            $preparedLines = [];

            foreach ($items as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $unitId = (int) ($item['unit_id'] ?? 0);
                $qty = round((float) ($item['quantity'] ?? 0), 4);
                $discPct = max(0.0, min(100.0, round((float) ($item['discount_percent'] ?? 0), 2)));

                if ($productId <= 0 || $unitId <= 0 || $qty <= 0) {
                    throw new RuntimeException('Thông tin dòng sản phẩm bán hàng không hợp lệ.');
                }

                $product = $this->db->fetchOne(
                    "SELECT id, name, base_unit_id, retail_price FROM products WHERE id = :id AND status = 'active' LIMIT 1",
                    ['id' => $productId]
                );
                if ($product === null) {
                    throw new RuntimeException('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
                }

                $pu = $this->db->fetchOne(
                    'SELECT conversion_rate, sale_price FROM product_units WHERE product_id = :pid AND unit_id = :uid AND is_active = 1 LIMIT 1',
                    ['pid' => $productId, 'uid' => $unitId]
                );

                $conversionRate = $pu !== null ? (float) $pu['conversion_rate'] : 1.0;
                if ($conversionRate <= 0) {
                    $conversionRate = 1.0;
                }

                $unitPrice = isset($item['unit_price']) && (float) $item['unit_price'] >= 0
                    ? round((float) $item['unit_price'], 2)
                    : ($pu !== null ? (float) $pu['sale_price'] : (float) $product['retail_price']);

                $baseQty = round($qty * $conversionRate, 4);
                $grossLine = round($qty * $unitPrice, 2);
                $lineDiscAmt = round($grossLine * ($discPct / 100), 2);
                $lineNet = max(0.0, round($grossLine - $lineDiscAmt, 2));

                $subtotal = round($subtotal + $lineNet, 2);
                $itemDiscountTotal = round($itemDiscountTotal + $lineDiscAmt, 2);

                $preparedLines[] = [
                    'product_id' => $productId,
                    'product_name' => $product['name'],
                    'unit_id' => $unitId,
                    'quantity' => $qty,
                    'conversion_rate' => $conversionRate,
                    'base_quantity' => $baseQty,
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discPct,
                    'discount_amount' => $lineDiscAmt,
                    'line_total' => $lineNet,
                ];
            }

            if ($discountType === 'percent') {
                $pct = min(100.0, $discountValue);
                $orderDiscAmt = round($subtotal * ($pct / 100), 2);
            } else {
                $orderDiscAmt = min($subtotal, $discountValue);
            }

            $taxableAmount = max(0.0, round($subtotal - $orderDiscAmt, 2));
            $taxAmount = round($taxableAmount * ($taxPercent / 100), 2);
            $totalAmount = round($taxableAmount + $taxAmount, 2);

            // Tinh thanh toan theo phuong thuc
            $cashPaidInput = max(0.0, round((float) ($payload['cash_paid'] ?? 0), 2));
            $bankPaidInput = max(0.0, round((float) ($payload['bank_paid'] ?? 0), 2));
            $cashAccountId = (int) ($payload['cash_account_id'] ?? 1);
            $bankAccountId = (int) ($payload['bank_account_id'] ?? 2);

            $paymentSplits = [];
            $changeAmount = 0.0;

            if ($paymentMethod === 'credit') {
                $paidAmount = 0.0;
            } elseif ($paymentMethod === 'bank_transfer') {
                $paidAmount = min($totalAmount, $bankPaidInput > 0 ? $bankPaidInput : $totalAmount);
                if ($paidAmount > 0) {
                    $paymentSplits[] = [
                        'cash_account_id' => $bankAccountId,
                        'payment_method' => 'bank_transfer',
                        'amount' => $paidAmount,
                    ];
                }
            } elseif ($paymentMethod === 'mixed') {
                $appliedBank = min($totalAmount, $bankPaidInput);
                $remainingAfterBank = round($totalAmount - $appliedBank, 2);
                $appliedCash = min($remainingAfterBank, $cashPaidInput);
                if ($cashPaidInput > $remainingAfterBank) {
                    $changeAmount = round($cashPaidInput - $remainingAfterBank, 2);
                }
                $paidAmount = round($appliedBank + $appliedCash, 2);
                if ($appliedCash > 0) {
                    $paymentSplits[] = [
                        'cash_account_id' => $cashAccountId,
                        'payment_method' => 'cash',
                        'amount' => $appliedCash,
                    ];
                }
                if ($appliedBank > 0) {
                    $paymentSplits[] = [
                        'cash_account_id' => $bankAccountId,
                        'payment_method' => 'bank_transfer',
                        'amount' => $appliedBank,
                    ];
                }
            } else {
                // cash
                $tendered = $cashPaidInput > 0 ? $cashPaidInput : $totalAmount;
                $paidAmount = min($totalAmount, $tendered);
                if ($tendered > $totalAmount) {
                    $changeAmount = round($tendered - $totalAmount, 2);
                }
                if ($paidAmount > 0) {
                    $paymentSplits[] = [
                        'cash_account_id' => $cashAccountId,
                        'payment_method' => 'cash',
                        'amount' => $paidAmount,
                    ];
                }
            }

            $debtAmount = max(0.0, round($totalAmount - $paidAmount, 2));

            if ($debtAmount > 0) {
                if ($customer === null || (int) $customer['is_walk_in'] === 1) {
                    throw new RuntimeException('Khách lẻ tại quầy không được phép mua chịu. Vui lòng chọn khách hàng cụ thể hoặc thu đủ tiền.');
                }
                $creditLimit = (float) $customer['credit_limit'];
                $newDebt = round((float) $customer['current_debt'] + $debtAmount, 2);
                if ($creditLimit > 0 && $newDebt > $creditLimit) {
                    throw new RuntimeException(
                        sprintf(
                            'Vượt hạn mức nợ của khách hàng "%s" (Hạn mức: %s ₫, Dư nợ sau HĐ: %s ₫).',
                            $customer['name'],
                            number_format($creditLimit, 0, ',', '.'),
                            number_format($newDebt, 0, ',', '.')
                        )
                    );
                }
            }

            $paymentStatus = 'unpaid';
            if ($debtAmount <= 0.009) {
                $paymentStatus = 'paid';
                $debtAmount = 0.0;
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }

            $saleId = $this->insert([
                'invoice_code' => $invoiceCode,
                'store_id' => $storeId,
                'warehouse_id' => $warehouseId,
                'customer_id' => $customerId,
                'sale_date' => date('Y-m-d H:i:s'),
                'status' => 'completed',
                'subtotal' => $subtotal,
                'item_discount_total' => $itemDiscountTotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $orderDiscAmt,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'total_cost' => 0.00,
                'paid_amount' => $paidAmount,
                'debt_amount' => $debtAmount,
                'change_amount' => $changeAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod,
                'note' => $note !== '' ? $note : null,
                'created_by' => $userId,
            ]);

            $inventory = new Inventory();
            $totalCost = 0.0;

            foreach ($preparedLines as $line) {
                try {
                    $allocations = $inventory->allocateFefo(
                        $warehouseId,
                        $line['product_id'],
                        $line['base_quantity'],
                        $allowExpired,
                        true
                    );
                } catch (RuntimeException $e) {
                    throw new RuntimeException($line['product_name'] . ': ' . $e->getMessage());
                }

                $totalBaseQty = $line['base_quantity'];
                $allocCount = count($allocations);
                $remainingLineDisc = $line['discount_amount'];
                $remainingLineTotal = $line['line_total'];

                foreach ($allocations as $idx => $alloc) {
                    $takeBaseQty = $alloc['allocated_quantity'];
                    $takeUnitQty = round($takeBaseQty / $line['conversion_rate'], 4);
                    $batchCost = (float) $alloc['cost_price'];
                    $lineCost = round($takeBaseQty * $batchCost, 2);

                    if ($idx === $allocCount - 1) {
                        $partDisc = round($remainingLineDisc, 2);
                        $partTotal = round($remainingLineTotal, 2);
                    } else {
                        $ratio = $totalBaseQty > 0 ? ($takeBaseQty / $totalBaseQty) : 0.0;
                        $partDisc = round($line['discount_amount'] * $ratio, 2);
                        $partTotal = round($line['line_total'] * $ratio, 2);
                        $remainingLineDisc = round($remainingLineDisc - $partDisc, 2);
                        $remainingLineTotal = round($remainingLineTotal - $partTotal, 2);
                    }

                    $this->db->execute(
                        'INSERT INTO sale_details
                            (sale_id, product_id, unit_id, batch_id, quantity, conversion_rate, base_quantity,
                             unit_price, cost_price, discount_percent, discount_amount, tax_percent, tax_amount, line_total, line_cost)
                         VALUES
                            (:sale_id, :pid, :uid, :bid, :qty, :rate, :base_qty,
                             :unit_price, :cost_price, :disc_pct, :disc_amt, 0.00, 0.00, :line_total, :line_cost)',
                        [
                            'sale_id' => $saleId,
                            'pid' => $line['product_id'],
                            'uid' => $line['unit_id'],
                            'bid' => $alloc['batch_id'],
                            'qty' => max(0.0001, $takeUnitQty),
                            'rate' => $line['conversion_rate'],
                            'base_qty' => $takeBaseQty,
                            'unit_price' => $line['unit_price'],
                            'cost_price' => $batchCost,
                            'disc_pct' => $line['discount_percent'],
                            'disc_amt' => $partDisc,
                            'line_total' => $partTotal,
                            'line_cost' => $lineCost,
                        ]
                    );

                    $inventory->adjustStock(
                        $warehouseId,
                        $line['product_id'],
                        $alloc['batch_id'],
                        -$takeBaseQty,
                        'sale_out',
                        'sales',
                        $saleId,
                        $invoiceCode,
                        $batchCost,
                        'Xuất FEFO lô ' . $alloc['batch_code'] . ' theo ' . $invoiceCode,
                        $userId
                    );

                    $totalCost = round($totalCost + $lineCost, 2);
                }
            }

            $this->db->execute('UPDATE sales SET total_cost = :cost WHERE id = :id', [
                'cost' => $totalCost,
                'id' => $saleId,
            ]);

            // Thu tien vao quy
            foreach ($paymentSplits as $split) {
                $account = $this->db->fetchOne(
                    'SELECT * FROM cash_accounts WHERE id = :id AND is_active = 1 FOR UPDATE',
                    ['id' => $split['cash_account_id']]
                );
                if ($account === null) {
                    $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1 FOR UPDATE');
                }
                if ($account === null) {
                    throw new RuntimeException('Không tìm thấy tài khoản quỹ tiền hợp lệ.');
                }

                $amt = (float) $split['amount'];
                $bBefore = (float) $account['current_balance'];
                $bAfter = round($bBefore + $amt, 2);

                $this->db->execute(
                    'UPDATE cash_accounts SET current_balance = :bal WHERE id = :id',
                    ['bal' => $bAfter, 'id' => (int) $account['id']]
                );

                $this->db->execute(
                    "INSERT INTO sale_payments (sale_id, payment_id, cash_account_id, payment_method, amount, payment_date, status, note, created_by)
                     VALUES (:sid, NULL, :ca_id, :method, :amount, NOW(), 'confirmed', :note, :uid)",
                    [
                        'sid' => $saleId,
                        'ca_id' => (int) $account['id'],
                        'method' => $split['payment_method'],
                        'amount' => $amt,
                        'note' => 'Thu tiền bán hàng ' . $invoiceCode,
                        'uid' => $userId,
                    ]
                );

                $txCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', 'PT', 3);
                $this->db->execute(
                    "INSERT INTO cash_transactions
                        (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                         amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                     VALUES
                        (:code, :ca_id, 'in', 'sale', 'sales', :sid, :rcode,
                         :amount, :b_before, :b_after, NOW(), :payer, :desc, 'confirmed', :uid)",
                    [
                        'code' => $txCode,
                        'ca_id' => (int) $account['id'],
                        'sid' => $saleId,
                        'rcode' => $invoiceCode,
                        'amount' => $amt,
                        'b_before' => $bBefore,
                        'b_after' => $bAfter,
                        'payer' => $customer['name'] ?? 'Khách lẻ',
                        'desc' => 'Thu tiền bán hàng hóa đơn ' . $invoiceCode,
                        'uid' => $userId,
                    ]
                );
            }

            // Ghi cong no khach hang neu con no
            if ($debtAmount > 0 && $customer !== null) {
                $debtBefore = (float) $customer['current_debt'];
                $debtAfter = round($debtBefore + $debtAmount, 2);

                $this->db->execute(
                    'UPDATE customers SET current_debt = :debt WHERE id = :id',
                    ['debt' => $debtAfter, 'id' => $customerId]
                );

                $this->db->execute(
                    "INSERT INTO customer_debts
                        (customer_id, transaction_date, reference_type, reference_id, reference_code,
                         debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                     VALUES
                        (:cid, NOW(), 'sale', :sid, :rcode,
                         :debit, 0.00, :b_before, :b_after, :note, :uid)",
                    [
                        'cid' => $customerId,
                        'sid' => $saleId,
                        'rcode' => $invoiceCode,
                        'debit' => $debtAmount,
                        'b_before' => $debtBefore,
                        'b_after' => $debtAfter,
                        'note' => 'Phát sinh mua chịu theo hóa đơn ' . $invoiceCode,
                        'uid' => $userId,
                    ]
                );
            }

            AuditLogger::log('create', 'sales', $saleId, null, [
                'invoice_code' => $invoiceCode,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'debt_amount' => $debtAmount,
            ], $userId);

            return $saleId;
        });
    }

    public function cancelSale(int $saleId, int $userId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Vui lòng nhập lý do hủy hóa đơn.');
        }

        $this->db->transaction(function () use ($saleId, $userId, $reason): void {
            $sale = $this->db->fetchOne('SELECT * FROM sales WHERE id = :id FOR UPDATE', ['id' => $saleId]);
            if ($sale === null) {
                throw new RuntimeException('Không tìm thấy hóa đơn bán hàng.');
            }
            if ($sale['status'] === 'cancelled') {
                throw new RuntimeException('Hóa đơn này đã bị hủy trước đó.');
            }

            $details = $this->db->fetchAll('SELECT * FROM sale_details WHERE sale_id = :sid', ['sid' => $saleId]);
            $inventory = new Inventory();
            $warehouseId = (int) $sale['warehouse_id'];

            foreach ($details as $line) {
                $inventory->adjustStock(
                    $warehouseId,
                    (int) $line['product_id'],
                    (int) $line['batch_id'],
                    (float) $line['base_quantity'],
                    'sale_cancel_in',
                    'sales',
                    $saleId,
                    $sale['invoice_code'],
                    (float) $line['cost_price'],
                    'Hủy hóa đơn ' . $sale['invoice_code'] . ': ' . $reason,
                    $userId
                );
            }

            $customerId = $sale['customer_id'] !== null ? (int) $sale['customer_id'] : null;
            $customer = $customerId !== null
                ? $this->db->fetchOne('SELECT id, name, current_debt FROM customers WHERE id = :id FOR UPDATE', ['id' => $customerId])
                : null;

            $debtAmount = (float) $sale['debt_amount'];
            if ($debtAmount > 0 && $customer !== null) {
                $dBefore = (float) $customer['current_debt'];
                $dAfter = max(0.0, round($dBefore - $debtAmount, 2));

                $this->db->execute('UPDATE customers SET current_debt = :debt WHERE id = :id', ['debt' => $dAfter, 'id' => $customerId]);
                $this->db->execute(
                    "INSERT INTO customer_debts
                        (customer_id, transaction_date, reference_type, reference_id, reference_code,
                         debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                     VALUES
                        (:cid, NOW(), 'sale_cancel', :sid, :rcode,
                         0.00, :credit, :b_before, :b_after, :note, :uid)",
                    [
                        'cid' => $customerId,
                        'sid' => $saleId,
                        'rcode' => $sale['invoice_code'],
                        'credit' => $debtAmount,
                        'b_before' => $dBefore,
                        'b_after' => $dAfter,
                        'note' => 'Giảm nợ do hủy hóa đơn ' . $sale['invoice_code'],
                        'uid' => $userId,
                    ]
                );
            }

            $payments = $this->db->fetchAll(
                "SELECT * FROM sale_payments WHERE sale_id = :sid AND status = 'confirmed' FOR UPDATE",
                ['sid' => $saleId]
            );

            foreach ($payments as $pay) {
                $payAmt = (float) $pay['amount'];
                $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE id = :id FOR UPDATE', ['id' => (int) $pay['cash_account_id']]);
                if ($account !== null && $payAmt > 0) {
                    $bBefore = (float) $account['current_balance'];
                    $bAfter = round($bBefore - $payAmt, 2);
                    if ($bAfter < 0) {
                        throw new RuntimeException('Số dư quỹ "' . $account['name'] . '" không đủ để hoàn tiền hủy hóa đơn.');
                    }

                    $this->db->execute('UPDATE cash_accounts SET current_balance = :bal WHERE id = :id', ['bal' => $bAfter, 'id' => (int) $account['id']]);
                    $txCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', 'PC', 3);
                    $this->db->execute(
                        "INSERT INTO cash_transactions
                            (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                             amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                         VALUES
                            (:code, :ca_id, 'out', 'other_out', 'sales', :sid, :rcode,
                             :amount, :b_before, :b_after, NOW(), :receiver, :desc, 'confirmed', :uid)",
                        [
                            'code' => $txCode,
                            'ca_id' => (int) $account['id'],
                            'sid' => $saleId,
                            'rcode' => $sale['invoice_code'],
                            'amount' => $payAmt,
                            'b_before' => $bBefore,
                            'b_after' => $bAfter,
                            'receiver' => $customer['name'] ?? 'Khách lẻ',
                            'desc' => 'Hoàn tiền hủy hóa đơn ' . $sale['invoice_code'],
                            'uid' => $userId,
                        ]
                    );
                }

                $this->db->execute("UPDATE sale_payments SET status = 'cancelled' WHERE id = :id", ['id' => (int) $pay['id']]);
            }

            $this->db->execute(
                "UPDATE sales SET status = 'cancelled', cancelled_by = :uid, cancelled_at = NOW(), cancel_reason = :reason WHERE id = :id",
                ['uid' => $userId, 'reason' => $reason, 'id' => $saleId]
            );

            AuditLogger::log('cancel', 'sales', $saleId, ['status' => $sale['status']], [
                'status' => 'cancelled',
                'cancel_reason' => $reason,
            ], $userId);
        });
    }
}
