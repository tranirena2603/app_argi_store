<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Lập phiếu Khách trả hàng</h2>
        <p class="text-muted small mb-0">Chọn hóa đơn bán gốc, số lượng trả và phân loại tình trạng hàng (Tốt / Hỏng / Hết hạn).</p>
    </div>
    <a href="<?= e(url('/returns')) ?>" class="btn btn-outline-secondary">Quay lại</a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/returns/sales/create')) ?>" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Chọn hóa đơn gốc</label>
                <select class="form-select" name="sale_id" onchange="this.form.submit()">
                    <option value="">-- Chọn hóa đơn bán hàng đã hoàn tất --</option>
                    <?php foreach ($sales as $s): ?>
                        <option value="<?= e((string) $s['id']) ?>" <?= ($selectedSale && (int) $selectedSale['id'] === (int) $s['id']) ? 'selected' : '' ?>>
                            <?= e($s['invoice_code']) ?> · <?= e($s['customer_name']) ?> · <?= e(format_money($s['total_amount'])) ?> (<?= e(format_datetime($s['sale_date'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-success">Tải chi tiết hóa đơn</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedSale !== null): ?>
<form method="POST" action="<?= e(url('/returns/sales')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="sale_id" value="<?= e((string) $selectedSale['id']) ?>">

    <div class="card mb-4">
        <div class="card-header">Chi tiết sản phẩm trên hóa đơn <strong><?= e($selectedSale['invoice_code']) ?></strong></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead class="table-light">
                <tr>
                    <th>Sản phẩm / Lô</th>
                    <th>ĐVT</th>
                    <th class="text-end">SL đã mua</th>
                    <th class="text-end">Đơn giá</th>
                    <th style="width: 130px;">SL trả</th>
                    <th style="width: 180px;">Tình trạng hàng trả</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($selectedSale['details'] as $i => $d): ?>
                    <tr>
                        <td>
                            <input type="hidden" name="sale_detail_id[<?= $i ?>]" value="<?= e((string) $d['id']) ?>">
                            <div class="fw-semibold"><?= e($d['product_name']) ?></div>
                            <small class="text-muted">Lô: <code><?= e($d['batch_code']) ?></code></small>
                        </td>
                        <td><?= e($d['unit_name']) ?></td>
                        <td class="text-end"><?= e(format_qty($d['quantity'])) ?></td>
                        <td class="text-end"><?= e(format_money($d['unit_price'])) ?></td>
                        <td>
                            <input type="number" step="0.0001" min="0" max="<?= e((string) (float) $d['quantity']) ?>"
                                   class="form-control form-control-sm text-end" name="return_quantity[<?= $i ?>]" value="0">
                        </td>
                        <td>
                            <select class="form-select form-select-sm" name="condition_status[<?= $i ?>]">
                                <option value="good">Tốt (nhập lại kho)</option>
                                <option value="damaged">Hư hỏng (không nhập kho bán)</option>
                                <option value="expired">Hết hạn (không nhập kho bán)</option>
                            </select>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Hình thức hoàn trả</label>
                <select class="form-select" name="refund_method">
                    <option value="cash">Hoàn tiền mặt</option>
                    <option value="bank_transfer">Chuyển khoản</option>
                    <option value="reduce_debt">Trừ vào công nợ khách</option>
                    <option value="mixed">Trừ nợ trước, còn lại hoàn tiền</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Quỹ tiền hoàn trả</label>
                <select class="form-select" name="cash_account_id">
                    <?php foreach ($cashAccounts as $ca): ?>
                        <option value="<?= e((string) $ca['id']) ?>"><?= e($ca['name']) ?> (<?= e(format_money($ca['current_balance'])) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Lý do trả hàng</label>
                <input type="text" class="form-control" name="reason" placeholder="VD: Mua dư vụ mùa, bao bì rách...">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-agri">
                    <i class="bi bi-check2-circle me-1"></i> Xác nhận Khách trả hàng
                </button>
            </div>
        </div>
    </div>
</form>
<?php endif; ?>
