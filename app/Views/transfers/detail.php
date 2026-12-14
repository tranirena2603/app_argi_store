<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Phiếu chuyển kho <?= e($transfer['transfer_code']) ?></h2>
        <small class="text-muted">
            Từ: <strong><?= e($transfer['from_warehouse_name']) ?></strong> → Đến: <strong><?= e($transfer['to_warehouse_name']) ?></strong>
        </small>
    </div>
    <div class="d-flex gap-2">
        <?php if ($transfer['status'] === 'draft'): ?>
            <form method="POST" action="<?= e(url('/transfers/' . $transfer['id'] . '/confirm')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-agri btn-sm">Xác nhận chuyển kho</button>
            </form>
        <?php endif; ?>
        <a href="<?= e(url('/transfers')) ?>" class="btn btn-outline-secondary btn-sm">Danh sách</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Chi tiết lô hàng chuyển kho</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Sản phẩm</th>
                <th>Mã lô</th>
                <th>HSD</th>
                <th class="text-end">Số lượng chuyển</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($transfer['details'] as $d): ?>
                <tr>
                    <td class="fw-semibold"><?= e($d['product_name']) ?> <small class="text-muted">(<?= e($d['sku']) ?>)</small></td>
                    <td><code><?= e($d['batch_code']) ?></code></td>
                    <td><?= e(format_date($d['expiry_date'])) ?></td>
                    <td class="text-end fw-bold"><?= e(format_qty($d['base_quantity'])) ?> <?= e($d['unit_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
