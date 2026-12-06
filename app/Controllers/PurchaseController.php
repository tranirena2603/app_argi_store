<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Inventory;
use App\Models\Purchase;
use App\Models\Supplier;
use Throwable;

/**
 * Quan ly Phieu nhap hang, xac nhan nhap kho, huy phieu va in phieu
 */
class PurchaseController extends Controller
{
    public function index(): void
    {
        $filters = [
            'q' => trim((string) $this->input('q', '')),
            'supplier_id' => $this->input('supplier_id', ''),
            'warehouse_id' => $this->input('warehouse_id', ''),
            'status' => (string) $this->input('status', ''),
            'from_date' => (string) $this->input('from_date', ''),
            'to_date' => (string) $this->input('to_date', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $purchaseModel = new Purchase();
        $result = $purchaseModel->paginate($filters, $page, 15);

        $warehouses = (new Inventory())->getActiveWarehouses();
        $suppliers = (new Supplier())->findAll('name ASC');

        $this->view('purchases/index', [
            'pageTitle' => 'Phiếu nhập hàng',
            'receipts' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'warehouses' => $warehouses,
            'suppliers' => $suppliers,
        ]);
    }

    public function create(): void
    {
        $purchaseModel = new Purchase();
        $warehouses = (new Inventory())->getActiveWarehouses();
        $suppliers = (new Supplier())->findAll('is_active DESC, name ASC');
        $products = $purchaseModel->getProductsForPurchase();
        $cashAccounts = $purchaseModel->getActiveCashAccounts();

        $this->view('purchases/create', [
            'pageTitle' => 'Tạo phiếu nhập hàng',
            'warehouses' => $warehouses,
            'suppliers' => $suppliers,
            'products' => $products,
            'cashAccounts' => $cashAccounts,
        ]);
    }

    public function store(): void
    {
        $warehouseId = (int) $this->input('warehouse_id', 0);
        $supplierId = (int) $this->input('supplier_id', 0);
        $receiptDateRaw = trim((string) $this->input('receipt_date', ''));
        $receiptDate = $receiptDateRaw !== '' ? date('Y-m-d H:i:s', strtotime($receiptDateRaw)) : date('Y-m-d H:i:s');
        $discountAmount = max(0, (float) $this->input('discount_amount', 0));
        $paidAmount = max(0, (float) $this->input('paid_amount', 0));
        $cashAccountId = (int) $this->input('cash_account_id', 1);
        $paymentMethod = (string) $this->input('payment_method', 'cash');
        $note = trim((string) $this->input('note', ''));
        $confirmNow = ((string) $this->input('action_type', 'draft')) === 'confirm';

        if ($warehouseId <= 0 || $supplierId <= 0) {
            Session::setFlash('danger', 'Vui lòng chọn Kho nhập và Nhà cung cấp.');
            $this->redirect('/purchases/create');
        }

        $productIds = $_POST['item_product_id'] ?? [];
        $unitIds = $_POST['item_unit_id'] ?? [];
        $quantities = $_POST['item_quantity'] ?? [];
        $unitPrices = $_POST['item_unit_price'] ?? [];
        $discPercents = $_POST['item_discount_percent'] ?? [];
        $taxPercents = $_POST['item_tax_percent'] ?? [];
        $batchCodes = $_POST['item_batch_code'] ?? [];
        $mfgDates = $_POST['item_manufacture_date'] ?? [];
        $expDates = $_POST['item_expiry_date'] ?? [];

        $items = [];
        if (is_array($productIds)) {
            foreach ($productIds as $idx => $pid) {
                $pidInt = (int) $pid;
                $qty = (float) ($quantities[$idx] ?? 0);
                if ($pidInt <= 0 || $qty <= 0) {
                    continue;
                }
                $items[] = [
                    'product_id' => $pidInt,
                    'unit_id' => (int) ($unitIds[$idx] ?? 0),
                    'quantity' => $qty,
                    'unit_price' => (float) ($unitPrices[$idx] ?? 0),
                    'discount_percent' => (float) ($discPercents[$idx] ?? 0),
                    'tax_percent' => (float) ($taxPercents[$idx] ?? 0),
                    'batch_code' => (string) ($batchCodes[$idx] ?? ''),
                    'manufacture_date' => (string) ($mfgDates[$idx] ?? ''),
                    'expiry_date' => (string) ($expDates[$idx] ?? ''),
                ];
            }
        }

        if ($items === []) {
            Session::setFlash('danger', 'Vui lòng thêm ít nhất 1 sản phẩm với số lượng lớn hơn 0.');
            $this->redirect('/purchases/create');
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        $storeId = (int) ($user['store_id'] ?? 1);

        try {
            $receiptId = (new Purchase())->createReceipt(
                [
                    'store_id' => $storeId,
                    'warehouse_id' => $warehouseId,
                    'supplier_id' => $supplierId,
                    'receipt_date' => $receiptDate,
                    'discount_amount' => $discountAmount,
                    'paid_amount' => $paidAmount,
                    'note' => $note !== '' ? $note : null,
                ],
                $items,
                $confirmNow,
                $userId,
                $cashAccountId,
                $paymentMethod
            );

            Session::setFlash('success', $confirmNow ? 'Đã lập và xác nhận nhập kho thành công.' : 'Đã lưu phiếu nhập hàng nháp.');
            $this->redirect('/purchases/' . $receiptId);
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể lưu phiếu nhập: ' . $e->getMessage());
            $this->redirect('/purchases/create');
        }
    }

    public function show(string $id): void
    {
        $purchaseModel = new Purchase();
        $receipt = $purchaseModel->findDetail((int) $id);
        if ($receipt === null) {
            Session::setFlash('danger', 'Không tìm thấy phiếu nhập hàng.');
            $this->redirect('/purchases');
        }

        $cashAccounts = $purchaseModel->getActiveCashAccounts();

        $this->view('purchases/detail', [
            'pageTitle' => 'Phiếu nhập ' . $receipt['receipt_code'],
            'receipt' => $receipt,
            'cashAccounts' => $cashAccounts,
        ]);
    }

    public function confirm(string $id): void
    {
        $receiptId = (int) $id;
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        $cashAccountId = (int) $this->input('cash_account_id', 1);
        $paymentMethod = (string) $this->input('payment_method', 'cash');

        try {
            (new Purchase())->confirmReceipt($receiptId, $userId, $cashAccountId, $paymentMethod);
            Session::setFlash('success', 'Đã xác nhận nhập kho, cập nhật lô hàng và công nợ/quỹ tiền.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Xác nhận thất bại: ' . $e->getMessage());
        }

        $this->redirect('/purchases/' . $receiptId);
    }

    public function cancel(string $id): void
    {
        $receiptId = (int) $id;
        $reason = trim((string) $this->input('cancel_reason', ''));
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            (new Purchase())->cancelReceipt($receiptId, $userId, $reason);
            Session::setFlash('success', 'Đã hủy phiếu nhập hàng và đảo ngược các bút toán liên quan.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể hủy phiếu nhập: ' . $e->getMessage());
        }

        $this->redirect('/purchases/' . $receiptId);
    }

    public function printView(string $id): void
    {
        $receipt = (new Purchase())->findDetail((int) $id);
        if ($receipt === null) {
            Session::setFlash('danger', 'Không tìm thấy phiếu nhập hàng.');
            $this->redirect('/purchases');
        }

        $this->view('purchases/print', [
            'pageTitle' => 'In phiếu nhập ' . $receipt['receipt_code'],
            'receipt' => $receipt,
        ], null);
    }
}
