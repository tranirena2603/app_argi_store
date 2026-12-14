<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Chuyển kho nội bộ</h2>
        <p class="text-muted small mb-0">Luân chuyển đích danh sản phẩm và lô hàng giữa các kho trong cửa hàng.</p>
    </div>
    <a href="<?= e(url('/transfers/create')) ?>" class="btn btn-agri">
        <i class="bi bi-plus-circle me-1"></i> Tạo phiếu chuyển kho
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Số phiếu</th>
                <th>Ngày chuyển</th>
                <th>Kho nguồn</th>
                <th>Kho đích</th>
                <th>Người lập</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Xem</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($transfers === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có phiếu chuyển kho nào.</td></tr>
            <?php else: ?>
                <?php foreach ($transfers as $t): ?>
                    <tr>
                        <td><a href="<?= e(url('/transfers/' . $t['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($t['transfer_code']) ?></a></td>
                        <td><?= e(format_datetime($t['transfer_date'])) ?></td>
                        <td><?= e($t['from_warehouse_name']) ?></td>
                        <td><?= e($t['to_warehouse_name']) ?></td>
                        <td><?= e($t['created_by_name']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-<?= $t['status'] === 'completed' ? 'success' : 'secondary' ?>-subtle text-<?= $t['status'] === 'completed' ? 'success' : 'secondary' ?>">
                                <?= $t['status'] === 'completed' ? 'Đã hoàn tất' : 'Nháp' ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="<?= e(url('/transfers/' . $t['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
