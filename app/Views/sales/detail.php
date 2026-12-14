<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h2 class="h4 fw-bold mb-0">Hóa đơn <?= e($sale['invoice_code']) ?></h2>
            <span class="badge bg-<?= $sale['status'] === 'completed' ? 'success' : 'danger' ?>-subtle text-<?= $sale['status'] === 'completed' ? 'success' : 'danger' ?>">
                <?= $sale['status'] === 'completed' ? 'Hoàn tất' : 'Đã hủy' ?>
            </span>
        </div>
        <small class="text-muted">Ngày bán: <?= e(format_datetime($sale['sale_date'])) ?> · Nhân viên: <?= e($sale['staff_name']) ?></small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('/sales/' . $sale['id'] . '/print')) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-printer me-1"></i> In hóa đơn
        </a>
        <?php if ($sale['status'] === 'completed' && can('returns.manage')): ?>
            <a href="<?= e(url('/returns/sales/create?sale_id=' . $sale['id'])) ?>" class="btn btn-outline-warning btn-sm">
                <i class="bi bi-arrow-return-left me-1"></i> Khách trả hàng
            </a>
        <?php endif; ?>
        <?php if ($sale['status'] === 'completed' && can('sales.cancel')): ?>
            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelSaleModal">
                <i class="bi bi-x-circle me-1"></i> Hủy hóa đơn
            </button>
        <?php endif; ?>
        <a href="<?= e(url('/sales/history')) ?>" class="btn btn-outline-secondary btn-sm">Danh sách</a>
    </div>
</div>

<?php if ($sale['status'] === 'cancelled'): ?>
    <div class="alert alert-danger">
        <strong>Hóa đơn đã hủy</strong> bởi <?= e($sale['cancelled_by_name'] ?? '') ?> lúc <?= e(format_datetime($sale['cancelled_at'])) ?>.
        Lý do: <?= e($sale['cancel_reason'] ?? '') ?>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person me-2 text-success"></i>Khách hàng &amp; Kho xuất</div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-4 text-muted">Khách hàng</dt><dd class="col-8 fw-semibold"><?= e($sale['customer_name']) ?></dd>
                    <dt class="col-4 text-muted">Điện thoại</dt><dd class="col-8"><?= e($sale['customer_phone'] ?? '-') ?></dd>
                    <dt class="col-4 text-muted">Vùng / Cây trồng</dt><dd class="col-8"><?= e(trim(($sale['growing_area'] ?? '') . ' ' . ($sale['crop_type'] ?? '')) ?: '-') ?></dd>
                    <dt class="col-4 text-muted">Kho xuất</dt><dd class="col-8"><?= e($sale['warehouse_name']) ?></dd>
                    <dt class="col-4 text-muted">Ghi chú</dt><dd class="col-8 mb-0"><?= e($sale['note'] ?? '-') ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-cash-stack me-2 text-warning"></i>Thanh toán</div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-5 text-muted">Tạm tính</dt><dd class="col-7 text-end"><?= e(format_money($sale['subtotal'])) ?></dd>
                    <dt class="col-5 text-muted">Chiết khấu HĐ</dt><dd class="col-7 text-end">-<?= e(format_money($sale['discount_amount'])) ?></dd>
                    <dt class="col-5 text-muted">Thuế VAT (<?= e((string) $sale['tax_percent']) ?>%)</dt><dd class="col-7 text-end"><?= e(format_money($sale['tax_amount'])) ?></dd>
                    <dt class="col-5 fw-bold">Tổng thanh toán</dt><dd class="col-7 text-end fw-bold text-success fs-6"><?= e(format_money($sale['total_amount'])) ?></dd>
                    <dt class="col-5 text-muted">Đã thanh toán</dt><dd class="col-7 text-end fw-semibold"><?= e(format_money($sale['paid_amount'])) ?></dd>
                    <dt class="col-5 text-muted">Còn nợ</dt><dd class="col-7 text-end fw-bold text-danger mb-0"><?= e(format_money($sale['debt_amount'])) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-box-seam me-2 text-primary"></i>Chi tiết hàng hóa (Lô xuất FEFO)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Sản phẩm</th>
                <th>Lô FEFO / HSD</th>
                <th class="text-end">SL bán</th>
                <th class="text-end">Đơn giá</th>
                <th class="text-end">Thành tiền</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($sale['details'] as $i => $d): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($d['product_name']) ?></div>
                        <small class="text-muted"><?= e($d['sku']) ?></small>
                    </td>
                    <td>
                        <code><?= e($d['batch_code']) ?></code>
                        <?php if (!empty($d['expiry_date'])): ?>
                            <small class="text-muted d-block">HSD: <?= e(format_date($d['expiry_date'])) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= e(format_qty($d['quantity'])) ?> <?= e($d['unit_name']) ?></td>
                    <td class="text-end"><?= e(format_money($d['unit_price'])) ?></td>
                    <td class="text-end fw-semibold"><?= e(format_money($d['line_total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($sale['status'] === 'completed' && can('sales.cancel')): ?>
<div class="modal fade" id="cancelSaleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/sales/' . $sale['id'] . '/cancel')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger">Hủy hóa đơn <?= e($sale['invoice_code']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Hệ thống sẽ nhập hoàn tồn kho theo đúng lô FEFO, giảm nợ khách hàng và hoàn tiền quỹ đã thu.</p>
                <label class="form-label small fw-semibold">Lý do hủy <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="cancel_reason" required placeholder="VD: Khách đổi ý, lập nhầm đơn...">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-danger">Xác nhận hủy hóa đơn</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
