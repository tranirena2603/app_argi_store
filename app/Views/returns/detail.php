<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Phiếu trả hàng <?= e($record['return_code']) ?></h2>
        <small class="text-muted">Ngày trả: <?= e(format_datetime($record['return_date'])) ?> · Nhân viên: <?= e($record['staff_name']) ?></small>
    </div>
    <a href="<?= e(url('/returns' . ($type === 'purchase' ? '?tab=purchases' : ''))) ?>" class="btn btn-outline-secondary btn-sm">Quay lại</a>
</div>

<div class="card mb-4">
    <div class="card-body row g-3 small">
        <div class="col-md-6">
            <div><strong>Chứng từ gốc:</strong> <code><?= e($type === 'sale' ? $record['invoice_code'] : $record['receipt_code']) ?></code></div>
            <div><strong><?= $type === 'sale' ? 'Khách hàng:' : 'Nhà cung cấp:' ?></strong> <?= e($type === 'sale' ? $record['customer_name'] : $record['supplier_name']) ?></div>
            <div><strong>Kho:</strong> <?= e($record['warehouse_name']) ?></div>
            <div><strong>Lý do:</strong> <?= e($record['reason'] ?? '-') ?></div>
        </div>
        <div class="col-md-6 text-md-end">
            <div>Tổng giá trị trả: <strong class="fs-5 text-success"><?= e(format_money($record['total_amount'])) ?></strong></div>
            <div><?= $type === 'sale' ? 'Tiền hoàn khách:' : 'Tiền thu hoàn:' ?> <strong><?= e(format_money($type === 'sale' ? $record['refund_amount'] : $record['refund_received_amount'])) ?></strong></div>
            <div>Giảm trừ công nợ: <strong><?= e(format_money($record['debt_reduced_amount'])) ?></strong></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Chi tiết hàng hóa trả lại</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Sản phẩm</th>
                <th>Lô</th>
                <th>ĐVT</th>
                <th class="text-end">Số lượng</th>
                <th class="text-end">Đơn giá</th>
                <th class="text-end">Thành tiền</th>
                <?php if ($type === 'sale'): ?><th>Tình trạng</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($record['details'] as $d): ?>
                <tr>
                    <td><?= e($d['product_name']) ?> <small class="text-muted">(<?= e($d['sku']) ?>)</small></td>
                    <td><code><?= e($d['batch_code']) ?></code></td>
                    <td><?= e($d['unit_name']) ?></td>
                    <td class="text-end"><?= e(format_qty($d['quantity'])) ?></td>
                    <td class="text-end"><?= e(format_money($d['unit_price'])) ?></td>
                    <td class="text-end fw-semibold"><?= e(format_money($d['line_total'])) ?></td>
                    <?php if ($type === 'sale'): ?>
                        <td>
                            <?php
                            $condMap = ['good' => ['Tốt (đã nhập kho)', 'success'], 'damaged' => ['Hư hỏng', 'warning'], 'expired' => ['Hết hạn', 'danger']];
                            [$cl, $cc] = $condMap[$d['condition_status']] ?? [$d['condition_status'], 'secondary'];
                            ?>
                            <span class="badge bg-<?= e($cc) ?>-subtle text-<?= e($cc) ?>"><?= e($cl) ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
