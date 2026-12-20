<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-3">
        <h2 class="h4 fw-bold mb-0"><i class="bi bi-cart-check text-success me-2"></i>Bán hàng POS</h2>
        <select class="form-select form-select-sm w-auto" id="posWarehouseSelect">
            <?php foreach ($warehouses as $w): ?>
                <option value="<?= e((string) $w['id']) ?>" <?= (int) $w['is_default'] === 1 ? 'selected' : '' ?>>
                    Kho: <?= e($w['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="d-flex gap-2">
        <?php if (can('sales.view')): ?>
            <a href="<?= e(url('/sales/history')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-receipt me-1"></i> Lịch sử hóa đơn
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <!-- Left: Product Search & Grid -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-upc-scan"></i></span>
                    <input type="text" class="form-control" id="posSearchInput"
                           placeholder="Tìm tên sản phẩm, mã SKU, quét mã vạch (Barcode) hoặc hoạt chất..." autofocus>
                    <button type="button" class="btn btn-outline-secondary" id="posClearSearchBtn">Xóa</button>
                </div>
            </div>
            <div class="card-body p-2" style="max-height: 620px; overflow-y: auto;">
                <div class="row g-2" id="posProductGrid"></div>
            </div>
        </div>
    </div>

    <!-- Right: Cart & Payment -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white">
                <label class="form-label small fw-semibold mb-1">Khách hàng</label>
                <select class="form-select form-select-sm" id="posCustomerSelect">
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= e((string) $c['id']) ?>"
                                data-walkin="<?= e((string) $c['is_walk_in']) ?>"
                                data-debt="<?= e((string) (float) $c['current_debt']) ?>"
                                data-limit="<?= e((string) (float) $c['credit_limit']) ?>">
                            <?= e($c['name']) ?><?= !empty($c['phone']) ? ' - ' . e($c['phone']) : '' ?>
                            <?= (float) $c['current_debt'] > 0 ? ' (Nợ: ' . e(format_money($c['current_debt'])) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="posCustomerInfo" class="small text-muted mt-1"></div>
            </div>

            <div class="card-body p-0 d-flex flex-column">
                <div class="table-responsive" style="max-height: 290px; overflow-y: auto;">
                    <table class="table table-sm align-middle mb-0 small" id="posCartTable">
                        <thead class="table-light sticky-top">
                        <tr>
                            <th>Sản phẩm</th>
                            <th style="width: 95px;">ĐVT</th>
                            <th style="width: 78px;">SL</th>
                            <th class="text-end" style="width: 95px;">Thành tiền</th>
                            <th style="width: 30px;"></th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr><td colspan="5" class="text-center text-muted py-4">Chưa có sản phẩm trong giỏ hàng.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="p-3 border-top bg-light mt-auto">
                    <div class="row g-2 small mb-2">
                        <div class="col-6 d-flex justify-content-between">
                            <span class="text-muted">Tạm tính:</span>
                            <strong id="posSubtotal">0 ₫</strong>
                        </div>
                        <div class="col-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">CK (₫)</span>
                                <input type="number" min="0" step="1000" class="form-control text-end" id="posOrderDiscount" value="0">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">VAT %</span>
                                <input type="number" min="0" max="100" step="0.5" class="form-control text-end" id="posTaxPercent" value="<?= e((string) $defaultTax) ?>">
                            </div>
                        </div>
                        <div class="col-6 d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Tổng cộng:</span>
                            <span class="h5 fw-bold text-success mb-0" id="posGrandTotal">0 ₫</span>
                        </div>
                    </div>

                    <div class="row g-2 small mb-2">
                        <div class="col-6">
                            <label class="form-label mb-1 fw-semibold">Phương thức thanh toán</label>
                            <select class="form-select form-select-sm" id="posPaymentMethod">
                                <option value="cash">Tiền mặt</option>
                                <option value="bank_transfer">Chuyển khoản</option>
                                <option value="mixed">Tiền mặt + CK</option>
                                <option value="credit">Ghi nợ toàn bộ</option>
                            </select>
                        </div>
                        <div class="col-6" id="posCashAccountWrap">
                            <label class="form-label mb-1 fw-semibold">Quỹ tiền nhận</label>
                            <select class="form-select form-select-sm" id="posCashAccountId">
                                <?php foreach ($cashAccounts as $ca): ?>
                                    <option value="<?= e((string) $ca['id']) ?>" <?= (int) $ca['is_default'] === 1 ? 'selected' : '' ?>>
                                        <?= e($ca['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 small mb-2" id="posPaidInputsRow">
                        <div class="col-6" id="posCashPaidWrap">
                            <label class="form-label mb-1">Khách đưa tiền mặt</label>
                            <input type="number" min="0" step="1000" class="form-control form-control-sm text-end" id="posCashPaid" value="0">
                        </div>
                        <div class="col-6 d-none" id="posBankPaidWrap">
                            <label class="form-label mb-1">Số tiền chuyển khoản</label>
                            <input type="number" min="0" step="1000" class="form-control form-control-sm text-end" id="posBankPaid" value="0">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between small mb-3">
                        <span id="posChangeOrDebtLabel" class="text-muted">Tiền thừa / Ghi nợ:</span>
                        <strong id="posChangeOrDebtVal">0 ₫</strong>
                    </div>

                    <div class="mb-2">
                        <input type="text" class="form-control form-control-sm" id="posNote" placeholder="Ghi chú đơn hàng (mùa vụ, hẹn trả nợ...)">
                    </div>

                    <button type="button" class="btn btn-agri w-100 py-2 fw-bold" id="posCheckoutBtn">
                        <i class="bi bi-check2-circle me-1"></i> THANH TOÁN &amp; XUẤT KHO FEFO
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div class="modal fade" id="posSuccessModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center p-4">
            <div class="text-success mb-2"><i class="bi bi-check-circle-fill" style="font-size: 3rem;"></i></div>
            <h5 class="fw-bold">Thanh toán thành công!</h5>
            <p class="text-muted small mb-3" id="posSuccessMsg"></p>
            <div class="d-flex justify-content-center gap-2">
                <a href="#" target="_blank" id="posPrintBtn" class="btn btn-dark">
                    <i class="bi bi-printer me-1"></i> In hóa đơn
                </a>
                <a href="#" id="posDetailBtn" class="btn btn-outline-secondary">Xem chi tiết</a>
                <button type="button" class="btn btn-agri" data-bs-dismiss="modal" id="posNewOrderBtn">Đơn mới</button>
            </div>
        </div>
    </div>
</div>

<?php
$initialProductsJson = json_encode($initialProducts, JSON_UNESCAPED_UNICODE);
$apiProductsUrl = e(url('/api/sales/products'));
$checkoutUrl = e(url('/sales'));

$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    let productsCache = {$initialProductsJson};
    let cart = [];

    const grid = document.getElementById('posProductGrid');
    const searchInput = document.getElementById('posSearchInput');
    const whSelect = document.getElementById('posWarehouseSelect');
    const custSelect = document.getElementById('posCustomerSelect');
    const cartTbody = document.querySelector('#posCartTable tbody');
    const payMethodSel = document.getElementById('posPaymentMethod');
    const cashPaidInput = document.getElementById('posCashPaid');
    const bankPaidInput = document.getElementById('posBankPaid');

    function renderGrid(list) {
        if (!list || list.length === 0) {
            grid.innerHTML = '<div class="col-12 text-center text-muted py-5">Không tìm thấy sản phẩm phù hợp.</div>';
            return;
        }
        grid.innerHTML = list.map(p => {
            const defUnit = (p.units && p.units.find(u => u.is_default_sale == 1)) || (p.units && p.units[0]) || { unit_name: p.base_unit_name, sale_price: p.retail_price, conversion_rate: 1 };
            const stock = Number(p.available_stock || 0);
            const stockBadge = stock > 0
                ? `<span class="badge bg-success-subtle text-success">Tồn: \${stock} \${p.base_unit_name}</span>`
                : `<span class="badge bg-danger-subtle text-danger">Hết hàng</span>`;
            return `
                <div class="col-sm-6 col-md-4">
                    <div class="border rounded p-2 h-100 bg-white d-flex flex-column justify-content-between pos-product-card"
                         style="cursor: pointer;" data-pid="\${p.id}">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-1 mb-1">
                                <small class="text-muted"><code>\${p.sku}</code></small>
                                \${stockBadge}
                            </div>
                            <div class="fw-semibold small lh-sm mb-1">\${p.name}</div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-1 border-top mt-1">
                            <span class="fw-bold text-success small">\${AgriApp.formatMoney(defUnit.sale_price)}</span>
                            <small class="text-muted">/\${defUnit.unit_name}</small>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function loadProducts(keyword) {
        const whId = whSelect.value;
        const res = await AgriApp.fetchJson('{$apiProductsUrl}?warehouse_id=' + encodeURIComponent(whId) + '&q=' + encodeURIComponent(keyword || ''));
        if (res && res.success) {
            productsCache = res.data || [];
            renderGrid(productsCache);
        }
    }

    function addToCart(productId, barcodeMatchedUnitId = null) {
        const prod = productsCache.find(p => String(p.id) === String(productId));
        if (!prod) return;
        if (Number(prod.available_stock || 0) <= 0) {
            AgriApp.notify('Sản phẩm "' + prod.name + '" đã hết tồn kho khả dụng tại kho này.', 'warning');
            return;
        }
        let unit = null;
        if (barcodeMatchedUnitId) {
            unit = prod.units.find(u => String(u.unit_id) === String(barcodeMatchedUnitId));
        }
        if (!unit) {
            unit = prod.units.find(u => u.is_default_sale == 1) || prod.units[0];
        }
        const existing = cart.find(c => c.product_id === prod.id && c.unit_id === unit.unit_id);
        if (existing) {
            existing.quantity = Number((existing.quantity + 1).toFixed(4));
        } else {
            cart.push({
                product_id: prod.id,
                name: prod.name,
                sku: prod.sku,
                base_unit_name: prod.base_unit_name,
                available_stock: Number(prod.available_stock),
                units: prod.units,
                unit_id: unit.unit_id,
                conversion_rate: Number(unit.conversion_rate),
                unit_price: Number(unit.sale_price),
                quantity: 1,
                discount_percent: 0
            });
        }
        renderCart();
    }

    function calcTotals() {
        let subtotal = 0;
        cart.forEach(item => {
            const line = item.quantity * item.unit_price * (1 - (item.discount_percent || 0) / 100);
            subtotal += Math.max(0, line);
        });
        const orderDisc = Math.max(0, Number(document.getElementById('posOrderDiscount').value || 0));
        const taxPct = Math.max(0, Math.min(100, Number(document.getElementById('posTaxPercent').value || 0)));
        const taxable = Math.max(0, subtotal - orderDisc);
        const total = Math.round(taxable * (1 + taxPct / 100));
        return { subtotal: Math.round(subtotal), total };
    }

    function updatePaymentSummary(autoFillPaid = false) {
        const { subtotal, total } = calcTotals();
        document.getElementById('posSubtotal').textContent = AgriApp.formatMoney(subtotal);
        document.getElementById('posGrandTotal').textContent = AgriApp.formatMoney(total);

        const method = payMethodSel.value;
        const cashWrap = document.getElementById('posCashPaidWrap');
        const bankWrap = document.getElementById('posBankPaidWrap');

        if (method === 'cash') {
            cashWrap.classList.remove('d-none');
            bankWrap.classList.add('d-none');
            if (autoFillPaid) cashPaidInput.value = total;
        } else if (method === 'bank_transfer') {
            cashWrap.classList.add('d-none');
            bankWrap.classList.remove('d-none');
            if (autoFillPaid) bankPaidInput.value = total;
        } else if (method === 'mixed') {
            cashWrap.classList.remove('d-none');
            bankWrap.classList.remove('d-none');
        } else {
            cashWrap.classList.add('d-none');
            bankWrap.classList.add('d-none');
            cashPaidInput.value = 0;
            bankPaidInput.value = 0;
        }

        const cashVal = method === 'cash' || method === 'mixed' ? Number(cashPaidInput.value || 0) : 0;
        const bankVal = method === 'bank_transfer' || method === 'mixed' ? Number(bankPaidInput.value || 0) : 0;
        const diff = (cashVal + bankVal) - total;
        const lbl = document.getElementById('posChangeOrDebtLabel');
        const valEl = document.getElementById('posChangeOrDebtVal');
        if (diff >= 0) {
            lbl.textContent = 'Tiền thối lại khách:';
            valEl.className = 'text-success fw-bold';
            valEl.textContent = AgriApp.formatMoney(diff);
        } else {
            lbl.textContent = 'Khách còn nợ:';
            valEl.className = 'text-danger fw-bold';
            valEl.textContent = AgriApp.formatMoney(Math.abs(diff));
        }
    }

    function renderCart() {
        if (cart.length === 0) {
            cartTbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Chưa có sản phẩm trong giỏ hàng.</td></tr>';
            updatePaymentSummary(true);
            return;
        }

        cartTbody.innerHTML = cart.map((item, idx) => {
            const lineTotal = Math.round(item.quantity * item.unit_price);
            const unitOpts = item.units.map(u => `<option value="\${u.unit_id}" \${u.unit_id === item.unit_id ? 'selected' : ''}>\${u.unit_name}</option>`).join('');
            return `
                <tr data-idx="\${idx}">
                    <td>
                        <div class="fw-semibold lh-sm">\${item.name}</div>
                        <small class="text-muted">\${AgriApp.formatMoney(item.unit_price)} · Tồn: \${item.available_stock} \${item.base_unit_name}</small>
                    </td>
                    <td><select class="form-select form-select-sm cart-unit">\${unitOpts}</select></td>
                    <td><input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end cart-qty" value="\${item.quantity}"></td>
                    <td class="text-end fw-semibold">\${AgriApp.formatMoney(lineTotal)}</td>
                    <td><button type="button" class="btn btn-sm btn-link text-danger p-0 cart-remove"><i class="bi bi-x-lg"></i></button></td>
                </tr>
            `;
        }).join('');

        updatePaymentSummary(true);
    }

    grid.addEventListener('click', function (e) {
        const card = e.target.closest('.pos-product-card');
        if (card) addToCart(card.dataset.pid);
    });

    cartTbody.addEventListener('change', function (e) {
        const tr = e.target.closest('tr[data-idx]');
        if (!tr) return;
        const idx = Number(tr.dataset.idx);
        const item = cart[idx];
        if (e.target.classList.contains('cart-unit')) {
            const u = item.units.find(x => String(x.unit_id) === String(e.target.value));
            if (u) {
                item.unit_id = u.unit_id;
                item.conversion_rate = Number(u.conversion_rate);
                item.unit_price = Number(u.sale_price);
                renderCart();
            }
        } else if (e.target.classList.contains('cart-qty')) {
            item.quantity = Math.max(0.01, Number(e.target.value || 1));
            renderCart();
        }
    });

    cartTbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.cart-remove');
        if (!btn) return;
        const idx = Number(btn.closest('tr[data-idx]').dataset.idx);
        cart.splice(idx, 1);
        renderCart();
    });

    let searchTimer = null;
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadProducts(searchInput.value), 220);
    });

    searchInput.addEventListener('keydown', async function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            await loadProducts(searchInput.value);
            if (productsCache.length === 1) {
                const p = productsCache[0];
                const code = searchInput.value.trim();
                const matchedUnit = p.units.find(u => u.barcode === code);
                addToCart(p.id, matchedUnit ? matchedUnit.unit_id : null);
                searchInput.value = '';
            }
        }
    });

    document.getElementById('posClearSearchBtn').addEventListener('click', function () {
        searchInput.value = '';
        loadProducts('');
    });

    whSelect.addEventListener('change', function () {
        cart = [];
        renderCart();
        loadProducts(searchInput.value);
    });

    custSelect.addEventListener('change', function () {
        const opt = custSelect.selectedOptions[0];
        const infoEl = document.getElementById('posCustomerInfo');
        if (!opt || opt.dataset.walkin === '1') {
            infoEl.textContent = 'Khách lẻ thanh toán ngay tại quầy.';
        } else {
            const debt = Number(opt.dataset.debt || 0);
            const limit = Number(opt.dataset.limit || 0);
            infoEl.textContent = 'Nợ hiện tại: ' + AgriApp.formatMoney(debt) + (limit > 0 ? ' / Hạn mức: ' + AgriApp.formatMoney(limit) : '');
        }
    });

    payMethodSel.addEventListener('change', () => updatePaymentSummary(true));
    document.getElementById('posOrderDiscount').addEventListener('input', () => updatePaymentSummary(true));
    document.getElementById('posTaxPercent').addEventListener('input', () => updatePaymentSummary(true));
    cashPaidInput.addEventListener('input', () => updatePaymentSummary(false));
    bankPaidInput.addEventListener('input', () => updatePaymentSummary(false));

    document.getElementById('posCheckoutBtn').addEventListener('click', async function () {
        if (cart.length === 0) {
            AgriApp.notify('Giỏ hàng đang trống!', 'warning');
            return;
        }
        const btn = this;
        btn.disabled = true;
        try {
            const payload = {
                warehouse_id: Number(whSelect.value),
                customer_id: Number(custSelect.value),
                discount_type: 'amount',
                discount_value: Number(document.getElementById('posOrderDiscount').value || 0),
                tax_percent: Number(document.getElementById('posTaxPercent').value || 0),
                payment_method: payMethodSel.value,
                cash_paid: Number(cashPaidInput.value || 0),
                bank_paid: Number(bankPaidInput.value || 0),
                cash_account_id: Number(document.getElementById('posCashAccountId').value),
                bank_account_id: Number(document.getElementById('posCashAccountId').value),
                note: document.getElementById('posNote').value,
                items: cart.map(c => ({
                    product_id: c.product_id,
                    unit_id: c.unit_id,
                    quantity: c.quantity,
                    unit_price: c.unit_price,
                    discount_percent: c.discount_percent
                }))
            };

            const res = await AgriApp.fetchJson('{$checkoutUrl}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            if (!res.success) {
                AgriApp.notify(res.message || 'Thanh toán thất bại.', 'danger');
                return;
            }

            document.getElementById('posSuccessMsg').textContent =
                'Đã lập hóa đơn ' + res.data.invoice_code +
                (res.data.change_amount > 0 ? ' · Tiền thối lại: ' + AgriApp.formatMoney(res.data.change_amount) : '');
            document.getElementById('posPrintBtn').href = res.data.print_url;
            document.getElementById('posDetailBtn').href = res.data.detail_url;

            const modal = new bootstrap.Modal(document.getElementById('posSuccessModal'));
            modal.show();

            cart = [];
            document.getElementById('posOrderDiscount').value = 0;
            document.getElementById('posNote').value = '';
            renderCart();
            loadProducts(searchInput.value);
        } finally {
            btn.disabled = false;
        }
    });

    renderGrid(productsCache);
});
</script>
HTML;
?>
