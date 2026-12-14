<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Tạo phiếu Kiểm kê kho</h2>
        <p class="text-muted small mb-0">Chọn kho cần kiểm kê và nhập số lượng đếm thực tế theo từng lô.</p>
    </div>
    <a href="<?= e(url('/stocktakes')) ?>" class="btn btn-outline-secondary">Quay lại</a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/stocktakes/create')) ?>" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Kho kiểm kê</label>
                <select class="form-select" name="warehouse_id" onchange="this.form.submit()">
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= e((string) $w['id']) ?>" <?= $warehouseId === (int) $w['id'] ? 'selected' : '' ?>>
                            <?= e($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<form method="POST" action="<?= e(url('/stocktakes')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="warehouse_id" value="<?= e((string) $warehouseId) ?>">
    <input type="hidden" name="action_type" id="stActionType" value="confirm">

    <div class="card mb-4">
        <div class="card-body">
            <label class="form-label small fw-semibold">Ghi chú đợt kiểm kê</label>
            <input type="text" class="form-control" name="note" placeholder="VD: Kiểm kê định kỳ cuối tháng...">
        </div>
    </div>

    <div class="card">
        <div class="card-header">Bảng đối chiếu tồn hệ thống &amp; thực tế</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                <tr>
                    <th>Sản phẩm</th>
                    <th>Mã lô / HSD</th>
                    <th class="text-end">Tồn hệ thống</th>
                    <th style="width: 140px;" class="text-end">Tồn thực tế</th>
                    <th>Lý do chênh lệch</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($batches === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Kho này hiện chưa có lô tồn kho.</td></tr>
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
                                <input type="number" step="0.0001" min="0" class="form-control form-control-sm text-end"
                                       name="actual_quantity[<?= $i ?>]" value="<?= e((string) (float) $b['quantity']) ?>">
                            </td>
                            <td><input type="text" class="form-control form-control-sm" name="reason[<?= $i ?>]" placeholder="Nếu lệch"></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex gap-2 justify-content-end">
            <button type="submit" class="btn btn-outline-secondary" onclick="document.getElementById('stActionType').value='draft';">Lưu nháp</button>
            <button type="submit" class="btn btn-agri" onclick="document.getElementById('stActionType').value='confirm';">Lưu &amp; Cân bằng kho</button>
        </div>
    </div>
</form>
