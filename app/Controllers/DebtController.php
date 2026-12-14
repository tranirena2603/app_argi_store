<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Debt;
use App\Models\Purchase;
use Throwable;

/**
 * Quan ly Cong no khach hang/NCC & thanh toan phan bo nhieu chung tu
 */
class DebtController extends Controller
{
    public function index(): void
    {
        $tab = (string) $this->input('tab', 'customers');
        $q = trim((string) $this->input('q', ''));
        $model = new Debt();

        $this->view('debts/index', [
            'pageTitle' => 'Quản lý Công nợ',
            'tab' => in_array($tab, ['customers', 'suppliers', 'payments'], true) ? $tab : 'customers',
            'q' => $q,
            'customers' => $model->getCustomersWithDebt($q),
            'suppliers' => $model->getSuppliersWithDebt($q),
            'payments' => $model->getRecentPayments(40),
        ]);
    }

    public function allocateForm(string $partnerType, string $partnerId): void
    {
        $type = $partnerType === 'supplier' ? 'supplier' : 'customer';
        $pid = (int) $partnerId;

        $model = new Debt();
        $res = $model->getPartnerOpenDocuments($type, $pid);
        if ($res['partner'] === null) {
            Session::setFlash('danger', 'Không tìm thấy đối tác.');
            $this->redirect('/debts');
        }

        $cashAccounts = (new Purchase())->getActiveCashAccounts();

        $this->view('debts/allocate', [
            'pageTitle' => ($type === 'customer' ? 'Thu nợ khách hàng: ' : 'Trả nợ NCC: ') . $res['partner']['name'],
            'partnerType' => $type,
            'partner' => $res['partner'],
            'documents' => $res['documents'],
            'cashAccounts' => $cashAccounts,
        ]);
    }

    public function storePayment(): void
    {
        $partnerType = (string) $this->input('partner_type', 'customer');
        $partnerId = (int) $this->input('partner_id', 0);
        $totalAmount = (float) $this->input('total_amount', 0);
        $cashAccountId = (int) $this->input('cash_account_id', 1);
        $paymentMethod = (string) $this->input('payment_method', 'cash');
        $note = trim((string) $this->input('note', ''));
        $allocations = $_POST['allocations'] ?? [];
        if (!is_array($allocations)) {
            $allocations = [];
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            (new Debt())->recordPayment($partnerType, $partnerId, $totalAmount, $cashAccountId, $paymentMethod, $allocations, $note, $userId);
            Session::setFlash('success', 'Đã ghi nhận thanh toán công nợ và phân bổ chứng từ thành công.');
            $this->redirect('/debts?tab=payments');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể thanh toán công nợ: ' . $e->getMessage());
            $this->redirect('/debts/allocate/' . $partnerType . '/' . $partnerId);
        }
    }
}
