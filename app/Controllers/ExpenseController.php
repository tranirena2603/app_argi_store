<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\CodeGenerator;
use App\Models\Expense;
use App\Models\Purchase;
use Throwable;

/**
 * Quan ly Chi phi van hanh cua hang
 */
class ExpenseController extends Controller
{
    public function index(): void
    {
        $filters = [
            'expense_category_id' => $this->input('expense_category_id', ''),
            'from_date' => (string) $this->input('from_date', ''),
            'to_date' => (string) $this->input('to_date', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $model = new Expense();
        $result = $model->paginate($filters, $page, 15);
        $categories = $model->getCategories();
        $cashAccounts = (new Purchase())->getActiveCashAccounts();

        $this->view('expenses/index', [
            'pageTitle' => 'Chi phí vận hành',
            'expenses' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'categories' => $categories,
            'cashAccounts' => $cashAccounts,
        ]);
    }

    public function store(): void
    {
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            (new Expense())->createExpense([
                'store_id' => (int) ($user['store_id'] ?? 1),
                'expense_category_id' => (int) $this->input('expense_category_id', 0),
                'cash_account_id' => (int) $this->input('cash_account_id', 1),
                'expense_date' => $this->input('expense_date') ? date('Y-m-d H:i:s', strtotime((string) $this->input('expense_date'))) : date('Y-m-d H:i:s'),
                'amount' => (float) $this->input('amount', 0),
                'recipient' => trim((string) $this->input('recipient', '')) ?: null,
                'description' => trim((string) $this->input('description', '')) ?: null,
            ], $userId);
            Session::setFlash('success', 'Đã ghi nhận phiếu chi phí và trừ số dư quỹ.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể tạo phiếu chi phí: ' . $e->getMessage());
        }

        $this->redirect('/expenses');
    }

    public function cancel(string $id): void
    {
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        $reason = trim((string) $this->input('cancel_reason', 'Hủy phiếu chi phí'));

        try {
            (new Expense())->cancelExpense((int) $id, $userId, $reason);
            Session::setFlash('success', 'Đã hủy phiếu chi phí và hoàn tiền về quỹ.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể hủy phiếu chi phí: ' . $e->getMessage());
        }

        $this->redirect('/expenses');
    }

    public function storeCategory(): void
    {
        $name = trim((string) $this->input('name', ''));
        $code = strtoupper(trim((string) $this->input('code', '')));
        if ($code === '') {
            $code = CodeGenerator::nextSequential('expense_categories', 'code', 'CP-', 2);
        }
        if ($name === '') {
            Session::setFlash('danger', 'Vui lòng nhập tên loại chi phí.');
            $this->redirect('/expenses');
        }

        try {
            (new Expense())->createCategory($code, $name, trim((string) $this->input('description', '')) ?: null);
            Session::setFlash('success', 'Đã thêm loại chi phí mới.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể thêm loại chi phí: ' . $e->getMessage());
        }

        $this->redirect('/expenses');
    }
}
