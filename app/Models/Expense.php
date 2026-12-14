<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model Expense: quan ly loai chi phi va chi phi van hanh cua hang
 */
class Expense extends Model
{
    protected string $table = 'expenses';

    public function getCategories(): array
    {
        return $this->db->fetchAll('SELECT * FROM expense_categories ORDER BY is_active DESC, name ASC');
    }

    public function createCategory(string $code, string $name, ?string $description): int
    {
        $sql = 'INSERT INTO expense_categories (code, name, description, is_active) VALUES (:code, :name, :desc, 1)';
        $this->db->execute($sql, ['code' => $code, 'name' => $name, 'desc' => $description]);
        return (int) $this->db->lastInsertId();
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        if (!empty($filters['expense_category_id'])) {
            $where[] = 'e.expense_category_id = :cat_id';
            $params['cat_id'] = (int) $filters['expense_category_id'];
        }
        if (!empty($filters['from_date'])) {
            $where[] = 'DATE(e.expense_date) >= :from_date';
            $params['from_date'] = (string) $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $where[] = 'DATE(e.expense_date) <= :to_date';
            $params['to_date'] = (string) $filters['to_date'];
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM expenses e WHERE {$whereSql}", $params);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $items = $this->db->fetchAll(
            "SELECT e.*, ec.name AS category_name, ca.name AS account_name, u.full_name AS staff_name
             FROM expenses e
             INNER JOIN expense_categories ec ON ec.id = e.expense_category_id
             INNER JOIN cash_accounts ca ON ca.id = e.cash_account_id
             INNER JOIN users u ON u.id = e.created_by
             WHERE {$whereSql}
             ORDER BY e.expense_date DESC, e.id DESC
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

    public function createExpense(array $data, int $userId): int
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new RuntimeException('Số tiền chi phí phải lớn hơn 0.');
        }

        return (int) $this->db->transaction(function () use ($data, $amount, $userId): int {
            $cashAccountId = (int) $data['cash_account_id'];
            $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE id = :id AND is_active = 1 FOR UPDATE', ['id' => $cashAccountId]);
            if ($account === null) {
                throw new RuntimeException('Tài khoản quỹ chi tiền không hợp lệ.');
            }

            $bBefore = (float) $account['current_balance'];
            $bAfter = round($bBefore - $amount, 2);
            if ($bAfter < 0) {
                throw new RuntimeException('Số dư quỹ "' . $account['name'] . '" không đủ để chi khoản này.');
            }

            $expenseCode = CodeGenerator::nextDailyCode('expenses', 'expense_code', 'CP', 3);
            $expenseId = $this->insert([
                'expense_code' => $expenseCode,
                'store_id' => (int) ($data['store_id'] ?? 1),
                'expense_category_id' => (int) $data['expense_category_id'],
                'cash_account_id' => $cashAccountId,
                'expense_date' => $data['expense_date'] ?? date('Y-m-d H:i:s'),
                'amount' => $amount,
                'payment_method' => $account['account_type'] === 'bank' ? 'bank_transfer' : 'cash',
                'recipient' => $data['recipient'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => 'confirmed',
                'created_by' => $userId,
            ]);

            $this->db->execute('UPDATE cash_accounts SET current_balance = :bal WHERE id = :id', ['bal' => $bAfter, 'id' => $cashAccountId]);

            $txCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', 'PC', 3);
            $this->db->execute(
                "INSERT INTO cash_transactions
                    (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                     amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                 VALUES
                    (:code, :ca_id, 'out', 'expense', 'expenses', :eid, :ecode,
                     :amt, :b_before, :b_after, NOW(), :rec, :desc, 'confirmed', :uid)",
                [
                    'code' => $txCode,
                    'ca_id' => $cashAccountId,
                    'eid' => $expenseId,
                    'ecode' => $expenseCode,
                    'amt' => $amount,
                    'b_before' => $bBefore,
                    'b_after' => $bAfter,
                    'rec' => $data['recipient'] ?? 'Chi phí vận hành',
                    'desc' => $data['description'] ?? ('Chi phí ' . $expenseCode),
                    'uid' => $userId,
                ]
            );

            AuditLogger::log('create', 'expenses', $expenseId, null, [
                'expense_code' => $expenseCode,
                'amount' => $amount,
            ], $userId);

            return $expenseId;
        });
    }

    public function cancelExpense(int $expenseId, int $userId, string $reason): void
    {
        $reason = trim($reason) !== '' ? trim($reason) : 'Hủy phiếu chi phí';

        $this->db->transaction(function () use ($expenseId, $userId, $reason): void {
            $exp = $this->db->fetchOne('SELECT * FROM expenses WHERE id = :id FOR UPDATE', ['id' => $expenseId]);
            if ($exp === null || $exp['status'] === 'cancelled') {
                throw new RuntimeException('Phiếu chi phí không tồn tại hoặc đã hủy.');
            }

            $amount = (float) $exp['amount'];
            $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE id = :id FOR UPDATE', ['id' => (int) $exp['cash_account_id']]);
            if ($account !== null) {
                $bBefore = (float) $account['current_balance'];
                $bAfter = round($bBefore + $amount, 2);
                $this->db->execute('UPDATE cash_accounts SET current_balance = :bal WHERE id = :id', ['bal' => $bAfter, 'id' => (int) $account['id']]);

                $txCode = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', 'PT', 3);
                $this->db->execute(
                    "INSERT INTO cash_transactions
                        (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                         amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                     VALUES
                        (:code, :ca_id, 'in', 'other_in', 'expenses', :eid, :ecode,
                         :amt, :b_before, :b_after, NOW(), :rec, :desc, 'confirmed', :uid)",
                    [
                        'code' => $txCode,
                        'ca_id' => (int) $account['id'],
                        'eid' => $expenseId,
                        'ecode' => $exp['expense_code'],
                        'amt' => $amount,
                        'b_before' => $bBefore,
                        'b_after' => $bAfter,
                        'rec' => $exp['recipient'] ?? 'Hoàn quỹ',
                        'desc' => 'Hoàn tiền hủy chi phí ' . $exp['expense_code'] . ': ' . $reason,
                        'uid' => $userId,
                    ]
                );
            }

            $this->db->execute(
                "UPDATE expenses SET status = 'cancelled', cancelled_by = :uid, cancelled_at = NOW(), cancel_reason = :reason WHERE id = :id",
                ['uid' => $userId, 'reason' => $reason, 'id' => $expenseId]
            );

            AuditLogger::log('cancel', 'expenses', $expenseId, ['status' => 'confirmed'], ['status' => 'cancelled', 'cancel_reason' => $reason], $userId);
        });
    }
}
