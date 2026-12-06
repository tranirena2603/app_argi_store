<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Danh mục sản phẩm</h2>
        <p class="text-muted small mb-0">Phân loại Phân bón, Thuốc BVTV, Hạt giống, Dụng cụ &amp; Vật tư khác theo cấu trúc cây.</p>
    </div>
    <button type="button" class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#categoryCreateModal">
        <i class="bi bi-plus-circle me-1"></i> Thêm danh mục
    </button>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/categories')) ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($keyword) ?>" placeholder="Mã hoặc tên danh mục...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Ngừng hoạt động</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/categories')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Mã</th>
                <th>Tên danh mục</th>
                <th>Danh mục cha</th>
                <th class="text-center">Thứ tự</th>
                <th class="text-center">Số SP</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($categories === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Không tìm thấy danh mục nào.</td></tr>
            <?php else: ?>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><code><?= e($cat['code']) ?></code></td>
                        <td>
                            <div class="fw-semibold">
                                <?php if (!empty($cat['parent_id'])): ?>
                                    <span class="text-muted me-1">↳</span>
                                <?php endif; ?>
                                <?= e($cat['name']) ?>
                            </div>
                            <?php if (!empty($cat['description'])): ?>
                                <small class="text-muted"><?= e($cat['description']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= !empty($cat['parent_name']) ? e($cat['parent_name']) : '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><?= e((string) $cat['sort_order']) ?></td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= e((string) $cat['product_count']) ?></span></td>
                        <td class="text-center">
                            <?php if ((int) $cat['is_active'] === 1): ?>
                                <span class="badge bg-success-subtle text-success">Hoạt động</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary">Ngừng</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary btn-edit-cat"
                                    data-id="<?= e((string) $cat['id']) ?>"
                                    data-code="<?= e($cat['code']) ?>"
                                    data-name="<?= e($cat['name']) ?>"
                                    data-parent="<?= e((string) ($cat['parent_id'] ?? '')) ?>"
                                    data-sort="<?= e((string) $cat['sort_order']) ?>"
                                    data-desc="<?= e((string) ($cat['description'] ?? '')) ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#categoryEditModal">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" action="<?= e(url('/categories/' . $cat['id'] . '/toggle')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-<?= (int) $cat['is_active'] === 1 ? 'warning' : 'success' ?>"
                                        title="<?= (int) $cat['is_active'] === 1 ? 'Ngừng hoạt động' : 'Kích hoạt lại' ?>">
                                    <i class="bi bi-<?= (int) $cat['is_active'] === 1 ? 'pause-circle' : 'play-circle' ?>"></i>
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
<div class="modal fade" id="categoryCreateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/categories')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Thêm danh mục sản phẩm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã danh mục</label>
                        <input type="text" class="form-control" name="code" placeholder="Tự động nếu trống">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tên danh mục <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Danh mục cha</label>
                        <select class="form-select" name="parent_id">
                            <option value="">-- Là danh mục gốc --</option>
                            <?php foreach ($parents as $p): ?>
                                <option value="<?= e((string) $p['id']) ?>"><?= e($p['name']) ?> (<?= e($p['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Thứ tự</label>
                        <input type="number" class="form-control" name="sort_order" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Mô tả</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Lưu danh mục</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="categoryEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="categoryEditForm" action="" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Cập nhật danh mục</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã danh mục <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="code" id="editCatCode" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tên danh mục <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="editCatName" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Danh mục cha</label>
                        <select class="form-select" name="parent_id" id="editCatParent">
                            <option value="">-- Là danh mục gốc --</option>
                            <?php foreach ($parents as $p): ?>
                                <option value="<?= e((string) $p['id']) ?>"><?= e($p['name']) ?> (<?= e($p['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Thứ tự</label>
                        <input type="number" class="form-control" name="sort_order" id="editCatSort" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Mô tả</label>
                        <textarea class="form-control" name="description" id="editCatDesc" rows="2"></textarea>
                    </div>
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
$baseUpdateUrl = e(url('/categories'));
$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-cat').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.dataset.id;
            document.getElementById('categoryEditForm').action = '{$baseUpdateUrl}/' + id + '/update';
            document.getElementById('editCatCode').value = btn.dataset.code || '';
            document.getElementById('editCatName').value = btn.dataset.name || '';
            document.getElementById('editCatParent').value = btn.dataset.parent || '';
            document.getElementById('editCatSort').value = btn.dataset.sort || '0';
            document.getElementById('editCatDesc').value = btn.dataset.desc || '';
        });
    });
});
</script>
HTML;
?>
