<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Purchase;
use App\Models\ReturnOrder;
use App\Models\Sale;
use Throwable;

/**
 * Xu ly Tra hang Khach hang & Tra hang Nha cung cap
 */
class ReturnController extends Controller
{
    public function index(): void
    {
        $tab = (string) $this->input('tab', 'sales');
        $model = new ReturnOrder();

        $this->view('returns/index', [
            'pageTitle' => 'Trả hàng Khách & Nhà cung cấp',
            'tab' => $tab === 'purchases' ? 'purchases' : 'sales',
            'salesReturns' => $model->getSalesReturns(40),
            'purchaseReturns' => $model->getPurchaseReturns(40),
        ]);
    }

    public function createSalesReturn(): void
    {
        $saleId = (int) $this->input('sale_id', 0);
        $model = new ReturnOrder();
        $sales = $model->getCompletedSalesForReturn();
        $selectedSale = $saleId > 0 ? (new Sale())->findDetail($saleId) : null;
        $cashAccounts = (new Purchase())->getActiveCashAccounts();

        $this->view('returns/create_sale', [
            'pageTitle' => 'Tạo phiếu Khách trả hàng',
            'sales' => $sales,
            'selectedSale' => $selectedSale,
            'cashAccounts' => $cashAccounts,
        ]);
    }

    public function storeSalesReturn(): void
    {
        $saleId = (int) $this->input('sale_id', 0);
        $refundMethod = (string) $this->input('refund_method', 'cash');
        $cashAccountId = (int) $this->input('cash_account_id', 1);
        $reason = trim((string) $this->input('reason', ''));

        $detailIds = $_POST['sale_detail_id'] ?? [];
        $quantities = $_POST['return_quantity'] ?? [];
        $conditions = $_POST['condition_status'] ?? [];

        $lines = [];
        if (is_array($detailIds)) {
            foreach ($detailIds as $idx => $sdId) {
                $qty = (float) ($quantities[$idx] ?? 0);
                if ($qty > 0) {
                    $lines[] = [
                        'sale_detail_id' => (int) $sdId,
                        'quantity' => $qty,
                        'condition_status' => (string) ($conditions[$idx] ?? 'good'),
                    ];
                }
            }
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            $returnId = (new ReturnOrder())->createSalesReturn($saleId, $lines, $refundMethod, $cashAccountId, $reason, $userId);
            Session::setFlash('success', 'Đã lập phiếu khách trả hàng thành công.');
            $this->redirect('/returns/sales/' . $returnId);
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể lập phiếu trả hàng: ' . $e->getMessage());
            $this->redirect('/returns/sales/create?sale_id=' . $saleId);
        }
    }

    public function showSalesReturn(string $id): void
    {
        $ret = (new ReturnOrder())->findSalesReturnDetail((int) $id);
        if ($ret === null) {
            Session::setFlash('danger', 'Không tìm thấy phiếu trả hàng.');
            $this->redirect('/returns');
        }

        $this->view('returns/detail', [
            'pageTitle' => 'Phiếu trả hàng ' . $ret['return_code'],
            'type' => 'sale',
            'record' => $ret,
        ]);
    }

    public function createPurchaseReturn(): void
    {
        $receiptId = (int) $this->input('purchase_receipt_id', 0);
        $model = new ReturnOrder();
        $purchases = $model->getConfirmedPurchasesForReturn();
        $selectedReceipt = $receiptId > 0 ? (new Purchase())->findDetail($receiptId) : null;
        $cashAccounts = (new Purchase())->getActiveCashAccounts();

        $this->view('returns/create_purchase', [
            'pageTitle' => 'Tạo phiếu Trả hàng Nhà cung cấp',
            'purchases' => $purchases,
            'selectedReceipt' => $selectedReceipt,
            'cashAccounts' => $cashAccounts,
        ]);
    }

    public function storePurchaseReturn(): void
    {
        $receiptId = (int) $this->input('purchase_receipt_id', 0);
        $settlementMethod = (string) $this->input('settlement_method', 'reduce_debt');
        $cashAccountId = (int) $this->input('cash_account_id', 1);
        $reason = trim((string) $this->input('reason', ''));

        $detailIds = $_POST['purchase_detail_id'] ?? [];
        $quantities = $_POST['return_quantity'] ?? [];

        $lines = [];
        if (is_array($detailIds)) {
            foreach ($detailIds as $idx => $pdId) {
                $qty = (float) ($quantities[$idx] ?? 0);
                if ($qty > 0) {
                    $lines[] = [
                        'purchase_detail_id' => (int) $pdId,
                        'quantity' => $qty,
                    ];
                }
            }
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            $returnId = (new ReturnOrder())->createPurchaseReturn($receiptId, $lines, $settlementMethod, $cashAccountId, $reason, $userId);
            Session::setFlash('success', 'Đã lập phiếu trả hàng nhà cung cấp thành công.');
            $this->redirect('/returns/purchases/' . $returnId);
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể lập phiếu trả NCC: ' . $e->getMessage());
            $this->redirect('/returns/purchases/create?purchase_receipt_id=' . $receiptId);
        }
    }

    public function showPurchaseReturn(string $id): void
    {
        $ret = (new ReturnOrder())->findPurchaseReturnDetail((int) $id);
        if ($ret === null) {
            Session::setFlash('danger', 'Không tìm thấy phiếu trả hàng NCC.');
            $this->redirect('/returns?tab=purchases');
        }

        $this->view('returns/detail', [
            'pageTitle' => 'Phiếu trả NCC ' . $ret['return_code'],
            'type' => 'purchase',
            'record' => $ret,
        ]);
    }
}
