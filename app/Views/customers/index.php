<?php
$typeLabels = [
    'retail' => ['Khách lẻ', 'secondary'],
    'farmer' => ['Nông dân', 'success'],
    'agent' => ['Đại lý', 'primary'],
    'cooperative' => ['Hợp tác xã', 'warning'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Khách hàng</h2>
        <p class="text-muted small mb-0">Quản lý Nông dân, Đại lý, HTX theo vùng trồng, cây trồng, mùa vụ và hạn mức công nợ.</p>
    </div>
    <?php if (can('customers.manage')): ?>
        <button type="button" class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#customerCreateModal">
            <i class="bi bi-person-plus me-1"></i> Thêm khách hàng
        </button>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/customers')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($filters['q']) ?>"
                       placeholder="Tên, mã KH, SĐT, vùng trồng, cây trồng...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Nhóm khách hàng</label>
                <select class="form-select" name="customer_type">
                    <option value="">Tất cả nhóm</option>
                    <?php foreach ($typeLabels as $k => [$lbl, $c]): ?>
                        <option value="<?= e($k) ?>" <?= $filters['customer_type'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    <option value="1" <?= $filters['status'] === '1' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="0" <?= $filters['status'] === '0' ? 'selected' : '' ?>>Ngừng</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/customers')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Mã KH</th>
                <th>Khách hàng</th>
                <th>Nhóm</th>
                <th>Vùng trồng / Cây trồng</th>
                <th class="text-end">Hạn mức nợ</th>
                <th class="text-end">Công nợ hiện tại</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($customers === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Không tìm thấy khách hàng nào.</td></tr>
            <?php else: ?>
                <?php foreach ($customers as $cust): ?>
                    <?php [$tLabel, $tColor] = $typeLabels[$cust['customer_type']] ?? [$cust['customer_type'], 'secondary']; ?>
                    <tr>
                        <td><code><?= e($cust['code']) ?></code></td>
                        <td>
                            <a href="<?= e(url('/customers/' . $cust['id'])) ?>" class="fw-semibold text-decoration-none text-dark">
                                <?= e($cust['name']) ?>
                            </a>
                            <div class="small text-muted"><?= e($cust['phone'] ?? '-') ?></div>
                        </td>
                        <td><span class="badge bg-<?= e($tColor) ?>-subtle text-<?= e($tColor) ?>-emphasis"><?= e($tLabel) ?></span></td>
                        <td class="small">
                            <div><?= e($cust['growing_area'] ?? '-') ?></div>
                            <?php if (!empty($cust['crop_type'])): ?>
                                <small class="text-success"><?= e($cust['crop_type']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-end small">
                            <?= (float) $cust['credit_limit'] > 0 ? e(format_money($cust['credit_limit'])) : '<span class="text-muted">Không GH</span>' ?>
                        </td>
                        <td class="text-end fw-bold <?= (float) $cust['current_debt'] > 0 ? 'text-primary' : 'text-muted' ?>">
                            <?= e(format_money($cust['current_debt'])) ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(url('/customers/' . $cust['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="Chi tiết & Sổ nợ">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if (can('customers.manage') && (int) $cust['is_walk_in'] === 0): ?>
                                <form method="POST" action="<?= e(url('/customers/' . $cust['id'] . '/toggle')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-<?= (int) $cust['is_active'] === 1 ? 'warning' : 'success' ?>">
                                        <i class="bi bi-<?= (int) $cust['is_active'] === 1 ? 'pause-circle' : 'play-circle' ?>"></i>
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

<?php if (can('customers.manage')): ?>
<div class="modal fade" id="customerCreateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= e(url('/customers')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Thêm khách hàng mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã khách hàng</label>
                        <input type="text" class="form-control" name="code" value="<?= e($suggestedCode) ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Tên khách hàng <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Nhóm KH</label>
                        <select class="form-select" name="customer_type">
                            <option value="farmer" selected>Nông dân</option>
                            <option value="agent">Đại lý</option>
                            <option value="cooperative">Hợp tác xã</option>
                            <option value="retail">Khách lẻ</option>
                        </select>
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
                        <label class="form-label small fw-semibold">Vùng trồng / Diện tích</label>
                        <input type="text" class="form-control" name="growing_area" placeholder="VD: Châu Thành - Long An (3.5 ha)">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Cây trồng chính</label>
                        <input type="text" class="form-control" name="crop_type" placeholder="VD: Lúa OM18, Sầu riêng">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Hạn mức cho nợ (₫)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="credit_limit" value="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nợ đầu kỳ (₫)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="opening_debt" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Địa chỉ</label>
                        <input type="text" class="form-control" name="address">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Ghi chú mùa vụ</label>
                        <input type="text" class="form-control" name="season_note" placeholder="VD: Vụ Đông Xuân - hẹn thu hoạch trả nợ">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Lưu khách hàng</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
