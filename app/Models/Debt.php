<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model Debt: cong no khach hang/NCC & thanh toan phan bo nhieu chung tu
 */
class Debt extends Model
{
    protected string $table = 'payments';

    public function getCustomersWithDebt(?string $q = null): array
    {
        $where = ['c.is_active = 1', 'c.current_debt > 0'];
        $params = [];
        if ($q !== null && trim($q) !== '') {
            $kw = '%' . trim($q) . '%';
            $where[] = '(c.code LIKE :q1 OR c.name LIKE :q2 OR c.phone LIKE :q3)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
        }
        return $this->db->fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM sales s WHERE s.customer_id = c.id AND s.status = \'completed\' AND s.debt_amount > 0) AS open_invoices
             FROM customers c
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY c.current_debt DESC, c.name ASC',
            $params
        );
    }

    public function getSuppliersWithDebt(?string $q = null): array
    {
        $where = ['s.is_active = 1', 's.current_debt > 0'];
        $params = [];
        if ($q !== null && trim($q) !== '') {
            $kw = '%' . trim($q) . '%';
            $where[] = '(s.code LIKE :q1 OR s.name LIKE :q2 OR s.phone LIKE :q3)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
        }
        return $this->db->fetchAll(
            'SELECT s.*,
                    (SELECT COUNT(*) FROM purchase_receipts pr WHERE pr.supplier_id = s.id AND pr.status = \'confirmed\' AND pr.debt_amount > 0) AS open_receipts
             FROM suppliers s
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY s.current_debt DESC, s.name ASC',
            $params
        );
    }

    public function getRecentPayments(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        return $this->db->fetchAll(
            "SELECT p.*,
                    CASE WHEN p.partner_type = 'customer' THEN c.name ELSE s.name END AS partner_name,
                    ca.name AS cash_account_name,
                    u.full_name AS staff_name
             FROM payments p
             LEFT JOIN customers c ON p.partner_type = 'customer' AND c.id = p.partner_id
             LEFT JOIN suppliers s ON p.partner_type = 'supplier' AND s.id = p.partner_id
             INNER JOIN cash_accounts ca ON ca.id = p.cash_account_id
             INNER JOIN users u ON u.id = p.created_by
             ORDER BY p.payment_date DESC, p.id DESC
             LIMIT {$limit}"
        );
    }

    public function getPartnerOpenDocuments(string $partnerType, int $partnerId): array
    {
        if ($partnerType === 'customer') {
            $partner = $this->db->fetchOne('SELECT * FROM customers WHERE id = :id LIMIT 1', ['id' => $partnerId]);
            $docs = $this->db->fetchAll(
                "SELECT id, invoice_code AS doc_code, sale_date AS doc_date, total_amount, paid_amount, debt_amount
                 FROM sales
                 WHERE customer_id = :id AND status = 'completed' AND debt_amount > 0
                 ORDER BY sale_date ASC, id ASC",
                ['id' => $partnerId]
            );
        } else {
            $partner = $this->db->fetchOne('SELECT * FROM suppliers WHERE id = :id LIMIT 1', ['id' => $partnerId]);
            $docs = $this->db->fetchAll(
                "SELECT id, receipt_code AS doc_code, receipt_date AS doc_date, total_amount, paid_amount, debt_amount
                 FROM purchase_receipts
                 WHERE supplier_id = :id AND status = 'confirmed' AND debt_amount > 0
                 ORDER BY receipt_date ASC, id ASC",
                ['id' => $partnerId]
            );
        }

        return ['partner' => $partner, 'documents' => $docs];
    }

    public function recordPayment(
        string $partnerType,
        int $partnerId,
        float $totalAmount,
        int $cashAccountId,
        string $paymentMethod,
        array $allocationsInput,
        string $note,
        int $userId
    ): int {
        $totalAmount = round($totalAmount, 2);
        if ($totalAmount <= 0) {
            throw new RuntimeException('Số tiền thanh toán phải lớn hơn 0.');
        }

        if (!in_array($partnerType, ['customer', 'supplier'], true)) {
            throw new RuntimeException('Loại đối tác không hợp lệ.');
        }

        return (int) $this->db->transaction(function () use (
            $partnerType,
            $partnerId,
            $totalAmount,
            $cashAccountId,
            $paymentMethod,
            $allocationsInput,
            $note,
            $userId
        ): int {
            $isCustomer = ($partnerType === 'customer');
            $partnerTable = $isCustomer ? 'customers' : 'suppliers';
            $partner = $this->db->fetchOne("SELECT * FROM {$partnerTable} WHERE id = :id FOR UPDATE", ['id' => $partnerId]);
            if ($partner === null) {
                throw new RuntimeException('Không tìm thấy đối tác.');
            }

            $currentDebt = (float) $partner['current_debt'];
            if ($totalAmount > $currentDebt + 0.01) {
                throw new RuntimeException('Số tiền thanh toán vượt quá công nợ hiện tại của đối tác.');
            }

            $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE id = :id AND is_active = 1 FOR UPDATE', ['id' => $cashAccountId]);
            if ($account === null) {
                throw new RuntimeException('Không tìm thấy tài khoản quỹ tiền.');
            }

            $method = in_array($paymentMethod, ['cash', 'bank_transfer'], true) ? $paymentMethod : 'cash';
            $paymentCode = CodeGenerator::nextDailyCode('payments', 'payment_code', $isCustomer ? 'PTN' : 'PCN', 3);
            $paymentType = $isCustomer ? 'customer_receipt' : 'supplier_payment';

            // Tinh phan bo (neu khong nhap tay, tu dong phan bo FIFO vao cac chung tu no cu nhat)
            $allocatedTotal = 0.0;
            $validAllocations = [];

            foreach ($allocationsInput as $docId => $amt) {
                $amtFloat = round((float) $amt, 2);
                if ($amtFloat > 0) {
                    $validAllocations[(int) $docId] = $amtFloat;
                    $allocatedTotal = round($allocatedTotal + $amtFloat, 2);
                }
            }

            if ($allocatedTotal > $totalAmount + 0.01) {
                throw new RuntimeException('Tổng số tiền phân bổ cho các chứng từ vượt quá số tiền thanh toán.');
            }

            $unallocated = max(0.0, round($totalAmount - $allocatedTotal, 2));

            $paymentId = $this->insert([
                'payment_code' => $paymentCode,
                'payment_type' => $paymentType,
                'partner_type' => $partnerType,
                'partner_id' => $partnerId,
                'cash_account_id' => $cashAccountId,
                'payment_method' => $method,
                'payment_date' => date('Y-m-d H:i:s'),
                'total_amount' => $totalAmount,
                'allocated_amount' => $allocatedTotal,
                'unallocated_amount' => $unallocated,
                'status' => 'confirmed',
                'note' => $note !== '' ? $note : null,
                'created_by' => $userId,
            ]);

            $refType = $isCustomer ? 'sale' : 'purchase_receipt';
            $docTable = $isCustomer ? 'sales' : 'purchase_receipts';
            $docPayTable = $isCustomer ? 'sale_payments' : 'purchase_payments';
            $docPayFk = $isCustomer ? 'sale_id' : 'purchase_receipt_id';

            foreach ($validAllocations as $docId => $allocAmt) {
                $doc = $this->db->fetchOne("SELECT * FROM {$docTable} WHERE id = :id FOR UPDATE", ['id' => $docId]);
                if ($doc === null) {
                    throw new RuntimeException('Chứng từ phân bổ không tồn tại.');
                }
                $docDebt = (float) $doc['debt_amount'];
                if ($allocAmt > $docDebt + 0.01) {
                    throw new RuntimeException('Số tiền phân bổ vượt quá dư nợ còn lại của chứng từ.');
                }

                $newPaid = round((float) $doc['paid_amount'] + $allocAmt, 2);
                $newDebt = max(0.0, round($docDebt - $allocAmt, 2));
                $newPayStatus = $newDebt <= 0.009 ? 'paid' : 'partial';

                $this->db->execute(
                    "UPDATE {$docTable} SET paid_amount = :paid, debt_amount = :debt, payment_status = :ps WHERE id = :id",
                    ['paid' => $newPaid, 'debt' => $newDebt, 'ps' => $newPayStatus, 'id' => $docId]
                );

                $this->db->execute(
                    'INSERT INTO payment_allocations (payment_id, reference_type, reference_id, allocated_amount)
                     VALUES (:pid, :rtype, :rid, :amt)',
                    ['pid' => $paymentId, 'rtype' => $refType, 'rid' => $docId, 'amt' => $allocAmt]
                );

                $this->db->execute(
                    "INSERT INTO {$docPayTable} ({$docPayFk}, payment_id, cash_account_id, payment_method, amount, payment_date, status, note, created_by)
                     VALUES (:doc_id, :pid, :ca_id, :method, :amt, NOW(), 'confirmed', :note, :uid)",
                    [
                        'doc_id' => $docId,
                        'pid' => $paymentId,
                        'ca_id' => $cashAccountId,
                        'method' => $method,
                        'amt' => $allocAmt,
                        'note' => 'Phân bổ từ ' . $paymentCode,
                        'uid' => $userId,
                    ]
                );
            }

            // Cap nhat du no doi tac va so cai cong no
            $debtAfter = max(0.0, round($currentDebt - $totalAmount, 2));
            $this->db->execute("UPDATE {$partnerTable} SET current_debt = :debt WHERE id = :id", ['debt' => $debtAfter, 'id' => $partnerId]);

            $ledgerTable = $isCustomer ? 'customer_debts' : 'supplier_debts';
            $ledgerFk = $isCustomer ? 'customer_id' : 'supplier_id';
            $this->db->execute(
                "INSERT INTO {$ledgerTable}
                    ({$ledgerFk}, transaction_date, reference_type, reference_id, reference_code,
                     debit_amount, credit_amount, balance_before, balance_after, note, created_by)
                 VALUES
                    (:partner_id, NOW(), 'payment', :pid, :pcode,
                     0.00, :credit, :b_before, :b_after, :note, :uid)",
                [
                    'partner_id' => $partnerId,
                    'pid' => $paymentId,
                    'pcode' => $paymentCode,
                    'credit' => $totalAmount,
                    'b_before' => $currentDebt,
                    'b_after' => $debtAfter,
                    'note' => $note !== '' ? $note : (($isCustomer ? 'Thu nợ khách hàng ' : 'Trả nợ NCC ') . $paymentCode),
                    'uid' => $userId,
                ]
            );

            // Cap nhat quy tien va so quy
            $bBefore = (float) $account['current_balance'];
            $bAfter = $isCustomer ? round($bBefore + $totalAmount, 2) : round($bBefore - $totalAmount, 2);
            if ($bAfter < 0) {
                throw new RuntimeException('Số dư quỹ "' . $account['name'] . '" không đủ để chi trả nợ.');
            }

            $this->db->execute('UPDATE cash_accounts SET current_balance = :bal WHERE id = :id', ['bal' => $bAfter, 'id' => $cashAccountId]);

            $cashTxCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', $isCustomer ? 'PT' : 'PC', 3);
            $this->db->execute(
                "INSERT INTO cash_transactions
                    (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                     amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                 VALUES
                    (:code, :ca_id, :tx_type, :cat, 'payments', :pid, :pcode,
                     :amt, :b_before, :b_after, NOW(), :pr, :desc, 'confirmed', :uid)",
                [
                    'code' => $cashTxCode,
                    'ca_id' => $cashAccountId,
                    'tx_type' => $isCustomer ? 'in' : 'out',
                    'cat' => $isCustomer ? 'customer_debt' : 'supplier_debt',
                    'pid' => $paymentId,
                    'pcode' => $paymentCode,
                    'amt' => $totalAmount,
                    'b_before' => $bBefore,
                    'b_after' => $bAfter,
                    'pr' => $partner['name'],
                    'desc' => ($isCustomer ? 'Thu công nợ ' : 'Chi trả nợ NCC ') . $partner['name'] . ' (' . $paymentCode . ')',
                    'uid' => $userId,
                ]
            );

            AuditLogger::log('create', 'payments', $paymentId, null, [
                'payment_code' => $paymentCode,
                'partner_type' => $partnerType,
                'partner_id' => $partnerId,
                'total_amount' => $totalAmount,
            ], $userId);

            return $paymentId;
        });
    }
}
