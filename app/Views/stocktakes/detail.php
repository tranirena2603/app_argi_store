<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Phiếu kiểm kê <?= e($stocktake['stocktake_code']) ?></h2>
        <small class="text-muted">Kho: <strong><?= e($stocktake['warehouse_name']) ?></strong> · Ngày: <?= e(format_datetime($stocktake['stocktake_date'])) ?></small>
    </div>
    <div class="d-flex gap-2">
        <?php if ($stocktake['status'] === 'draft'): ?>
            <form method="POST" action="<?= e(url('/stocktakes/' . $stocktake['id'] . '/confirm')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-agri btn-sm">Duyệt &amp; Cân bằng kho</button>
            </form>
        <?php endif; ?>
        <a href="<?= e(url('/stocktakes')) ?>" class="btn btn-outline-secondary btn-sm">Danh sách</a>
    </div>
</div>

<div class="card">
    <div class="card-header">Chi tiết chênh lệch kiểm kê</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Sản phẩm</th>
                <th>Mã lô</th>
                <th class="text-end">Tồn hệ thống</th>
                <th class="text-end">Thực tế</th>
                <th class="text-end">Chênh lệch</th>
                <th class="text-end">Giá trị lệch</th>
                <th>Lý do</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($stocktake['details'] as $d): ?>
                <?php $diff = (float) $d['difference_quantity']; ?>
                <tr>
                    <td class="fw-semibold"><?= e($d['product_name']) ?> <small class="text-muted">(<?= e($d['sku']) ?>)</small></td>
                    <td><code><?= e($d['batch_code']) ?></code></td>
                    <td class="text-end"><?= e(format_qty($d['system_quantity'])) ?> <?= e($d['unit_name']) ?></td>
                    <td class="text-end fw-semibold"><?= e(format_qty($d['actual_quantity'])) ?> <?= e($d['unit_name']) ?></td>
                    <td class="text-end fw-bold <?= $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : 'text-muted') ?>">
                        <?= $diff > 0 ? '+' : '' ?><?= e(format_qty($diff)) ?>
                    </td>
                    <td class="text-end"><?= e(format_money($d['difference_value'])) ?></td>
                    <td><?= e($d['reason'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
