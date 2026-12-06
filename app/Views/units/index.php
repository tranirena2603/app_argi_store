<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Đơn vị tính</h2>
        <p class="text-muted small mb-0">Quản lý các đơn vị tính chuẩn dùng cho tồn kho cơ bản và quy đổi đóng gói (Kg, Bao, Chai, Thùng...).</p>
    </div>
    <button type="button" class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#unitCreateModal">
        <i class="bi bi-plus-circle me-1"></i> Thêm đơn vị tính
    </button>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/units')) ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($keyword) ?>" placeholder="Mã hoặc tên ĐVT...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Đang sử dụng</option>
                    <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Ngừng sử dụng</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/units')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Mã ĐVT</th>
                <th>Tên đơn vị tính</th>
                <th>Mô tả</th>
                <th class="text-center">SP ĐVT cơ bản</th>
                <th class="text-center">SP sử dụng</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($units === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Không tìm thấy đơn vị tính nào.</td></tr>
            <?php else: ?>
                <?php foreach ($units as $unit): ?>
                    <tr>
                        <td><code><?= e($unit['code']) ?></code></td>
                        <td class="fw-semibold"><?= e($unit['name']) ?></td>
                        <td class="text-muted small"><?= e($unit['description'] ?? '-') ?></td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= e((string) $unit['base_product_count']) ?></span></td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= e((string) $unit['unit_usage_count']) ?></span></td>
                        <td class="text-center">
                            <?php if ((int) $unit['is_active'] === 1): ?>
                                <span class="badge bg-success-subtle text-success">Hoạt động</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary">Ngừng</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary btn-edit-unit"
                                    data-id="<?= e((string) $unit['id']) ?>"
                                    data-code="<?= e($unit['code']) ?>"
                                    data-name="<?= e($unit['name']) ?>"
                                    data-desc="<?= e((string) ($unit['description'] ?? '')) ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#unitEditModal">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" action="<?= e(url('/units/' . $unit['id'] . '/toggle')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-<?= (int) $unit['is_active'] === 1 ? 'warning' : 'success' ?>">
                                    <i class="bi bi-<?= (int) $unit['is_active'] === 1 ? 'pause-circle' : 'play-circle' ?>"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="unitCreateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/units')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Thêm đơn vị tính</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mã ĐVT <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="code" placeholder="VD: BAO, CHAI, KG" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tên đơn vị tính <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" placeholder="VD: Bao, Chai, Kg" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Mô tả</label>
                    <textarea class="form-control" name="description" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Lưu ĐVT</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="unitEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="unitEditForm" action="" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Cập nhật đơn vị tính</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mã ĐVT <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="code" id="editUnitCode" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tên đơn vị tính <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" id="editUnitName" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Mô tả</label>
                    <textarea class="form-control" name="description" id="editUnitDesc" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<?php
$baseUnitUrl = e(url('/units'));
$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-unit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.dataset.id;
            document.getElementById('unitEditForm').action = '{$baseUnitUrl}/' + id + '/update';
            document.getElementById('editUnitCode').value = btn.dataset.code || '';
            document.getElementById('editUnitName').value = btn.dataset.name || '';
            document.getElementById('editUnitDesc').value = btn.dataset.desc || '';
        });
    });
});
</script>
HTML;
?>
