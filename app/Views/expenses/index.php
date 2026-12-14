<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Chi phí vận hành Cửa hàng</h2>
        <p class="text-muted small mb-0">Ghi nhận chi phí mặt bằng, điện nước, vận chuyển, lương và tự động trừ sổ quỹ.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#expenseCategoryModal">
            <i class="bi bi-tags me-1"></i> Thêm loại chi phí
        </button>
        <button type="button" class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#createExpenseModal">
            <i class="bi bi-plus-circle me-1"></i> Ghi nhận chi phí
        </button>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/expenses')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Loại chi phí</label>
                <select class="form-select" name="expense_category_id">
                    <option value="">Tất cả loại chi phí</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e((string) $cat['id']) ?>" <?= (string) $filters['expense_category_id'] === (string) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Từ ngày</label>
                <input type="date" class="form-control" name="from_date" value="<?= e($filters['from_date']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Đến ngày</label>
                <input type="date" class="form-control" name="to_date" value="<?= e($filters['to_date']) ?>">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-agri">Lọc</button>
                <a href="<?= e(url('/expenses')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Mã CP</th>
                <th>Ngày chi</th>
                <th>Loại chi phí</th>
                <th>Quỹ chi</th>
                <th>Người nhận / Nội dung</th>
                <th class="text-end">Số tiền</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($expenses === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Chưa có khoản chi phí nào.</td></tr>
            <?php else: ?>
                <?php foreach ($expenses as $exp): ?>
                    <tr>
                        <td><code><?= e($exp['expense_code']) ?></code></td>
                        <td><?= e(format_datetime($exp['expense_date'])) ?></td>
                        <td class="fw-semibold"><?= e($exp['category_name']) ?></td>
                        <td><?= e($exp['account_name']) ?></td>
                        <td>
                            <div><?= e($exp['recipient'] ?? '-') ?></div>
                            <small class="text-muted"><?= e($exp['description'] ?? '') ?></small>
                        </td>
                        <td class="text-end fw-bold text-danger"><?= e(format_money($exp['amount'])) ?></td>
                        <td class="text-center">
                            <span class="badge bg-<?= $exp['status'] === 'confirmed' ? 'success' : 'secondary' ?>-subtle text-<?= $exp['status'] === 'confirmed' ? 'success' : 'secondary' ?>">
                                <?= $exp['status'] === 'confirmed' ? 'Đã chi' : 'Đã hủy' ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <?php if ($exp['status'] === 'confirmed'): ?>
                                <form method="POST" action="<?= e(url('/expenses/' . $exp['id'] . '/cancel')) ?>" class="d-inline"
                                      onsubmit="return confirm('Hủy phiếu chi phí này và hoàn tiền về quỹ?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hủy phiếu chi">
                                        <i class="bi bi-x-circle"></i>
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

<!-- Create Expense Modal -->
<div class="modal fade" id="createExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/expenses')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Ghi nhận chi phí mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Loại chi phí <span class="text-danger">*</span></label>
                    <select class="form-select" name="expense_category_id" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e((string) $cat['id']) ?>"><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Quỹ tiền chi</label>
                    <select class="form-select" name="cash_account_id">
                        <?php foreach ($cashAccounts as $ca): ?>
                            <option value="<?= e((string) $ca['id']) ?>"><?= e($ca['name']) ?> (<?= e(format_money($ca['current_balance'])) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Số tiền (₫) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1" class="form-control" name="amount" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Ngày chi</label>
                        <input type="datetime-local" class="form-control" name="expense_date" value="<?= e(date('Y-m-d\TH:i')) ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Đơn vị / Người nhận</label>
                    <input type="text" class="form-control" name="recipient">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Nội dung chi</label>
                    <textarea class="form-control" name="description" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Lưu phiếu chi</button>
            </div>
        </form>
    </div>
</div>

<!-- Category Modal -->
<div class="modal fade" id="expenseCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/expenses/categories')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Thêm loại chi phí</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mã loại</label>
                    <input type="text" class="form-control" name="code" placeholder="Tự động nếu trống">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tên loại chi phí <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Mô tả</label>
                    <input type="text" class="form-control" name="description">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-agri">Lưu</button>
            </div>
        </form>
    </div>
</div>
