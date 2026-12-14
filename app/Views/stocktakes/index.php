<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Kiểm kê kho</h2>
        <p class="text-muted small mb-0">Đối chiếu tồn kho hệ thống vs thực tế theo từng lô và tự động sinh bút toán cân bằng.</p>
    </div>
    <a href="<?= e(url('/stocktakes/create')) ?>" class="btn btn-agri">
        <i class="bi bi-clipboard-plus me-1"></i> Tạo phiếu kiểm kê
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Số phiếu</th>
                <th>Ngày kiểm kê</th>
                <th>Kho kiểm kê</th>
                <th>Người lập</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Xem</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($stocktakes === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Chưa có phiếu kiểm kê kho nào.</td></tr>
            <?php else: ?>
                <?php foreach ($stocktakes as $st): ?>
                    <tr>
                        <td><a href="<?= e(url('/stocktakes/' . $st['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($st['stocktake_code']) ?></a></td>
                        <td><?= e(format_datetime($st['stocktake_date'])) ?></td>
                        <td><?= e($st['warehouse_name']) ?></td>
                        <td><?= e($st['created_by_name']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-<?= $st['status'] === 'completed' ? 'success' : 'secondary' ?>-subtle text-<?= $st['status'] === 'completed' ? 'success' : 'secondary' ?>">
                                <?= $st['status'] === 'completed' ? 'Đã cân bằng kho' : 'Nháp' ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="<?= e(url('/stocktakes/' . $st['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
