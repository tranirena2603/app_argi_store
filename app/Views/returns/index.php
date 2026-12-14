<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Quản lý Trả hàng Khách &amp; NCC</h2>
        <p class="text-muted small mb-0">Phân loại hàng trả (Tốt nhập lại kho / Hư hỏng / Hết hạn), hoàn tiền hoặc trừ công nợ.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('/returns/sales/create')) ?>" class="btn btn-agri">
            <i class="bi bi-arrow-return-left me-1"></i> Khách trả hàng
        </a>
        <a href="<?= e(url('/returns/purchases/create')) ?>" class="btn btn-outline-warning">
            <i class="bi bi-truck me-1"></i> Trả hàng NCC
        </a>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'sales' ? 'active fw-semibold' : '' ?>" href="<?= e(url('/returns?tab=sales')) ?>">
            Khách trả hàng (<?= e((string) count($salesReturns)) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'purchases' ? 'active fw-semibold' : '' ?>" href="<?= e(url('/returns?tab=purchases')) ?>">
            Trả hàng Nhà cung cấp (<?= e((string) count($purchaseReturns)) ?>)
        </a>
    </li>
</ul>

<?php if ($tab === 'sales'): ?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Mã phiếu trả</th>
                <th>Ngày trả</th>
                <th>Hóa đơn gốc</th>
                <th>Khách hàng</th>
                <th class="text-end">Tổng giá trị</th>
                <th class="text-end">Hoàn tiền</th>
                <th class="text-end">Trừ nợ</th>
                <th class="text-end">Xem</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($salesReturns === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Chưa có phiếu khách trả hàng nào.</td></tr>
            <?php else: ?>
                <?php foreach ($salesReturns as $r): ?>
                    <tr>
                        <td><a href="<?= e(url('/returns/sales/' . $r['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($r['return_code']) ?></a></td>
                        <td><?= e(format_datetime($r['return_date'])) ?></td>
                        <td><code><?= e($r['invoice_code']) ?></code></td>
                        <td><?= e($r['customer_name']) ?></td>
                        <td class="text-end fw-semibold"><?= e(format_money($r['total_amount'])) ?></td>
                        <td class="text-end text-danger"><?= e(format_money($r['refund_amount'])) ?></td>
                        <td class="text-end text-success"><?= e(format_money($r['debt_reduced_amount'])) ?></td>
                        <td class="text-end">
                            <a href="<?= e(url('/returns/sales/' . $r['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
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
                <th>Mã phiếu trả</th>
                <th>Ngày trả</th>
                <th>Phiếu nhập gốc</th>
                <th>Nhà cung cấp</th>
                <th class="text-end">Tổng giá trị</th>
                <th class="text-end">Thu hoàn tiền</th>
                <th class="text-end">Trừ nợ NCC</th>
                <th class="text-end">Xem</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($purchaseReturns === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Chưa có phiếu trả hàng NCC nào.</td></tr>
            <?php else: ?>
                <?php foreach ($purchaseReturns as $r): ?>
                    <tr>
                        <td><a href="<?= e(url('/returns/purchases/' . $r['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($r['return_code']) ?></a></td>
                        <td><?= e(format_datetime($r['return_date'])) ?></td>
                        <td><code><?= e($r['receipt_code']) ?></code></td>
                        <td><?= e($r['supplier_name']) ?></td>
                        <td class="text-end fw-semibold"><?= e(format_money($r['total_amount'])) ?></td>
                        <td class="text-end text-success"><?= e(format_money($r['refund_received_amount'])) ?></td>
                        <td class="text-end text-primary"><?= e(format_money($r['debt_reduced_amount'])) ?></td>
                        <td class="text-end">
                            <a href="<?= e(url('/returns/purchases/' . $r['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
