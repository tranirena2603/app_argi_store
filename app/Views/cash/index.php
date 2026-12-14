<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Thu chi &amp; Sổ quỹ Tiền mặt / Ngân hàng</h2>
        <p class="text-muted small mb-0">Theo dõi số dư quỹ và toàn bộ dòng tiền thu/chi hợp nhất của cửa hàng.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#newAccountModal">
            <i class="bi bi-bank me-1"></i> Thêm quỹ / TK
        </button>
        <button type="button" class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#manualVoucherModal">
            <i class="bi bi-plus-circle me-1"></i> Lập phiếu Thu / Chi
        </button>
    </div>
</div>

<!-- Accounts -->
<div class="row g-3 mb-4">
    <?php foreach ($accounts as $acc): ?>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="badge bg-<?= $acc['account_type'] === 'cash' ? 'success' : 'primary' ?>-subtle text-<?= $acc['account_type'] === 'cash' ? 'success' : 'primary' ?>">
                            <?= $acc['account_type'] === 'cash' ? 'Tiền mặt' : 'Ngân hàng' ?>
                        </span>
                        <code><?= e($acc['code']) ?></code>
                    </div>
                    <h6 class="fw-bold mb-1"><?= e($acc['name']) ?></h6>
                    <?php if (!empty($acc['account_number'])): ?>
                        <small class="text-muted d-block mb-1"><?= e($acc['bank_name'] ?? '') ?> · <?= e($acc['account_number']) ?></small>
                    <?php endif; ?>
                    <div class="h4 fw-bold text-success mb-0"><?= e(format_money($acc['current_balance'])) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/cash')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Quỹ tiền</label>
                <select class="form-select" name="cash_account_id">
                    <option value="">Tất cả tài khoản</option>
                    <?php foreach ($accounts as $acc): ?>
                        <option value="<?= e((string) $acc['id']) ?>" <?= (string) $filters['cash_account_id'] === (string) $acc['id'] ? 'selected' : '' ?>>
                            <?= e($acc['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Loại</label>
                <select class="form-select" name="transaction_type">
                    <option value="">Tất cả</option>
                    <option value="in" <?= $filters['transaction_type'] === 'in' ? 'selected' : '' ?>>Phiếu thu (+)</option>
                    <option value="out" <?= $filters['transaction_type'] === 'out' ? 'selected' : '' ?>>Phiếu chi (-)</option>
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
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri">Lọc sổ quỹ</button>
                <a href="<?= e(url('/cash')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<!-- Ledger -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Mã GD / Ngày</th>
                <th>Tài khoản quỹ</th>
                <th>Đối tượng / Diễn giải</th>
                <th>Chứng từ</th>
                <th class="text-end">Thu / Chi</th>
                <th class="text-end">Số dư sau</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($transactions === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Chưa có giao dịch sổ quỹ nào.</td></tr>
            <?php else: ?>
                <?php foreach ($transactions as $tx): ?>
                    <?php $isIn = $tx['transaction_type'] === 'in'; ?>
                    <tr>
                        <td>
                            <code><?= e($tx['transaction_code']) ?></code>
                            <div class="text-muted"><?= e(format_datetime($tx['transaction_date'])) ?></div>
                        </td>
                        <td><?= e($tx['account_name']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($tx['payer_receiver'] ?? '-') ?></div>
                            <small class="text-muted"><?= e($tx['description'] ?? '') ?></small>
                        </td>
                        <td><code><?= e($tx['reference_code'] ?? '-') ?></code></td>
                        <td class="text-end fw-bold <?= $isIn ? 'text-success' : 'text-danger' ?>">
                            <?= $isIn ? '+' : '-' ?><?= e(format_money($tx['amount'])) ?>
                        </td>
                        <td class="text-end fw-semibold"><?= e(format_money($tx['balance_after'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Manual Voucher Modal -->
<div class="modal fade" id="manualVoucherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/cash/vouchers')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Lập phiếu Thu / Chi khác</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Loại phiếu</label>
                    <select class="form-select" name="transaction_type">
                        <option value="in">Phiếu thu (+)</option>
                        <option value="out">Phiếu chi (-)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tài khoản quỹ</label>
                    <select class="form-select" name="cash_account_id">
                        <?php foreach ($accounts as $acc): ?>
                            <?php if ((int) $acc['is_active'] === 1): ?>
                                <option value="<?= e((string) $acc['id']) ?>"><?= e($acc['name']) ?> (<?= e(format_money($acc['current_balance'])) ?>)</option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Số tiền (₫) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="1" class="form-control" name="amount" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Người nộp / Người nhận</label>
                    <input type="text" class="form-control" name="payer_receiver">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Diễn giải</label>
                    <textarea class="form-control" name="description" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Lưu chứng từ</button>
            </div>
        </form>
    </div>
</div>

<!-- New Account Modal -->
<div class="modal fade" id="newAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/cash/accounts')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Thêm tài khoản quỹ / ngân hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Loại quỹ</label>
                        <select class="form-select" name="account_type">
                            <option value="cash">Tiền mặt</option>
                            <option value="bank">Ngân hàng</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tên quỹ / Tài khoản <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tên ngân hàng</label>
                        <input type="text" class="form-control" name="bank_name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Số tài khoản</label>
                        <input type="text" class="form-control" name="account_number">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Số dư ban đầu (₫)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="opening_balance" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Tạo tài khoản</button>
            </div>
        </form>
    </div>
</div>
