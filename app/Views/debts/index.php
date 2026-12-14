<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Quản lý Công nợ Khách hàng &amp; Nhà cung cấp</h2>
        <p class="text-muted small mb-0">Theo dõi công nợ mùa vụ, thu nợ/trả nợ một phần và phân bổ nhiều hóa đơn/phiếu nhập.</p>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'customers' ? 'active fw-semibold' : '' ?>" href="<?= e(url('/debts?tab=customers')) ?>">
            Khách hàng còn nợ (<?= e((string) count($customers)) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'suppliers' ? 'active fw-semibold' : '' ?>" href="<?= e(url('/debts?tab=suppliers')) ?>">
            Nợ phải trả NCC (<?= e((string) count($suppliers)) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'payments' ? 'active fw-semibold' : '' ?>" href="<?= e(url('/debts?tab=payments')) ?>">
            Lịch sử Thu / Chi công nợ
        </a>
    </li>
</ul>

<?php if ($tab !== 'payments'): ?>
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" action="<?= e(url('/debts')) ?>" class="row g-2 align-items-center">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <div class="col-md-5">
                <input type="text" class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên, mã hoặc SĐT...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri btn-sm">Tìm kiếm</button>
                <a href="<?= e(url('/debts?tab=' . $tab)) ?>" class="btn btn-outline-secondary btn-sm">Đặt lại</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($tab === 'customers'): ?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Mã KH</th>
                <th>Khách hàng</th>
                <th>Vùng / Mùa vụ</th>
                <th class="text-center">HĐ còn nợ</th>
                <th class="text-end">Hạn mức nợ</th>
                <th class="text-end">Dư nợ hiện tại</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($customers === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Không có khách hàng nào đang có công nợ.</td></tr>
            <?php else: ?>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><code><?= e($c['code']) ?></code></td>
                        <td>
                            <a href="<?= e(url('/customers/' . $c['id'])) ?>" class="fw-semibold text-decoration-none text-dark"><?= e($c['name']) ?></a>
                            <div class="text-muted"><?= e($c['phone'] ?? '-') ?></div>
                        </td>
                        <td>
                            <div><?= e($c['growing_area'] ?? '-') ?></div>
                            <small class="text-muted"><?= e($c['season_note'] ?? '') ?></small>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= e((string) $c['open_invoices']) ?></span></td>
                        <td class="text-end"><?= (float) $c['credit_limit'] > 0 ? e(format_money($c['credit_limit'])) : '-' ?></td>
                        <td class="text-end fw-bold text-primary"><?= e(format_money($c['current_debt'])) ?></td>
                        <td class="text-end">
                            <a href="<?= e(url('/debts/allocate/customer/' . $c['id'])) ?>" class="btn btn-sm btn-agri">
                                <i class="bi bi-cash me-1"></i> Thu nợ
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif ($tab === 'suppliers'): ?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Mã NCC</th>
                <th>Nhà cung cấp</th>
                <th>Điện thoại</th>
                <th class="text-center">Phiếu nhập nợ</th>
                <th class="text-end">Nợ phải trả</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($suppliers === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Không có công nợ phải trả nhà cung cấp.</td></tr>
            <?php else: ?>
                <?php foreach ($suppliers as $s): ?>
                    <tr>
                        <td><code><?= e($s['code']) ?></code></td>
                        <td><a href="<?= e(url('/suppliers/' . $s['id'])) ?>" class="fw-semibold text-decoration-none text-dark"><?= e($s['name']) ?></a></td>
                        <td><?= e($s['phone'] ?? '-') ?></td>
                        <td class="text-center"><span class="badge bg-light text-dark border"><?= e((string) $s['open_receipts']) ?></span></td>
                        <td class="text-end fw-bold text-danger"><?= e(format_money($s['current_debt'])) ?></td>
                        <td class="text-end">
                            <a href="<?= e(url('/debts/allocate/supplier/' . $s['id'])) ?>" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-cash me-1"></i> Trả nợ NCC
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Mã chứng từ</th>
                <th>Ngày</th>
                <th>Loại</th>
                <th>Đối tác</th>
                <th>Quỹ tiền</th>
                <th class="text-end">Tổng thanh toán</th>
                <th class="text-end">Đã phân bổ</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($payments === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có chứng từ thu/chi công nợ nào.</td></tr>
            <?php else: ?>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><code><?= e($p['payment_code']) ?></code></td>
                        <td><?= e(format_datetime($p['payment_date'])) ?></td>
                        <td>
                            <span class="badge bg-<?= $p['payment_type'] === 'customer_receipt' ? 'success' : 'warning' ?>-subtle text-<?= $p['payment_type'] === 'customer_receipt' ? 'success' : 'warning' ?>">
                                <?= $p['payment_type'] === 'customer_receipt' ? 'Thu nợ KH' : 'Trả nợ NCC' ?>
                            </span>
                        </td>
                        <td class="fw-semibold"><?= e($p['partner_name'] ?? '-') ?></td>
                        <td><?= e($p['cash_account_name']) ?></td>
                        <td class="text-end fw-bold"><?= e(format_money($p['total_amount'])) ?></td>
                        <td class="text-end text-muted"><?= e(format_money($p['allocated_amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
