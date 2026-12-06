<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= e($supplier['name']) ?></h2>
        <small class="text-muted">Mã NCC: <code><?= e($supplier['code']) ?></code> · Công nợ phải trả: <strong class="text-danger"><?= e(format_money($supplier['current_debt'])) ?></strong></small>
    </div>
    <a href="<?= e(url('/suppliers')) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Danh sách NCC
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-building me-2 text-success"></i>Thông tin Nhà cung cấp</div>
            <div class="card-body">
                <?php if (can('suppliers.manage')): ?>
                    <form method="POST" action="<?= e(url('/suppliers/' . $supplier['id'] . '/update')) ?>">
                        <?= csrf_field() ?>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Mã NCC</label>
                                <input type="text" class="form-control form-control-sm" name="code" value="<?= e($supplier['code']) ?>" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Tên NCC</label>
                                <input type="text" class="form-control form-control-sm" name="name" value="<?= e($supplier['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Điện thoại</label>
                                <input type="text" class="form-control form-control-sm" name="phone" value="<?= e((string) ($supplier['phone'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" class="form-control form-control-sm" name="email" value="<?= e((string) ($supplier['email'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">MST</label>
                                <input type="text" class="form-control form-control-sm" name="tax_code" value="<?= e((string) ($supplier['tax_code'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Người liên hệ</label>
                                <input type="text" class="form-control form-control-sm" name="contact_person" value="<?= e((string) ($supplier['contact_person'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Ngân hàng</label>
                                <input type="text" class="form-control form-control-sm" name="bank_name" value="<?= e((string) ($supplier['bank_name'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Số tài khoản</label>
                                <input type="text" class="form-control form-control-sm" name="bank_account" value="<?= e((string) ($supplier['bank_account'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Địa chỉ</label>
                                <input type="text" class="form-control form-control-sm" name="address" value="<?= e((string) ($supplier['address'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Ghi chú</label>
                                <textarea class="form-control form-control-sm" name="notes" rows="2"><?= e((string) ($supplier['notes'] ?? '')) ?></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-agri btn-sm mt-3">
                            <i class="bi bi-save me-1"></i> Cập nhật thông tin
                        </button>
                    </form>
                <?php else: ?>
                    <dl class="row small mb-0">
                        <dt class="col-4 text-muted">Điện thoại</dt><dd class="col-8"><?= e($supplier['phone'] ?? '-') ?></dd>
                        <dt class="col-4 text-muted">Email</dt><dd class="col-8"><?= e($supplier['email'] ?? '-') ?></dd>
                        <dt class="col-4 text-muted">Địa chỉ</dt><dd class="col-8"><?= e($supplier['address'] ?? '-') ?></dd>
                        <dt class="col-4 text-muted">MST</dt><dd class="col-8"><?= e($supplier['tax_code'] ?? '-') ?></dd>
                    </dl>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-box-arrow-in-down me-2 text-primary"></i>Lịch sử Phiếu nhập hàng</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Ngày nhập</th>
                        <th>Kho</th>
                        <th class="text-end">Tổng tiền</th>
                        <th class="text-end">Còn nợ</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($supplier['receipts'] === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Chưa có phiếu nhập nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($supplier['receipts'] as $pr): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($pr['receipt_code']) ?></td>
                                <td><?= e(format_datetime($pr['receipt_date'])) ?></td>
                                <td><?= e($pr['warehouse_name']) ?></td>
                                <td class="text-end"><?= e(format_money($pr['total_amount'])) ?></td>
                                <td class="text-end text-danger"><?= e(format_money($pr['debt_amount'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-journal-text me-2 text-danger"></i>Sổ cái Công nợ phải trả</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Ngày</th>
                        <th>Chứng từ</th>
                        <th class="text-end">Phát sinh nợ</th>
                        <th class="text-end">Đã trả</th>
                        <th class="text-end">Dư nợ sau</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($supplier['debts'] === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Chưa có phát sinh công nợ.</td></tr>
                    <?php else: ?>
                        <?php foreach ($supplier['debts'] as $d): ?>
                            <tr>
                                <td><?= e(format_datetime($d['transaction_date'])) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($d['reference_code'] ?? '-') ?></div>
                                    <small class="text-muted"><?= e($d['note'] ?? '') ?></small>
                                </td>
                                <td class="text-end text-danger"><?= (float) $d['debit_amount'] > 0 ? e(format_money($d['debit_amount'])) : '-' ?></td>
                                <td class="text-end text-success"><?= (float) $d['credit_amount'] > 0 ? e(format_money($d['credit_amount'])) : '-' ?></td>
                                <td class="text-end fw-bold"><?= e(format_money($d['balance_after'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
