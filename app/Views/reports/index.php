<?php
$reportTabs = [
    'revenue_daily' => ['Doanh thu theo ngày', false],
    'profit_summary' => ['Lợi nhuận gộp', true],
    'top_products' => ['Top bán chạy', false],
    'purchases_supplier' => ['Nhập hàng theo NCC', false],
    'stock_summary' => ['Tồn kho hiện tại', false],
    'expiry_batches' => ['Lô & Hạn sử dụng', false],
    'customer_debts' => ['Công nợ phải thu', false],
    'supplier_debts' => ['Công nợ phải trả', false],
    'cash_flow' => ['Sổ quỹ thu chi', false],
    'expenses' => ['Chi phí vận hành', false],
];
$moneyCols = $report['moneyCols'] ?? [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Báo cáo Thống kê (10 Chuyên đề)</h2>
        <p class="text-muted small mb-0">Phân tích doanh thu, lợi nhuận, tồn kho FEFO, công nợ, thu chi và xuất file Excel/PDF.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('/reports/export?type=' . urlencode($type) . '&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate))) ?>"
           class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel (.csv)
        </a>
        <a href="<?= e(url('/reports/print?type=' . urlencode($type) . '&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate))) ?>"
           target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-printer me-1"></i> In / Xuất PDF
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/reports')) ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Chọn loại báo cáo</label>
                <select class="form-select" name="type" onchange="this.form.submit()">
                    <?php foreach ($reportTabs as $k => [$lbl, $needProfit]): ?>
                        <?php if ($needProfit && !$canProfit) continue; ?>
                        <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Từ ngày</label>
                <input type="date" class="form-control" name="from_date" value="<?= e($fromDate) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Đến ngày</label>
                <input type="date" class="form-control" name="to_date" value="<?= e($toDate) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-agri w-100"><i class="bi bi-funnel me-1"></i> Xem báo cáo</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= e($report['title']) ?></span>
        <small class="text-muted"><?= e(count($report['rows'])) ?> dòng dữ liệu</small>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <?php foreach ($report['columns'] as $col): ?>
                    <th><?= e($col) ?></th>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php if ($report['rows'] === []): ?>
                <tr><td colspan="<?= e((string) max(1, count($report['columns']))) ?>" class="text-center text-muted py-4">Không có dữ liệu trong khoảng thời gian đã chọn.</td></tr>
            <?php else: ?>
                <?php foreach ($report['rows'] as $row): ?>
                    <tr>
                        <?php foreach ($row as $idx => $cell): ?>
                            <td class="<?= in_array($idx, $moneyCols, true) ? 'fw-semibold text-end' : '' ?>">
                                <?php if (in_array($idx, $moneyCols, true)): ?>
                                    <?= e(format_money($cell)) ?>
                                <?php elseif (is_float($cell)): ?>
                                    <?= e(format_qty($cell)) ?>
                                <?php else: ?>
                                    <?= e((string) $cell) ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
