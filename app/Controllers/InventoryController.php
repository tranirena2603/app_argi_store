<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Setting;
use Throwable;

/**
 * Quan ly Ton kho theo Lo/HSD (FEFO), Dieu chinh kho va So cai Bien dong kho
 */
class InventoryController extends Controller
{
    public function index(): void
    {
        $warningDays = (int) (new Setting())->getValue('expiry_warning_days', env_val('EXPIRY_WARNING_DAYS', 30));
        if ($warningDays <= 0) {
            $warningDays = 30;
        }

        $filters = [
            'q' => trim((string) $this->input('q', '')),
            'warehouse_id' => $this->input('warehouse_id', ''),
            'category_id' => $this->input('category_id', ''),
            'expiry_status' => (string) $this->input('expiry_status', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $inventory = new Inventory();
        $result = $inventory->paginateBatchStocks($filters, $page, 20, $warningDays);
        $summary = $inventory->getInventorySummary();
        $warehouses = $inventory->getActiveWarehouses();
        $categories = (new Category())->getActiveList();

        $this->view('inventory/index', [
            'pageTitle' => 'Quản lý kho & Lô HSD (FEFO)',
            'stocks' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'summary' => $summary,
            'warehouses' => $warehouses,
            'categories' => $categories,
            'warningDays' => $warningDays,
        ]);
    }

    public function transactions(): void
    {
        $filters = [
            'q' => trim((string) $this->input('q', '')),
            'warehouse_id' => $this->input('warehouse_id', ''),
            'tx_type' => (string) $this->input('tx_type', ''),
            'from_date' => (string) $this->input('from_date', ''),
            'to_date' => (string) $this->input('to_date', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $inventory = new Inventory();
        $result = $inventory->paginateTransactions($filters, $page, 20);
        $warehouses = $inventory->getActiveWarehouses();

        $this->view('inventory/transactions', [
            'pageTitle' => 'Thẻ kho & Lịch sử biến động',
            'transactions' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'warehouses' => $warehouses,
        ]);
    }

    public function adjust(): void
    {
        $warehouseId = (int) $this->input('warehouse_id', 0);
        $productId = (int) $this->input('product_id', 0);
        $batchId = (int) $this->input('batch_id', 0);
        $qtyChange = (float) $this->input('quantity_change', 0);
        $note = trim((string) $this->input('note', ''));

        if ($warehouseId <= 0 || $productId <= 0 || $batchId <= 0 || abs($qtyChange) < 0.0001 || $note === '') {
            Session::setFlash('danger', 'Vui lòng nhập đầy đủ thông tin điều chỉnh kho và lý do.');
            $this->redirect('/inventory');
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            $db = Database::getInstance();
            $db->transaction(function () use ($warehouseId, $productId, $batchId, $qtyChange, $note, $userId, $db): void {
                $costPrice = (float) $db->fetchColumn(
                    'SELECT cost_price FROM product_batches WHERE id = :id LIMIT 1',
                    ['id' => $batchId]
                );

                $res = (new Inventory())->adjustStock(
                    $warehouseId,
                    $productId,
                    $batchId,
                    $qtyChange,
                    'manual_adjust',
                    'manual_adjust',
                    null,
                    null,
                    $costPrice,
                    $note,
                    $userId
                );

                AuditLogger::log('manual_adjust', 'warehouse_stocks', $batchId, null, [
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'quantity_change' => $qtyChange,
                    'transaction_code' => $res['transaction_code'],
                    'note' => $note,
                ], $userId);
            });

            Session::setFlash('success', 'Đã điều chỉnh tồn kho và ghi thẻ kho thành công.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Điều chỉnh kho thất bại: ' . $e->getMessage());
        }

        $this->redirect('/inventory');
    }

    public function fefoPreview(): void
    {
        $warehouseId = (int) $this->input('warehouse_id', 0);
        $productId = (int) $this->input('product_id', 0);
        $baseQty = (float) $this->input('base_qty', 0);
        $allowExpired = (string) (new Setting())->getValue('allow_sell_expired', '0') === '1';

        try {
            $allocations = (new Inventory())->allocateFefo($warehouseId, $productId, $baseQty, $allowExpired, false);
            $this->jsonSuccess('Phân bổ FEFO thành công', $allocations);
        } catch (Throwable $e) {
            $this->jsonError($e->getMessage(), [], 422);
        }
    }
}
