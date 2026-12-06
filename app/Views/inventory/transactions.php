<?php
$txTypeLabels = [
    'purchase_in' => ['Nhập hàng', 'success'],
    'sale_out' => ['Xuất bán', 'primary'],
    'transfer_out' => ['Chuyển xuất', 'info'],
    'transfer_in' => ['Chuyển nhập', 'info'],
    'sale_return_in' => ['Khách trả', 'warning'],
    'purchase_return_out' => ['Trả NCC', 'warning'],
    'stocktake_adjust' => ['Kiểm kê', 'secondary'],
    'manual_adjust' => ['Điều chỉnh', 'secondary'],
    'purchase_cancel_out' => ['Hủy nhập', 'danger'],
    'sale_cancel_in' => ['Hủy bán', 'danger'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Thẻ kho &amp; Lịch sử Biến động Kho</h2>
        <p class="text-muted small mb-0">Sổ cái bất biến ghi nhận mọi giao dịch nhập, xuất, chuyển kho, kiểm kê và điều chỉnh.</p>
    </div>
    <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Quay lại Tồn kho
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/inventory/transactions')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="Mã GD, chứng từ, SP, mã lô...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Kho</label>
                <select class="form-select" name="warehouse_id">
                    <option value="">Tất cả kho</option>
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= e((string) $w['id']) ?>" <?= (string) $filters['warehouse_id'] === (string) $w['id'] ? 'selected' : '' ?>>
                            <?= e($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Loại giao dịch</label>
                <select class="form-select" name="tx_type">
                    <option value="">Tất cả</option>
                    <?php foreach ($txTypeLabels as $k => [$lbl, $clr]): ?>
                        <option value="<?= e($k) ?>" <?= $filters['tx_type'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Từ ngày</label>
                <input type="date" class="form-control" name="from_date" value="<?= e($filters['from_date']) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/inventory/transactions')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Thời gian / Mã GD</th>
                <th>Loại</th>
                <th>Sản phẩm / Lô</th>
                <th>Kho</th>
                <th>Chứng từ</th>
                <th class="text-end">Tồn trước</th>
                <th class="text-end">Thay đổi</th>
                <th class="text-end">Tồn sau</th>
                <th>Diễn giải</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($transactions === []): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Chưa có giao dịch kho nào.</td></tr>
            <?php else: ?>
                <?php foreach ($transactions as $tx): ?>
                    <?php
                    [$lbl, $clr] = $txTypeLabels[$tx['transaction_type']] ?? [$tx['transaction_type'], 'secondary'];
                    $chg = (float) $tx['quantity_change'];
                    ?>
                    <tr>
                        <td>
                            <div><?= e(format_datetime($tx['created_at'])) ?></div>
                            <small class="text-muted"><code><?= e($tx['transaction_code']) ?></code></small>
                        </td>
                        <td><span class="badge bg-<?= e($clr) ?>-subtle text-<?= e($clr) ?>"><?= e($lbl) ?></span></td>
                        <td>
                            <div class="fw-semibold"><?= e($tx['product_name']) ?></div>
                            <small class="text-muted">Lô: <code><?= e($tx['batch_code']) ?></code></small>
                        </td>
                        <td><?= e($tx['warehouse_name']) ?></td>
                        <td><code><?= e($tx['reference_code'] ?? '-') ?></code></td>
                        <td class="text-end text-muted"><?= e(format_qty($tx['quantity_before'])) ?></td>
                        <td class="text-end fw-bold <?= $chg >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= $chg >= 0 ? '+' : '' ?><?= e(format_qty($chg)) ?> <?= e($tx['unit_name']) ?>
                        </td>
                        <td class="text-end fw-semibold"><?= e(format_qty($tx['quantity_after'])) ?></td>
                        <td>
                            <div><?= e($tx['note'] ?? '-') ?></div>
                            <small class="text-muted"><?= e($tx['staff_name'] ?? '') ?></small>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
