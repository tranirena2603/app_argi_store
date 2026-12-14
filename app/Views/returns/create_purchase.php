<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Lập phiếu Trả hàng Nhà cung cấp</h2>
        <p class="text-muted small mb-0">Chọn phiếu nhập gốc, xuất trả lô hàng tương ứng và giảm trừ nợ NCC hoặc thu hồi tiền.</p>
    </div>
    <a href="<?= e(url('/returns?tab=purchases')) ?>" class="btn btn-outline-secondary">Quay lại</a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/returns/purchases/create')) ?>" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Chọn phiếu nhập gốc</label>
                <select class="form-select" name="purchase_receipt_id" onchange="this.form.submit()">
                    <option value="">-- Chọn phiếu nhập hàng đã xác nhận --</option>
                    <?php foreach ($purchases as $p): ?>
                        <option value="<?= e((string) $p['id']) ?>" <?= ($selectedReceipt && (int) $selectedReceipt['id'] === (int) $p['id']) ? 'selected' : '' ?>>
                            <?= e($p['receipt_code']) ?> · <?= e($p['supplier_name']) ?> · <?= e(format_money($p['total_amount'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-success">Tải chi tiết phiếu nhập</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedReceipt !== null): ?>
<form method="POST" action="<?= e(url('/returns/purchases')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="purchase_receipt_id" value="<?= e((string) $selectedReceipt['id']) ?>">

    <div class="card mb-4">
        <div class="card-header">Chi tiết phiếu nhập <strong><?= e($selectedReceipt['receipt_code']) ?></strong></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead class="table-light">
                <tr>
                    <th>Sản phẩm / Lô</th>
                    <th>ĐVT</th>
                    <th class="text-end">SL đã nhập</th>
                    <th class="text-end">Đơn giá</th>
                    <th style="width: 140px;">SL trả NCC</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($selectedReceipt['details'] as $i => $d): ?>
                    <tr>
                        <td>
                            <input type="hidden" name="purchase_detail_id[<?= $i ?>]" value="<?= e((string) $d['id']) ?>">
                            <div class="fw-semibold"><?= e($d['product_name']) ?></div>
                            <small class="text-muted">Lô: <code><?= e($d['batch_code']) ?></code></small>
                        </td>
                        <td><?= e($d['unit_name']) ?></td>
                        <td class="text-end"><?= e(format_qty($d['quantity'])) ?></td>
                        <td class="text-end"><?= e(format_money($d['unit_price'])) ?></td>
                        <td>
                            <input type="number" step="0.0001" min="0" max="<?= e((string) (float) $d['quantity']) ?>"
                                   class="form-control form-control-sm text-end" name="return_quantity[<?= $i ?>]" value="0">
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Hình thức xử lý</label>
                <select class="form-select" name="settlement_method">
                    <option value="reduce_debt">Giảm trừ công nợ NCC</option>
                    <option value="mixed">Trừ nợ NCC trước, còn lại thu tiền</option>
                    <option value="cash">Thu tiền mặt hoàn lại</option>
                    <option value="bank_transfer">NCC chuyển khoản hoàn lại</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Quỹ nhận tiền hoàn (nếu có)</label>
                <select class="form-select" name="cash_account_id">
                    <?php foreach ($cashAccounts as $ca): ?>
                        <option value="<?= e((string) $ca['id']) ?>"><?= e($ca['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Lý do trả hàng NCC</label>
                <input type="text" class="form-control" name="reason" placeholder="VD: Hàng lỗi, cận date, giao nhầm...">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-warning fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> Xác nhận Trả hàng NCC
                </button>
            </div>
        </div>
    </div>
</form>
<?php endif; ?>
