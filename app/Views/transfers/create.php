<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Tạo phiếu Chuyển kho nội bộ</h2>
        <p class="text-muted small mb-0">Chọn kho nguồn để tải danh sách lô hàng tồn, sau đó nhập số lượng cần chuyển sang kho đích.</p>
    </div>
    <a href="<?= e(url('/transfers')) ?>" class="btn btn-outline-secondary">Quay lại</a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/transfers/create')) ?>" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Kho nguồn (nơi xuất)</label>
                <select class="form-select" name="from_warehouse_id" onchange="this.form.submit()">
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= e((string) $w['id']) ?>" <?= $fromWhId === (int) $w['id'] ? 'selected' : '' ?>>
                            <?= e($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<form method="POST" action="<?= e(url('/transfers')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="from_warehouse_id" value="<?= e((string) $fromWhId) ?>">
    <input type="hidden" name="action_type" id="transferActionType" value="confirm">

    <div class="card mb-4">
        <div class="card-body row g-3">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Kho đích (nơi nhận) <span class="text-danger">*</span></label>
                <select class="form-select" name="to_warehouse_id" required>
                    <option value="">-- Chọn kho đích --</option>
                    <?php foreach ($warehouses as $w): ?>
                        <?php if ((int) $w['id'] !== $fromWhId): ?>
                            <option value="<?= e((string) $w['id']) ?>"><?= e($w['name']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7">
                <label class="form-label small fw-semibold">Ghi chú chuyển kho</label>
                <input type="text" class="form-control" name="note" placeholder="VD: Bổ sung hàng ra quầy bán lẻ...">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Danh sách lô hàng khả dụng tại kho nguồn</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                <tr>
                    <th>Sản phẩm</th>
                    <th>Mã lô / HSD</th>
                    <th class="text-end">Tồn kho nguồn</th>
                    <th style="width: 150px;" class="text-end">SL chuyển (ĐVT cơ bản)</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($batches === []): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">Kho nguồn hiện không có lô hàng nào còn tồn.</td></tr>
                <?php else: ?>
                    <?php foreach ($batches as $i => $b): ?>
                        <tr>
                            <td>
                                <input type="hidden" name="product_id[<?= $i ?>]" value="<?= e((string) $b['product_id']) ?>">
                                <input type="hidden" name="batch_id[<?= $i ?>]" value="<?= e((string) $b['batch_id']) ?>">
                                <div class="fw-semibold"><?= e($b['product_name']) ?></div>
                                <small class="text-muted"><?= e($b['sku']) ?></small>
                            </td>
                            <td>
                                <code><?= e($b['batch_code']) ?></code>
                                <small class="text-muted d-block">HSD: <?= e(format_date($b['expiry_date'])) ?></small>
                            </td>
                            <td class="text-end fw-semibold"><?= e(format_qty($b['quantity'])) ?> <?= e($b['unit_name']) ?></td>
                            <td>
                                <input type="number" step="0.0001" min="0" max="<?= e((string) (float) $b['quantity']) ?>"
                                       class="form-control form-control-sm text-end" name="quantity[<?= $i ?>]" value="0">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex gap-2 justify-content-end">
            <button type="submit" class="btn btn-outline-secondary" onclick="document.getElementById('transferActionType').value='draft';">Lưu nháp</button>
            <button type="submit" class="btn btn-agri" onclick="document.getElementById('transferActionType').value='confirm';">Lưu &amp; Xác nhận chuyển kho</button>
        </div>
    </div>
</form>
