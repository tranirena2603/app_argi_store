<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">
            <?= $partnerType === 'customer' ? 'Thu nợ Khách hàng: ' : 'Trả nợ Nhà cung cấp: ' ?><?= e($partner['name']) ?>
        </h2>
        <small class="text-muted">
            Tổng công nợ hiện tại: <strong class="text-danger fs-6"><?= e(format_money($partner['current_debt'])) ?></strong>
        </small>
    </div>
    <a href="<?= e(url('/debts?tab=' . ($partnerType === 'customer' ? 'customers' : 'suppliers'))) ?>" class="btn btn-outline-secondary">Quay lại</a>
</div>

<form method="POST" action="<?= e(url('/debts/payments')) ?>" id="debtAllocForm">
    <?= csrf_field() ?>
    <input type="hidden" name="partner_type" value="<?= e($partnerType) ?>">
    <input type="hidden" name="partner_id" value="<?= e((string) $partner['id']) ?>">

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header fw-bold">Thông tin thanh toán</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Số tiền thanh toán (₫) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1" max="<?= e((string) (float) $partner['current_debt']) ?>"
                               class="form-control fw-bold text-end" name="total_amount" id="totalPayAmount"
                               value="<?= e((string) (float) $partner['current_debt']) ?>" required>
                        <button type="button" class="btn btn-link btn-sm p-0 mt-1" id="autoAllocateBtn">
                            <i class="bi bi-magic me-1"></i> Tự động phân bổ vào chứng từ cũ nhất
                        </button>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tài khoản quỹ</label>
                        <select class="form-select" name="cash_account_id">
                            <?php foreach ($cashAccounts as $ca): ?>
                                <option value="<?= e((string) $ca['id']) ?>"><?= e($ca['name']) ?> (<?= e(format_money($ca['current_balance'])) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phương thức</label>
                        <select class="form-select" name="payment_method">
                            <option value="cash">Tiền mặt</option>
                            <option value="bank_transfer">Chuyển khoản</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ghi chú</label>
                        <input type="text" class="form-control" name="note" placeholder="VD: Thu tiền bán lúa Đông Xuân...">
                    </div>
                    <button type="submit" class="btn btn-agri w-100 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Xác nhận thanh toán
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Phân bổ vào các chứng từ còn nợ (tùy chọn)</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead class="table-light">
                        <tr>
                            <th>Mã chứng từ</th>
                            <th>Ngày</th>
                            <th class="text-end">Tổng tiền</th>
                            <th class="text-end">Còn nợ</th>
                            <th style="width: 170px;" class="text-end">Phân bổ đợt này (₫)</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($documents === []): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Không có chứng từ chi tiết mở (công nợ hiện tại có thể là nợ đầu kỳ). Số tiền sẽ tự động trừ vào tổng công nợ đối tác.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td><code><?= e($doc['doc_code']) ?></code></td>
                                    <td><?= e(format_datetime($doc['doc_date'])) ?></td>
                                    <td class="text-end"><?= e(format_money($doc['total_amount'])) ?></td>
                                    <td class="text-end fw-bold text-danger"><?= e(format_money($doc['debt_amount'])) ?></td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="<?= e((string) (float) $doc['debt_amount']) ?>"
                                               class="form-control form-control-sm text-end alloc-input"
                                               data-debt="<?= e((string) (float) $doc['debt_amount']) ?>"
                                               name="allocations[<?= e((string) $doc['id']) ?>]" value="0">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    function autoAllocate() {
        let remaining = Math.max(0, parseFloat(document.getElementById('totalPayAmount').value || '0'));
        document.querySelectorAll('.alloc-input').forEach(function (inp) {
            const maxDebt = parseFloat(inp.dataset.debt || '0');
            const take = Math.min(remaining, maxDebt);
            inp.value = take > 0 ? take.toFixed(2).replace(/\.00$/, '') : '0';
            remaining = Math.max(0, remaining - take);
        });
    }
    document.getElementById('autoAllocateBtn').addEventListener('click', autoAllocate);
    autoAllocate();
});
</script>
HTML;
?>
