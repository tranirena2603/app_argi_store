<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Inventory;
use App\Models\Transfer;
use Throwable;

/**
 * Quan ly Chuyen kho noi bo theo lo hang
 */
class TransferController extends Controller
{
    public function index(): void
    {
        $transfers = (new Transfer())->getAll();
        $this->view('transfers/index', [
            'pageTitle' => 'Chuyển kho nội bộ',
            'transfers' => $transfers,
        ]);
    }

    public function create(): void
    {
        $warehouses = (new Inventory())->getActiveWarehouses();
        $fromWhId = (int) $this->input('from_warehouse_id', !empty($warehouses) ? (int) $warehouses[0]['id'] : 1);
        $batches = (new Transfer())->getWarehouseAvailableBatches($fromWhId);

        $this->view('transfers/create', [
            'pageTitle' => 'Tạo phiếu chuyển kho',
            'warehouses' => $warehouses,
            'fromWhId' => $fromWhId,
            'batches' => $batches,
        ]);
    }

    public function store(): void
    {
        $fromWh = (int) $this->input('from_warehouse_id', 0);
        $toWh = (int) $this->input('to_warehouse_id', 0);
        $note = trim((string) $this->input('note', ''));
        $confirmNow = ((string) $this->input('action_type', 'confirm')) === 'confirm';

        $pids = $_POST['product_id'] ?? [];
        $bids = $_POST['batch_id'] ?? [];
        $qtys = $_POST['quantity'] ?? [];

        $lines = [];
        if (is_array($pids)) {
            foreach ($pids as $idx => $pid) {
                $qty = (float) ($qtys[$idx] ?? 0);
                if ($qty > 0) {
                    $lines[] = [
                        'product_id' => (int) $pid,
                        'batch_id' => (int) ($bids[$idx] ?? 0),
                        'quantity' => $qty,
                    ];
                }
            }
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            $id = (new Transfer())->createAndConfirmTransfer($fromWh, $toWh, $lines, $note, $confirmNow, $userId);
            Session::setFlash('success', $confirmNow ? 'Đã chuyển kho thành công.' : 'Đã lưu phiếu chuyển kho nháp.');
            $this->redirect('/transfers/' . $id);
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể chuyển kho: ' . $e->getMessage());
            $this->redirect('/transfers/create?from_warehouse_id=' . $fromWh);
        }
    }

    public function show(string $id): void
    {
        $transfer = (new Transfer())->findDetail((int) $id);
        if ($transfer === null) {
            Session::setFlash('danger', 'Không tìm thấy phiếu chuyển kho.');
            $this->redirect('/transfers');
        }

        $this->view('transfers/detail', [
            'pageTitle' => 'Phiếu chuyển kho ' . $transfer['transfer_code'],
            'transfer' => $transfer,
        ]);
    }

    public function confirm(string $id): void
    {
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        try {
            (new Transfer())->confirmTransfer((int) $id, $userId);
            Session::setFlash('success', 'Đã xác nhận chuyển kho thành công.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Xác nhận thất bại: ' . $e->getMessage());
        }
        $this->redirect('/transfers/' . (int) $id);
    }
}
