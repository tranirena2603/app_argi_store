<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Nhà cung cấp</h2>
        <p class="text-muted small mb-0">Quản lý nhà phân phối phân bón, thuốc BVTV, hạt giống và công nợ phải trả.</p>
    </div>
    <?php if (can('suppliers.manage')): ?>
        <button type="button" class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#supplierCreateModal">
            <i class="bi bi-plus-circle me-1"></i> Thêm nhà cung cấp
        </button>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/suppliers')) ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="Mã NCC, tên, SĐT, MST...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    <option value="1" <?= $filters['status'] === '1' ? 'selected' : '' ?>>Đang hợp tác</option>
                    <option value="0" <?= $filters['status'] === '0' ? 'selected' : '' ?>>Ngừng hợp tác</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/suppliers')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Mã NCC</th>
                <th>Tên nhà cung cấp</th>
                <th>Liên hệ</th>
                <th class="text-center">Phiếu nhập</th>
                <th class="text-end">Nợ phải trả</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($suppliers === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Không có nhà cung cấp nào.</td></tr>
            <?php else: ?>
                <?php foreach ($suppliers as $sup): ?>
                    <tr>
                        <td><code><?= e($sup['code']) ?></code></td>
                        <td>
                            <a href="<?= e(url('/suppliers/' . $sup['id'])) ?>" class="fw-semibold text-decoration-none text-dark">
                                <?= e($sup['name']) ?>
                            </a>
                            <?php if (!empty($sup['tax_code'])): ?>
                                <div class="small text-muted">MST: <?= e($sup['tax_code']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="small">
                            <div><?= e($sup['phone'] ?? '-') ?></div>
                            <div class="text-muted"><?= e($sup['contact_person'] ?? '') ?></div>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= e((string) $sup['receipt_count']) ?></span></td>
                        <td class="text-end fw-bold <?= (float) $sup['current_debt'] > 0 ? 'text-danger' : 'text-muted' ?>">
                            <?= e(format_money($sup['current_debt'])) ?>
                        </td>
                        <td class="text-center">
                            <?php if ((int) $sup['is_active'] === 1): ?>
                                <span class="badge bg-success-subtle text-success">Hoạt động</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary">Ngừng</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(url('/suppliers/' . $sup['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="Chi tiết & Sổ nợ">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if (can('suppliers.manage')): ?>
                                <form method="POST" action="<?= e(url('/suppliers/' . $sup['id'] . '/toggle')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-<?= (int) $sup['is_active'] === 1 ? 'warning' : 'success' ?>">
                                        <i class="bi bi-<?= (int) $sup['is_active'] === 1 ? 'pause-circle' : 'play-circle' ?>"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (can('suppliers.manage')): ?>
<div class="modal fade" id="supplierCreateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= e(url('/suppliers')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Thêm nhà cung cấp mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã NCC</label>
                        <input type="text" class="form-control" name="code" value="<?= e($suggestedCode) ?>" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tên nhà cung cấp <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Số điện thoại</label>
                        <input type="text" class="form-control" name="phone">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" name="email">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã số thuế</label>
                        <input type="text" class="form-control" name="tax_code">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Người liên hệ</label>
                        <input type="text" class="form-control" name="contact_person">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nợ đầu kỳ (₫)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="opening_debt" value="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ngân hàng</label>
                        <input type="text" class="form-control" name="bank_name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Số tài khoản</label>
                        <input type="text" class="form-control" name="bank_account">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Địa chỉ</label>
                        <input type="text" class="form-control" name="address">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Ghi chú</label>
                        <textarea class="form-control" name="notes" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Lưu nhà cung cấp</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
