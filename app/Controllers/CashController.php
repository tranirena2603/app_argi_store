<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\CodeGenerator;
use App\Models\Cash;
use Throwable;

/**
 * Quan ly Thu chi So quy va Tai khoan tien mat/ngan hang
 */
class CashController extends Controller
{
    public function index(): void
    {
        $filters = [
            'cash_account_id' => $this->input('cash_account_id', ''),
            'transaction_type' => (string) $this->input('transaction_type', ''),
            'from_date' => (string) $this->input('from_date', ''),
            'to_date' => (string) $this->input('to_date', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $model = new Cash();
        $accounts = $model->getAllAccounts();
        $result = $model->paginateTransactions($filters, $page, 20);

        $this->view('cash/index', [
            'pageTitle' => 'Thu chi & Sổ quỹ',
            'accounts' => $accounts,
            'transactions' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
        ]);
    }

    public function storeVoucher(): void
    {
        $cashAccountId = (int) $this->input('cash_account_id', 0);
        $txType = (string) $this->input('transaction_type', 'in');
        $amount = (float) $this->input('amount', 0);
        $payerReceiver = trim((string) $this->input('payer_receiver', ''));
        $description = trim((string) $this->input('description', ''));

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            (new Cash())->createManualVoucher($cashAccountId, $txType, $amount, $payerReceiver, $description, $userId);
            Session::setFlash('success', $txType === 'in' ? 'Đã lập phiếu thu tiền.' : 'Đã lập phiếu chi tiền.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể lập phiếu thu/chi: ' . $e->getMessage());
        }

        $this->redirect('/cash');
    }

    public function storeAccount(): void
    {
        $name = trim((string) $this->input('name', ''));
        $accountType = (string) $this->input('account_type', 'cash') === 'bank' ? 'bank' : 'cash';
        $code = strtoupper(trim((string) $this->input('code', '')));
        if ($code === '') {
            $code = CodeGenerator::nextSequential('cash_accounts', 'code', $accountType === 'bank' ? 'BANK-' : 'CASH-', 2);
        }

        if ($name === '') {
            Session::setFlash('danger', 'Vui lòng nhập tên tài khoản quỹ.');
            $this->redirect('/cash');
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            (new Cash())->createAccount([
                'store_id' => (int) ($user['store_id'] ?? 1),
                'code' => $code,
                'name' => $name,
                'account_type' => $accountType,
                'bank_name' => trim((string) $this->input('bank_name', '')) ?: null,
                'account_number' => trim((string) $this->input('account_number', '')) ?: null,
                'account_holder' => trim((string) $this->input('account_holder', '')) ?: null,
                'opening_balance' => max(0, (float) $this->input('opening_balance', 0)),
                'is_default' => 0,
                'is_active' => 1,
            ], $userId);
            Session::setFlash('success', 'Đã thêm tài khoản quỹ tiền.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể thêm quỹ tiền: ' . $e->getMessage());
        }

        $this->redirect('/cash');
    }
}
