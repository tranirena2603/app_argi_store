<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use RuntimeException;

/**
 * Model Cash: quan ly tai khoan quy tien mat/ngan hang va so quy thu chi
 */
class Cash extends Model
{
    protected string $table = 'cash_accounts';

    public function getAllAccounts(): array
    {
        return $this->db->fetchAll('SELECT * FROM cash_accounts ORDER BY is_active DESC, is_default DESC, id ASC');
    }

    public function createAccount(array $data, int $userId): int
    {
        $opening = max(0.0, round((float) ($data['opening_balance'] ?? 0), 2));
        $data['opening_balance'] = $opening;
        $data['current_balance'] = $opening;
        $id = $this->insert($data);
        AuditLogger::log('create', 'cash_accounts', $id, null, $data, $userId);
        return $id;
    }

    public function paginateTransactions(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        if (!empty($filters['cash_account_id'])) {
            $where[] = 'ct.cash_account_id = :ca_id';
            $params['ca_id'] = (int) $filters['cash_account_id'];
        }
        if (in_array($filters['transaction_type'] ?? '', ['in', 'out'], true)) {
            $where[] = 'ct.transaction_type = :tx_type';
            $params['tx_type'] = (string) $filters['transaction_type'];
        }
        if (!empty($filters['from_date'])) {
            $where[] = 'DATE(ct.transaction_date) >= :from_date';
            $params['from_date'] = (string) $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $where[] = 'DATE(ct.transaction_date) <= :to_date';
            $params['to_date'] = (string) $filters['to_date'];
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM cash_transactions ct WHERE {$whereSql}", $params);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $items = $this->db->fetchAll(
            "SELECT ct.*, ca.name AS account_name, u.full_name AS staff_name
             FROM cash_transactions ct
             INNER JOIN cash_accounts ca ON ca.id = ct.cash_account_id
             INNER JOIN users u ON u.id = ct.created_by
             WHERE {$whereSql}
             ORDER BY ct.transaction_date DESC, ct.id DESC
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

    public function createManualVoucher(int $cashAccountId, string $txType, float $amount, string $payerReceiver, string $description, int $userId): int
    {
        if (!in_array($txType, ['in', 'out'], true)) {
            throw new RuntimeException('Loại giao dịch thu/chi không hợp lệ.');
        }
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new RuntimeException('Số tiền giao dịch phải lớn hơn 0.');
        }

        return (int) $this->db->transaction(function () use ($cashAccountId, $txType, $amount, $payerReceiver, $description, $userId): int {
            $account = $this->db->fetchOne('SELECT * FROM cash_accounts WHERE id = :id AND is_active = 1 FOR UPDATE', ['id' => $cashAccountId]);
            if ($account === null) {
                throw new RuntimeException('Tài khoản quỹ không tồn tại hoặc đã khóa.');
            }

            $bBefore = (float) $account['current_balance'];
            $bAfter = $txType === 'in' ? round($bBefore + $amount, 2) : round($bBefore - $amount, 2);
            if ($bAfter < 0) {
                throw new RuntimeException('Số dư quỹ "' . $account['name'] . '" không đủ để lập phiếu chi.');
            }

            $this->db->execute('UPDATE cash_accounts SET current_balance = :bal WHERE id = :id', ['bal' => $bAfter, 'id' => $cashAccountId]);

            $code = CodeGenerator::nextDailyCode('cash_transactions', 'transaction_code', $txType === 'in' ? 'PT' : 'PC', 3);
            $category = $txType === 'in' ? 'other_in' : 'other_out';

            $this->db->execute(
                "INSERT INTO cash_transactions
                    (transaction_code, cash_account_id, transaction_type, category, reference_type, reference_id, reference_code,
                     amount, balance_before, balance_after, transaction_date, payer_receiver, description, status, created_by)
                 VALUES
                    (:code, :ca_id, :tx_type, :cat, 'manual_voucher', NULL, :code2,
                     :amt, :b_before, :b_after, NOW(), :pr, :desc, 'confirmed', :uid)",
                [
                    'code' => $code,
                    'ca_id' => $cashAccountId,
                    'tx_type' => $txType,
                    'cat' => $category,
                    'code2' => $code,
                    'amt' => $amount,
                    'b_before' => $bBefore,
                    'b_after' => $bAfter,
                    'pr' => $payerReceiver !== '' ? $payerReceiver : 'Nội bộ',
                    'desc' => $description !== '' ? $description : ($txType === 'in' ? 'Phiếu thu khác' : 'Phiếu chi khác'),
                    'uid' => $userId,
                ]
            );
            $txId = (int) $this->db->lastInsertId();

            AuditLogger::log('create', 'cash_transactions', $txId, null, [
                'transaction_code' => $code,
                'transaction_type' => $txType,
                'amount' => $amount,
            ], $userId);

            return $txId;
        });
    }
}
