<?php
$statusMap = [
    'draft' => ['Nháp (chưa nhập kho)', 'secondary'],
    'confirmed' => ['Đã xác nhận nhập kho', 'success'],
    'cancelled' => ['Đã hủy', 'danger'],
];
[$stLabel, $stColor] = $statusMap[$receipt['status']] ?? [$receipt['status'], 'secondary'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h2 class="h4 fw-bold mb-0">Phiếu nhập <?= e($receipt['receipt_code']) ?></h2>
            <span class="badge bg-<?= e($stColor) ?>-subtle text-<?= e($stColor) ?>"><?= e($stLabel) ?></span>
        </div>
        <small class="text-muted">Ngày nhập: <?= e(format_datetime($receipt['receipt_date'])) ?> · Người lập: <?= e($receipt['created_by_name']) ?></small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('/purchases/' . $receipt['id'] . '/print')) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-printer me-1"></i> In phiếu
        </a>
        <?php if ($receipt['status'] === 'draft' && can('purchases.manage')): ?>
            <button type="button" class="btn btn-agri btn-sm" data-bs-toggle="modal" data-bs-target="#confirmPurchaseModal">
                <i class="bi bi-check2-circle me-1"></i> Xác nhận nhập kho
            </button>
        <?php endif; ?>
        <?php if ($receipt['status'] !== 'cancelled' && can('purchases.manage')): ?>
            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelPurchaseModal">
                <i class="bi bi-x-circle me-1"></i> Hủy phiếu
            </button>
        <?php endif; ?>
        <a href="<?= e(url('/purchases')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Danh sách
        </a>
    </div>
</div>

<?php if ($receipt['status'] === 'cancelled'): ?>
    <div class="alert alert-danger">
        <strong>Phiếu đã hủy</strong> bởi <?= e($receipt['cancelled_by_name'] ?? '') ?> lúc <?= e(format_datetime($receipt['cancelled_at'])) ?>.
        Lý do: <?= e($receipt['cancel_reason'] ?? '') ?>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-truck me-2 text-success"></i>Nhà cung cấp &amp; Kho nhập</div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-4 text-muted">Nhà cung cấp</dt>
                    <dd class="col-8 fw-semibold"><?= e($receipt['supplier_name']) ?> (<?= e($receipt['supplier_code']) ?>)</dd>
                    <dt class="col-4 text-muted">Điện thoại NCC</dt>
                    <dd class="col-8"><?= e($receipt['supplier_phone'] ?? '-') ?></dd>
                    <dt class="col-4 text-muted">Kho nhập</dt>
                    <dd class="col-8 fw-semibold"><?= e($receipt['warehouse_name']) ?></dd>
                    <dt class="col-4 text-muted">Ghi chú</dt>
                    <dd class="col-8 mb-0"><?= e($receipt['note'] ?? '-') ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-cash-coin me-2 text-warning"></i>Giá trị &amp; Thanh toán</div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-5 text-muted">Tổng tiền hàng</dt>
                    <dd class="col-7 text-end"><?= e(format_money($receipt['subtotal'])) ?></dd>
                    <dt class="col-5 text-muted">Chiết khấu chung</dt>
                    <dd class="col-7 text-end">-<?= e(format_money($receipt['discount_amount'])) ?></dd>
                    <dt class="col-5 text-muted">Tiền thuế</dt>
                    <dd class="col-7 text-end"><?= e(format_money($receipt['tax_amount'])) ?></dd>
                    <dt class="col-5 fw-bold">Tổng phải trả</dt>
                    <dd class="col-7 text-end fw-bold text-success fs-6"><?= e(format_money($receipt['total_amount'])) ?></dd>
                    <dt class="col-5 text-muted">Đã thanh toán</dt>
                    <dd class="col-7 text-end fw-semibold"><?= e(format_money($receipt['paid_amount'])) ?></dd>
                    <dt class="col-5 text-muted">Còn nợ NCC</dt>
                    <dd class="col-7 text-end fw-bold text-danger mb-0"><?= e(format_money($receipt['debt_amount'])) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-box-seam me-2 text-primary"></i>Chi tiết hàng hóa nhập kho</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Sản phẩm</th>
                <th>Mã lô</th>
                <th>NSX / HSD</th>
                <th class="text-end">SL nhập</th>
                <th class="text-end">Quy đổi ĐVT cơ bản</th>
                <th class="text-end">Đơn giá</th>
                <th class="text-end">Thành tiền</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($receipt['details'] as $i => $d): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($d['product_name']) ?></div>
                        <small class="text-muted"><?= e($d['sku']) ?></small>
                    </td>
                    <td><code><?= e($d['batch_code']) ?></code></td>
                    <td>
                        <div>NSX: <?= e(format_date($d['manufacture_date'])) ?></div>
                        <div>HSD: <strong><?= e(format_date($d['expiry_date'])) ?></strong></div>
                    </td>
                    <td class="text-end fw-semibold"><?= e(format_qty($d['quantity'])) ?> <?= e($d['unit_name']) ?></td>
                    <td class="text-end text-muted"><?= e(format_qty($d['base_quantity'])) ?> <?= e($d['base_unit_name']) ?></td>
                    <td class="text-end"><?= e(format_money($d['unit_price'])) ?></td>
                    <td class="text-end fw-semibold"><?= e(format_money($d['line_total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($receipt['payments'])): ?>
<div class="card">
    <div class="card-header"><i class="bi bi-wallet2 me-2 text-info"></i>Lịch sử thanh toán phiếu nhập</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Ngày</th>
                <th>Quỹ tiền</th>
                <th>Hình thức</th>
                <th class="text-end">Số tiền</th>
                <th>Trạng thái</th>
                <th>Ghi chú</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($receipt['payments'] as $pay): ?>
                <tr>
                    <td><?= e(format_datetime($pay['payment_date'])) ?></td>
                    <td><?= e($pay['cash_account_name']) ?></td>
                    <td><?= $pay['payment_method'] === 'bank_transfer' ? 'Chuyển khoản' : 'Tiền mặt' ?></td>
                    <td class="text-end fw-semibold"><?= e(format_money($pay['amount'])) ?></td>
                    <td>
                        <span class="badge bg-<?= $pay['status'] === 'confirmed' ? 'success' : 'danger' ?>-subtle text-<?= $pay['status'] === 'confirmed' ? 'success' : 'danger' ?>">
                            <?= $pay['status'] === 'confirmed' ? 'Đã chi' : 'Đã hủy' ?>
                        </span>
                    </td>
                    <td><?= e($pay['note'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if ($receipt['status'] === 'draft' && can('purchases.manage')): ?>
<div class="modal fade" id="confirmPurchaseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/purchases/' . $receipt['id'] . '/confirm')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Xác nhận nhập kho</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small">Khi xác nhận, hệ thống sẽ tạo lô hàng, tăng tồn kho, ghi thẻ kho và hạch toán thanh toán/công nợ NCC.</p>
                <?php if ((float) $receipt['paid_amount'] > 0): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Quỹ tiền chi (<?= e(format_money($receipt['paid_amount'])) ?>)</label>
                        <select class="form-select" name="cash_account_id">
                            <?php foreach ($cashAccounts as $ca): ?>
                                <option value="<?= e((string) $ca['id']) ?>"><?= e($ca['name']) ?> (<?= e(format_money($ca['current_balance'])) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Hình thức</label>
                        <select class="form-select" name="payment_method">
                            <option value="cash">Tiền mặt</option>
                            <option value="bank_transfer">Chuyển khoản</option>
                        </select>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-agri">Xác nhận nhập kho</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($receipt['status'] !== 'cancelled' && can('purchases.manage')): ?>
<div class="modal fade" id="cancelPurchaseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/purchases/' . $receipt['id'] . '/cancel')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger">Hủy phiếu nhập hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Nếu phiếu đã xác nhận nhập kho, hệ thống sẽ tự động xuất trả kho, giảm công nợ NCC và hoàn quỹ tiền đã chi.</p>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Lý do hủy <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="cancel_reason" required placeholder="VD: Nhập nhầm số lượng hoặc sai lô...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-danger">Xác nhận hủy phiếu</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
