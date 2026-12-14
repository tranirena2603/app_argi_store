<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Inventory;
use App\Models\Stocktake;
use App\Models\Transfer;
use Throwable;

/**
 * Quan ly Kiem ke kho va can bang ton kho theo lo
 */
class StocktakeController extends Controller
{
    public function index(): void
    {
        $stocktakes = (new Stocktake())->getAll();
        $this->view('stocktakes/index', [
            'pageTitle' => 'Kiểm kê kho',
            'stocktakes' => $stocktakes,
        ]);
    }

    public function create(): void
    {
        $warehouses = (new Inventory())->getActiveWarehouses();
        $whId = (int) $this->input('warehouse_id', !empty($warehouses) ? (int) $warehouses[0]['id'] : 1);
        $batches = (new Transfer())->getWarehouseAvailableBatches($whId);

        $this->view('stocktakes/create', [
            'pageTitle' => 'Tạo phiếu kiểm kê kho',
            'warehouses' => $warehouses,
            'warehouseId' => $whId,
            'batches' => $batches,
        ]);
    }

    public function store(): void
    {
        $whId = (int) $this->input('warehouse_id', 0);
        $note = trim((string) $this->input('note', ''));
        $confirmNow = ((string) $this->input('action_type', 'confirm')) === 'confirm';

        $pids = $_POST['product_id'] ?? [];
        $bids = $_POST['batch_id'] ?? [];
        $actuals = $_POST['actual_quantity'] ?? [];
        $reasons = $_POST['reason'] ?? [];

        $lines = [];
        if (is_array($pids)) {
            foreach ($pids as $idx => $pid) {
                $lines[] = [
                    'product_id' => (int) $pid,
                    'batch_id' => (int) ($bids[$idx] ?? 0),
                    'actual_quantity' => (float) ($actuals[$idx] ?? 0),
                    'reason' => (string) ($reasons[$idx] ?? ''),
                ];
            }
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            $id = (new Stocktake())->createStocktake($whId, $lines, $note, $confirmNow, $userId);
            Session::setFlash('success', $confirmNow ? 'Đã kiểm kê và cân bằng tồn kho thành công.' : 'Đã lưu phiếu kiểm kê nháp.');
            $this->redirect('/stocktakes/' . $id);
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể lưu kiểm kê: ' . $e->getMessage());
            $this->redirect('/stocktakes/create?warehouse_id=' . $whId);
        }
    }

    public function show(string $id): void
    {
        $st = (new Stocktake())->findDetail((int) $id);
        if ($st === null) {
            Session::setFlash('danger', 'Không tìm thấy phiếu kiểm kê.');
            $this->redirect('/stocktakes');
        }

        $this->view('stocktakes/detail', [
            'pageTitle' => 'Kiểm kê ' . $st['stocktake_code'],
            'stocktake' => $st,
        ]);
    }

    public function confirm(string $id): void
    {
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        try {
            (new Stocktake())->confirmStocktake((int) $id, $userId);
            Session::setFlash('success', 'Đã duyệt và cân bằng kho theo kết quả kiểm kê.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể duyệt kiểm kê: ' . $e->getMessage());
        }
        $this->redirect('/stocktakes/' . (int) $id);
    }
}
