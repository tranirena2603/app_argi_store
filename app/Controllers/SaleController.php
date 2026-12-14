<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Inventory;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use Throwable;

/**
 * Ban hang POS, lich su hoa don, thanh toan & huy hoa don
 */
class SaleController extends Controller
{
    public function pos(): void
    {
        $saleModel = new Sale();
        $warehouses = (new Inventory())->getActiveWarehouses();
        $customers = $saleModel->getActiveCustomers();
        $cashAccounts = (new Purchase())->getActiveCashAccounts();
        $settingModel = new Setting();
        $defaultTax = (float) $settingModel->getValue('default_tax_percent', 0);
        $allowExpired = (string) $settingModel->getValue('allow_sell_expired', '0') === '1';

        $defaultWhId = !empty($warehouses) ? (int) $warehouses[0]['id'] : 1;
        $initialProducts = $saleModel->searchPosProducts($defaultWhId, '', $allowExpired);

        $this->view('sales/pos', [
            'pageTitle' => 'Bán hàng tại quầy (POS)',
            'warehouses' => $warehouses,
            'customers' => $customers,
            'cashAccounts' => $cashAccounts,
            'defaultTax' => $defaultTax,
            'initialProducts' => $initialProducts,
        ]);
    }

    public function apiProducts(): void
    {
        $warehouseId = (int) $this->input('warehouse_id', 1);
        $q = trim((string) $this->input('q', ''));
        $allowExpired = (string) (new Setting())->getValue('allow_sell_expired', '0') === '1';

        $products = (new Sale())->searchPosProducts($warehouseId, $q, $allowExpired);
        $this->jsonSuccess('Tải sản phẩm POS thành công', $products);
    }

    public function store(): void
    {
        $input = $this->allInput();
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        $input['store_id'] = (int) ($user['store_id'] ?? 1);

        try {
            $saleId = (new Sale())->createSale($input, $userId);
            $sale = (new Sale())->findDetail($saleId);

            $this->jsonSuccess('Thanh toán & xuất kho FEFO thành công!', [
                'sale_id' => $saleId,
                'invoice_code' => $sale['invoice_code'] ?? '',
                'change_amount' => (float) ($sale['change_amount'] ?? 0),
                'detail_url' => url('/sales/' . $saleId),
                'print_url' => url('/sales/' . $saleId . '/print'),
            ], 201);
        } catch (Throwable $e) {
            $this->jsonError($e->getMessage(), [], 422);
        }
    }

    public function history(): void
    {
        $filters = [
            'q' => trim((string) $this->input('q', '')),
            'warehouse_id' => $this->input('warehouse_id', ''),
            'status' => (string) $this->input('status', ''),
            'payment_status' => (string) $this->input('payment_status', ''),
            'from_date' => (string) $this->input('from_date', ''),
            'to_date' => (string) $this->input('to_date', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $saleModel = new Sale();
        $result = $saleModel->paginate($filters, $page, 15);
        $warehouses = (new Inventory())->getActiveWarehouses();

        $this->view('sales/index', [
            'pageTitle' => 'Lịch sử Hóa đơn bán hàng',
            'sales' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'warehouses' => $warehouses,
        ]);
    }

    public function show(string $id): void
    {
        $sale = (new Sale())->findDetail((int) $id);
        if ($sale === null) {
            Session::setFlash('danger', 'Không tìm thấy hóa đơn bán hàng.');
            $this->redirect('/sales/history');
        }

        $this->view('sales/detail', [
            'pageTitle' => 'Hóa đơn ' . $sale['invoice_code'],
            'sale' => $sale,
        ]);
    }

    public function cancel(string $id): void
    {
        $saleId = (int) $id;
        $reason = trim((string) $this->input('cancel_reason', ''));
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            (new Sale())->cancelSale($saleId, $userId, $reason);
            Session::setFlash('success', 'Đã hủy hóa đơn và hoàn kho/công nợ/quỹ tiền thành công.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể hủy hóa đơn: ' . $e->getMessage());
        }

        $this->redirect('/sales/' . $saleId);
    }

    public function printView(string $id): void
    {
        $sale = (new Sale())->findDetail((int) $id);
        if ($sale === null) {
            Session::setFlash('danger', 'Không tìm thấy hóa đơn.');
            $this->redirect('/sales/history');
        }

        $this->view('sales/print', [
            'pageTitle' => 'Hóa đơn ' . $sale['invoice_code'],
            'sale' => $sale,
        ], null);
    }
}
