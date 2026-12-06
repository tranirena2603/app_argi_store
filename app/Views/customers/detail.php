<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= e($customer['name']) ?></h2>
        <small class="text-muted">Mã KH: <code><?= e($customer['code']) ?></code> · Công nợ hiện tại: <strong class="text-primary"><?= e(format_money($customer['current_debt'])) ?></strong></small>
    </div>
    <a href="<?= e(url('/customers')) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Danh sách KH
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-vcard me-2 text-success"></i>Hồ sơ Khách hàng &amp; Canh tác</div>
            <div class="card-body">
                <?php if (can('customers.manage')): ?>
                    <form method="POST" action="<?= e(url('/customers/' . $customer['id'] . '/update')) ?>">
                        <?= csrf_field() ?>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Mã KH</label>
                                <input type="text" class="form-control form-control-sm" name="code" value="<?= e($customer['code']) ?>" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Tên KH</label>
                                <input type="text" class="form-control form-control-sm" name="name" value="<?= e($customer['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nhóm KH</label>
                                <select class="form-select form-select-sm" name="customer_type">
                                    <option value="farmer" <?= $customer['customer_type'] === 'farmer' ? 'selected' : '' ?>>Nông dân</option>
                                    <option value="agent" <?= $customer['customer_type'] === 'agent' ? 'selected' : '' ?>>Đại lý</option>
                                    <option value="cooperative" <?= $customer['customer_type'] === 'cooperative' ? 'selected' : '' ?>>Hợp tác xã</option>
                                    <option value="retail" <?= $customer['customer_type'] === 'retail' ? 'selected' : '' ?>>Khách lẻ</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Điện thoại</label>
                                <input type="text" class="form-control form-control-sm" name="phone" value="<?= e((string) ($customer['phone'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Vùng trồng</label>
                                <input type="text" class="form-control form-control-sm" name="growing_area" value="<?= e((string) ($customer['growing_area'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Cây trồng</label>
                                <input type="text" class="form-control form-control-sm" name="crop_type" value="<?= e((string) ($customer['crop_type'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Hạn mức nợ (₫)</label>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="credit_limit" value="<?= e((string) (float) $customer['credit_limit']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" class="form-control form-control-sm" name="email" value="<?= e((string) ($customer['email'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Địa chỉ</label>
                                <input type="text" class="form-control form-control-sm" name="address" value="<?= e((string) ($customer['address'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Ghi chú mùa vụ</label>
                                <input type="text" class="form-control form-control-sm" name="season_note" value="<?= e((string) ($customer['season_note'] ?? '')) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-agri btn-sm mt-3">
                            <i class="bi bi-save me-1"></i> Cập nhật thông tin
                        </button>
                    </form>
                <?php else: ?>
                    <dl class="row small mb-0">
                        <dt class="col-4 text-muted">Điện thoại</dt><dd class="col-8"><?= e($customer['phone'] ?? '-') ?></dd>
                        <dt class="col-4 text-muted">Vùng trồng</dt><dd class="col-8"><?= e($customer['growing_area'] ?? '-') ?></dd>
                        <dt class="col-4 text-muted">Cây trồng</dt><dd class="col-8"><?= e($customer['crop_type'] ?? '-') ?></dd>
                        <dt class="col-4 text-muted">Mùa vụ</dt><dd class="col-8"><?= e($customer['season_note'] ?? '-') ?></dd>
                    </dl>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-receipt me-2 text-primary"></i>Lịch sử Mua hàng</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Mã HĐ</th>
                        <th>Ngày bán</th>
                        <th>Kho xuất</th>
                        <th class="text-end">Tổng tiền</th>
                        <th class="text-end">Còn nợ</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($customer['sales'] === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Chưa có hóa đơn nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($customer['sales'] as $s): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($s['invoice_code']) ?></td>
                                <td><?= e(format_datetime($s['sale_date'])) ?></td>
                                <td><?= e($s['warehouse_name']) ?></td>
                                <td class="text-end"><?= e(format_money($s['total_amount'])) ?></td>
                                <td class="text-end text-primary"><?= e(format_money($s['debt_amount'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-journal-text me-2 text-warning"></i>Sổ cái Công nợ phải thu</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Ngày</th>
                        <th>Chứng từ</th>
                        <th class="text-end">Ghi nợ</th>
                        <th class="text-end">Đã thu</th>
                        <th class="text-end">Dư nợ sau</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($customer['debts'] === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Chưa có phát sinh công nợ.</td></tr>
                    <?php else: ?>
                        <?php foreach ($customer['debts'] as $d): ?>
                            <tr>
                                <td><?= e(format_datetime($d['transaction_date'])) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($d['reference_code'] ?? '-') ?></div>
                                    <small class="text-muted"><?= e($d['note'] ?? '') ?></small>
                                </td>
                                <td class="text-end text-primary"><?= (float) $d['debit_amount'] > 0 ? e(format_money($d['debit_amount'])) : '-' ?></td>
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
