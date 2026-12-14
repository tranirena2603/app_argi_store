<?php
$statusMap = [
    'completed' => ['Hoàn tất', 'success'],
    'cancelled' => ['Đã hủy', 'danger'],
    'draft' => ['Nháp', 'secondary'],
];
$payMap = [
    'paid' => ['Đã thu đủ', 'success'],
    'partial' => ['Thu 1 phần', 'warning'],
    'unpaid' => ['Ghi nợ', 'danger'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Lịch sử Hóa đơn Bán hàng</h2>
        <p class="text-muted small mb-0">Tra cứu hóa đơn POS, tình trạng thu tiền, công nợ khách hàng và in lại hóa đơn.</p>
    </div>
    <?php if (can('sales.pos')): ?>
        <a href="<?= e(url('/sales')) ?>" class="btn btn-agri">
            <i class="bi bi-cart-plus me-1"></i> Mở màn hình POS
        </a>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/sales/history')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="Mã HĐ, tên/SĐT khách hàng...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    <option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>>Hoàn tất</option>
                    <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Thu tiền</label>
                <select class="form-select" name="payment_status">
                    <option value="">Tất cả</option>
                    <option value="paid" <?= $filters['payment_status'] === 'paid' ? 'selected' : '' ?>>Đã thu đủ</option>
                    <option value="partial" <?= $filters['payment_status'] === 'partial' ? 'selected' : '' ?>>Thu 1 phần</option>
                    <option value="unpaid" <?= $filters['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Ghi nợ</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Từ ngày</label>
                <input type="date" class="form-control" name="from_date" value="<?= e($filters['from_date']) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/sales/history')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Mã HĐ</th>
                <th>Thời gian</th>
                <th>Khách hàng</th>
                <th>Kho xuất</th>
                <th class="text-end">Tổng tiền</th>
                <th class="text-end">Đã thu</th>
                <th class="text-end">Còn nợ</th>
                <th class="text-center">Thanh toán</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($sales === []): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">Không có hóa đơn nào.</td></tr>
            <?php else: ?>
                <?php foreach ($sales as $s): ?>
                    <?php
                    [$sLbl, $sClr] = $statusMap[$s['status']] ?? [$s['status'], 'secondary'];
                    [$pLbl, $pClr] = $payMap[$s['payment_status']] ?? [$s['payment_status'], 'secondary'];
                    ?>
                    <tr>
                        <td><a href="<?= e(url('/sales/' . $s['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($s['invoice_code']) ?></a></td>
                        <td><?= e(format_datetime($s['sale_date'])) ?></td>
                        <td><?= e($s['customer_name']) ?></td>
                        <td><?= e($s['warehouse_name']) ?></td>
                        <td class="text-end fw-semibold"><?= e(format_money($s['total_amount'])) ?></td>
                        <td class="text-end text-success"><?= e(format_money($s['paid_amount'])) ?></td>
                        <td class="text-end text-danger"><?= e(format_money($s['debt_amount'])) ?></td>
                        <td class="text-center"><span class="badge bg-<?= e($pClr) ?>-subtle text-<?= e($pClr) ?>"><?= e($pLbl) ?></span></td>
                        <td class="text-center"><span class="badge bg-<?= e($sClr) ?>-subtle text-<?= e($sClr) ?>"><?= e($sLbl) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(url('/sales/' . $s['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                            <a href="<?= e(url('/sales/' . $s['id'] . '/print')) ?>" target="_blank" class="btn btn-sm btn-outline-dark"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
