<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Tạo phiếu nhập hàng</h2>
        <p class="text-muted small mb-0">Chọn sản phẩm, ĐVT nhập (tự động quy đổi về ĐVT cơ bản), mã lô và hạn sử dụng.</p>
    </div>
    <a href="<?= e(url('/purchases')) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Quay lại
    </a>
</div>

<form method="POST" action="<?= e(url('/purchases')) ?>" id="purchaseForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action_type" id="actionTypeInput" value="confirm">

    <div class="row g-4">
        <div class="col-lg-9">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-file-earmark-text me-2 text-success"></i>Thông tin chung phiếu nhập</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Nhà cung cấp <span class="text-danger">*</span></label>
                            <select class="form-select" name="supplier_id" required>
                                <option value="">-- Chọn nhà cung cấp --</option>
                                <?php foreach ($suppliers as $sup): ?>
                                    <option value="<?= e((string) $sup['id']) ?>"><?= e($sup['name']) ?> (<?= e($sup['code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Kho nhập hàng <span class="text-danger">*</span></label>
                            <select class="form-select" name="warehouse_id" required>
                                <?php foreach ($warehouses as $wh): ?>
                                    <option value="<?= e((string) $wh['id']) ?>" <?= (int) $wh['is_default'] === 1 ? 'selected' : '' ?>>
                                        <?= e($wh['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Ngày nhập</label>
                            <input type="datetime-local" class="form-control" name="receipt_date" value="<?= e(date('Y-m-d\TH:i')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Ghi chú</label>
                            <input type="text" class="form-control" name="note" placeholder="Số hóa đơn NCC, thông tin xe giao hàng...">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-list-check me-2 text-primary"></i>Chi tiết hàng hóa &amp; Lô / HSD</span>
                    <button type="button" class="btn btn-sm btn-outline-success" id="addPurchaseLineBtn">
                        <i class="bi bi-plus-lg me-1"></i> Thêm dòng hàng
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0" id="purchaseLinesTable">
                        <thead class="table-light small">
                        <tr>
                            <th style="min-width: 210px;">Sản phẩm</th>
                            <th style="width: 120px;">ĐVT nhập</th>
                            <th style="width: 95px;">Số lượng</th>
                            <th style="width: 120px;">Đơn giá (₫)</th>
                            <th style="width: 75px;">CK %</th>
                            <th style="width: 75px;">Thuế %</th>
                            <th style="width: 130px;">Mã lô</th>
                            <th style="width: 130px;">NSX / HSD</th>
                            <th class="text-end" style="width: 120px;">Thành tiền</th>
                            <th style="width: 40px;"></th>
                        </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card sticky-top" style="top: 76px;">
                <div class="card-header"><i class="bi bi-calculator me-2 text-warning"></i>Tổng hợp &amp; Thanh toán</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Tổng tiền hàng:</span>
                        <strong id="summarySubtotal">0 ₫</strong>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Tổng tiền thuế:</span>
                        <strong id="summaryTax">0 ₫</strong>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-muted mb-1">Chiết khấu chung phiếu (₫)</label>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end"
                               name="discount_amount" id="headerDiscountInput" value="0">
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold">Tổng phải trả:</span>
                        <span class="h5 fw-bold text-success mb-0" id="summaryTotal">0 ₫</span>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Thanh toán ngay cho NCC (₫)</label>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end"
                               name="paid_amount" id="paidAmountInput" value="0">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Quỹ tiền chi</label>
                        <select class="form-select form-select-sm" name="cash_account_id">
                            <?php foreach ($cashAccounts as $ca): ?>
                                <option value="<?= e((string) $ca['id']) ?>" <?= (int) $ca['is_default'] === 1 ? 'selected' : '' ?>>
                                    <?= e($ca['name']) ?> (<?= e(format_money($ca['current_balance'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Hình thức</label>
                        <select class="form-select form-select-sm" name="payment_method">
                            <option value="cash">Tiền mặt</option>
                            <option value="bank_transfer">Chuyển khoản</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-between small mb-3 p-2 rounded bg-light">
                        <span class="text-muted">Còn nợ NCC:</span>
                        <strong class="text-danger" id="summaryDebt">0 ₫</strong>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-agri fw-semibold" onclick="document.getElementById('actionTypeInput').value='confirm';">
                            <i class="bi bi-check2-circle me-1"></i> Lưu &amp; Xác nhận nhập kho
                        </button>
                        <button type="submit" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('actionTypeInput').value='draft';">
                            <i class="bi bi-file-earmark me-1"></i> Lưu nháp (chưa nhập kho)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$productsJson = json_encode($products, JSON_UNESCAPED_UNICODE);
$todayCode = date('ymd');
$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    const products = {$productsJson};
    const productsMap = {};
    products.forEach(p => { productsMap[String(p.id)] = p; });

    const tbody = document.querySelector('#purchaseLinesTable tbody');
    let lineIndex = 0;

    function buildProductOptions() {
        let html = '<option value="">-- Chọn SP --</option>';
        products.forEach(p => {
            html += `<option value="\${p.id}">\${p.sku} - \${p.name}</option>`;
        });
        return html;
    }

    function recalcAll() {
        let subtotal = 0;
        let totalTax = 0;

        tbody.querySelectorAll('tr').forEach(tr => {
            const qty = parseFloat(tr.querySelector('.line-qty').value || '0');
            const price = parseFloat(tr.querySelector('.line-price').value || '0');
            const discPct = parseFloat(tr.querySelector('.line-disc').value || '0');
            const taxPct = parseFloat(tr.querySelector('.line-tax').value || '0');
            const unitSel = tr.querySelector('.line-unit');
            const rate = parseFloat(unitSel.selectedOptions[0]?.dataset.rate || '1');

            const gross = qty * price;
            const discAmt = gross * (discPct / 100);
            const afterDisc = Math.max(0, gross - discAmt);
            const taxAmt = afterDisc * (taxPct / 100);
            const lineTotal = afterDisc + taxAmt;

            subtotal += afterDisc;
            totalTax += taxAmt;

            tr.querySelector('.line-total-cell').textContent = AgriApp.formatMoney(lineTotal);
            tr.querySelector('.base-qty-hint').textContent = 'Quy đổi: ' + (qty * rate).toFixed(2).replace(/\.?0+$/, '');
        });

        const headerDisc = Math.max(0, parseFloat(document.getElementById('headerDiscountInput').value || '0'));
        const total = Math.max(0, subtotal - headerDisc + totalTax);
        const paid = Math.min(total, Math.max(0, parseFloat(document.getElementById('paidAmountInput').value || '0')));
        const debt = Math.max(0, total - paid);

        document.getElementById('summarySubtotal').textContent = AgriApp.formatMoney(subtotal);
        document.getElementById('summaryTax').textContent = AgriApp.formatMoney(totalTax);
        document.getElementById('summaryTotal').textContent = AgriApp.formatMoney(total);
        document.getElementById('summaryDebt').textContent = AgriApp.formatMoney(debt);
    }

    function addLine() {
        const idx = lineIndex++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <select class="form-select form-select-sm line-product" name="item_product_id[\${idx}]" required>\${buildProductOptions()}</select>
                <small class="text-muted base-qty-hint"></small>
            </td>
            <td><select class="form-select form-select-sm line-unit" name="item_unit_id[\${idx}]" required></select></td>
            <td><input type="number" step="0.0001" min="0.0001" class="form-control form-control-sm text-end line-qty" name="item_quantity[\${idx}]" value="1" required></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-end line-price" name="item_unit_price[\${idx}]" value="0" required></td>
            <td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-end line-disc" name="item_discount_percent[\${idx}]" value="0"></td>
            <td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-end line-tax" name="item_tax_percent[\${idx}]" value="0"></td>
            <td><input type="text" class="form-control form-control-sm line-batch" name="item_batch_code[\${idx}]" placeholder="LOT-{$todayCode}"></td>
            <td>
                <input type="date" class="form-control form-control-sm mb-1" name="item_manufacture_date[\${idx}]" title="Ngày sản xuất">
                <input type="date" class="form-control form-control-sm" name="item_expiry_date[\${idx}]" title="Hạn sử dụng">
            </td>
            <td class="text-end fw-semibold line-total-cell">0 ₫</td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-line-btn"><i class="bi bi-trash"></i></button></td>
        `;
        tbody.appendChild(tr);
    }

    tbody.addEventListener('change', function (e) {
        const tr = e.target.closest('tr');
        if (!tr) return;

        if (e.target.classList.contains('line-product')) {
            const p = productsMap[e.target.value];
            const unitSel = tr.querySelector('.line-unit');
            unitSel.innerHTML = '';
            if (p && Array.isArray(p.units)) {
                p.units.forEach(u => {
                    const opt = document.createElement('option');
                    opt.value = u.unit_id;
                    opt.textContent = u.unit_name + (u.conversion_rate > 1 ? ' (x' + u.conversion_rate + ')' : '');
                    opt.dataset.rate = u.conversion_rate;
                    if (u.is_default_purchase == 1) opt.selected = true;
                    unitSel.appendChild(opt);
                });
                const rate = parseFloat(unitSel.selectedOptions[0]?.dataset.rate || '1');
                tr.querySelector('.line-price').value = Math.round(parseFloat(p.cost_price || 0) * rate);
                const batchInput = tr.querySelector('.line-batch');
                if (!batchInput.value) {
                    batchInput.value = 'LOT-{$todayCode}-' + p.id;
                }
            }
            recalcAll();
        } else if (e.target.classList.contains('line-unit')) {
            const pid = tr.querySelector('.line-product').value;
            const p = productsMap[pid];
            if (p) {
                const rate = parseFloat(e.target.selectedOptions[0]?.dataset.rate || '1');
                tr.querySelector('.line-price').value = Math.round(parseFloat(p.cost_price || 0) * rate);
            }
            recalcAll();
        }
    });

    tbody.addEventListener('input', recalcAll);
    document.getElementById('headerDiscountInput').addEventListener('input', recalcAll);
    document.getElementById('paidAmountInput').addEventListener('input', recalcAll);

    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-line-btn');
        if (btn && tbody.querySelectorAll('tr').length > 1) {
            btn.closest('tr').remove();
            recalcAll();
        }
    });

    document.getElementById('addPurchaseLineBtn').addEventListener('click', addLine);
    addLine();
});
</script>
HTML;
?>
