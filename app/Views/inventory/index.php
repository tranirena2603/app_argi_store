<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Quản lý Kho &amp; Lô Hạn sử dụng (FEFO)</h2>
        <p class="text-muted small mb-0">Theo dõi tồn kho thực tế theo từng kho, từng lô sản xuất và cảnh báo hạn sử dụng.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('/inventory/transactions')) ?>" class="btn btn-outline-primary">
            <i class="bi bi-clock-history me-1"></i> Thẻ kho / Biến động
        </a>
        <?php if (can('purchases.manage')): ?>
            <a href="<?= e(url('/purchases/create')) ?>" class="btn btn-agri">
                <i class="bi bi-box-arrow-in-down me-1"></i> Nhập hàng
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Tổng giá trị tồn kho</div>
                <div class="h4 fw-bold text-success mb-0"><?= e(format_money($summary['total_value'])) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Số mặt hàng còn tồn</div>
                <div class="h4 fw-bold text-dark mb-0"><?= e((string) $summary['product_count']) ?> sản phẩm</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Số lô hàng đang lưu kho</div>
                <div class="h4 fw-bold text-primary mb-0"><?= e((string) $summary['batch_count']) ?> lô</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/inventory')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="SKU, tên SP, mã lô...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Kho hàng</label>
                <select class="form-select" name="warehouse_id">
                    <option value="">Tất cả kho</option>
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= e((string) $w['id']) ?>" <?= (string) $filters['warehouse_id'] === (string) $w['id'] ? 'selected' : '' ?>>
                            <?= e($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tình trạng HSD</label>
                <select class="form-select" name="expiry_status">
                    <option value="">Tất cả lô còn tồn</option>
                    <option value="expired" <?= $filters['expiry_status'] === 'expired' ? 'selected' : '' ?>>Đã hết hạn</option>
                    <option value="expiring" <?= $filters['expiry_status'] === 'expiring' ? 'selected' : '' ?>>Sắp hết hạn (≤ <?= e((string) $warningDays) ?> ngày)</option>
                    <option value="valid" <?= $filters['expiry_status'] === 'valid' ? 'selected' : '' ?>>Còn hạn an toàn</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<!-- Batch Stock Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Sản phẩm</th>
                <th>Kho</th>
                <th>Mã lô</th>
                <th>NSX / HSD</th>
                <th class="text-center">Tình trạng HSD</th>
                <th class="text-end">Tồn kho</th>
                <th class="text-end">Giá trị tồn</th>
                <?php if (can('inventory.stocktake')): ?>
                    <th class="text-end">Điều chỉnh</th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php if ($stocks === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Không có dữ liệu tồn kho phù hợp.</td></tr>
            <?php else: ?>
                <?php foreach ($stocks as $row): ?>
                    <?php $daysLeft = $row['days_left'] !== null ? (int) $row['days_left'] : null; ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($row['product_name']) ?></div>
                            <small class="text-muted"><code><?= e($row['sku']) ?></code> · <?= e($row['category_name']) ?></small>
                        </td>
                        <td><?= e($row['warehouse_name']) ?></td>
                        <td><code><?= e($row['batch_code']) ?></code></td>
                        <td>
                            <div>NSX: <?= e(format_date($row['manufacture_date'])) ?></div>
                            <div>HSD: <strong><?= e(format_date($row['expiry_date'])) ?></strong></div>
                        </td>
                        <td class="text-center">
                            <?php if ($daysLeft === null): ?>
                                <span class="badge bg-light text-muted border">Không HSD</span>
                            <?php elseif ($daysLeft < 0): ?>
                                <span class="badge bg-danger">Hết hạn (<?= e((string) abs($daysLeft)) ?> ngày)</span>
                            <?php elseif ($daysLeft <= $warningDays): ?>
                                <span class="badge bg-warning text-dark">Còn <?= e((string) $daysLeft) ?> ngày</span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success">Còn <?= e((string) $daysLeft) ?> ngày</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-bold"><?= e(format_qty($row['quantity'])) ?> <?= e($row['unit_name']) ?></td>
                        <td class="text-end"><?= e(format_money($row['stock_value'])) ?></td>
                        <?php if (can('inventory.stocktake')): ?>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary btn-adjust-stock"
                                        data-wh="<?= e((string) $row['warehouse_id']) ?>"
                                        data-wh-name="<?= e($row['warehouse_name']) ?>"
                                        data-pid="<?= e((string) $row['product_id']) ?>"
                                        data-pname="<?= e($row['product_name']) ?>"
                                        data-bid="<?= e((string) $row['batch_id']) ?>"
                                        data-bcode="<?= e($row['batch_code']) ?>"
                                        data-qty="<?= e(format_qty($row['quantity'])) ?>"
                                        data-unit="<?= e($row['unit_name']) ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#adjustStockModal">
                                    <i class="bi bi-sliders"></i>
                                </button>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (can('inventory.stocktake')): ?>
<div class="modal fade" id="adjustStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/inventory/adjust')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="warehouse_id" id="adjWhId">
            <input type="hidden" name="product_id" id="adjProdId">
            <input type="hidden" name="batch_id" id="adjBatchId">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Điều chỉnh tồn kho theo lô</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-2 rounded bg-light small mb-3">
                    <div><strong>Sản phẩm:</strong> <span id="adjProdName"></span></div>
                    <div><strong>Kho:</strong> <span id="adjWhName"></span> · <strong>Lô:</strong> <code id="adjBatchCode"></code></div>
                    <div><strong>Tồn hiện tại:</strong> <span id="adjCurrentQty" class="fw-bold"></span></div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Số lượng điều chỉnh (+ tăng, - giảm) <span class="text-danger">*</span></label>
                    <input type="number" step="0.0001" class="form-control" name="quantity_change" required placeholder="VD: -2 hoặc +5">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Lý do điều chỉnh <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="note" required placeholder="VD: Hao hụt, rách bao, tiêu hủy hàng hết hạn...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Lưu điều chỉnh</button>
            </div>
        </form>
    </div>
</div>
<?php
$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-adjust-stock').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('adjWhId').value = btn.dataset.wh || '';
            document.getElementById('adjProdId').value = btn.dataset.pid || '';
            document.getElementById('adjBatchId').value = btn.dataset.bid || '';
            document.getElementById('adjProdName').textContent = btn.dataset.pname || '';
            document.getElementById('adjWhName').textContent = btn.dataset.whName || '';
            document.getElementById('adjBatchCode').textContent = btn.dataset.bcode || '';
            document.getElementById('adjCurrentQty').textContent = (btn.dataset.qty || '0') + ' ' + (btn.dataset.unit || '');
        });
    });
});
</script>
HTML;
?>
<?php endif; ?>
