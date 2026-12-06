<?php
$statusMap = [
    'draft' => ['Nháp', 'secondary'],
    'confirmed' => ['Đã nhập kho', 'success'],
    'cancelled' => ['Đã hủy', 'danger'],
];
$payStatusMap = [
    'unpaid' => ['Chưa trả', 'danger'],
    'partial' => ['Trả một phần', 'warning'],
    'paid' => ['Đã trả đủ', 'success'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Phiếu nhập hàng</h2>
        <p class="text-muted small mb-0">Quản lý nhập hàng theo lô sản xuất, hạn sử dụng, quy đổi đa ĐVT và công nợ NCC.</p>
    </div>
    <?php if (can('purchases.manage')): ?>
        <a href="<?= e(url('/purchases/create')) ?>" class="btn btn-agri">
            <i class="bi bi-plus-circle me-1"></i> Tạo phiếu nhập hàng
        </a>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/purchases')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="Số phiếu, tên/mã NCC...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Kho nhập</label>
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
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    <option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>>Nháp</option>
                    <option value="confirmed" <?= $filters['status'] === 'confirmed' ? 'selected' : '' ?>>Đã nhập kho</option>
                    <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Từ ngày</label>
                <input type="date" class="form-control" name="from_date" value="<?= e($filters['from_date']) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/purchases')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Số phiếu</th>
                <th>Ngày nhập</th>
                <th>Nhà cung cấp</th>
                <th>Kho nhập</th>
                <th class="text-end">Tổng tiền</th>
                <th class="text-end">Còn nợ</th>
                <th class="text-center">Thanh toán</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($receipts === []): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Chưa có phiếu nhập hàng nào.</td></tr>
            <?php else: ?>
                <?php foreach ($receipts as $pr): ?>
                    <?php
                    [$stLabel, $stColor] = $statusMap[$pr['status']] ?? [$pr['status'], 'secondary'];
                    [$pLabel, $pColor] = $payStatusMap[$pr['payment_status']] ?? [$pr['payment_status'], 'secondary'];
                    ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/purchases/' . $pr['id'])) ?>" class="fw-semibold text-decoration-none">
                                <?= e($pr['receipt_code']) ?>
                            </a>
                        </td>
                        <td class="small"><?= e(format_datetime($pr['receipt_date'])) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($pr['supplier_name']) ?></div>
                            <small class="text-muted"><?= e($pr['supplier_code']) ?></small>
                        </td>
                        <td class="small"><?= e($pr['warehouse_name']) ?></td>
                        <td class="text-end fw-semibold"><?= e(format_money($pr['total_amount'])) ?></td>
                        <td class="text-end text-danger"><?= e(format_money($pr['debt_amount'])) ?></td>
                        <td class="text-center"><span class="badge bg-<?= e($pColor) ?>-subtle text-<?= e($pColor) ?>"><?= e($pLabel) ?></span></td>
                        <td class="text-center"><span class="badge bg-<?= e($stColor) ?>-subtle text-<?= e($stColor) ?>"><?= e($stLabel) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(url('/purchases/' . $pr['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="Xem chi tiết">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="<?= e(url('/purchases/' . $pr['id'] . '/print')) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="In phiếu">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
