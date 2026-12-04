<?php
$user = auth_user();
$totalExpiryAlerts = ($kpi['expired_count'] ?? 0) + ($kpi['expiring_count'] ?? 0);

$txTypeLabels = [
    'purchase_in' => ['Nhập hàng', 'success'],
    'sale_out' => ['Xuất bán', 'primary'],
    'transfer_out' => ['Chuyển xuất', 'info'],
    'transfer_in' => ['Chuyển nhập', 'info'],
    'sale_return_in' => ['Khách trả', 'warning'],
    'purchase_return_out' => ['Trả NCC', 'warning'],
    'stocktake_adjust' => ['Kiểm kê', 'secondary'],
    'manual_adjust' => ['Điều chỉnh', 'secondary'],
    'purchase_cancel_out' => ['Hủy nhập', 'danger'],
    'sale_cancel_in' => ['Hủy bán', 'danger'],
];
?>

<!-- Greeting & Quick Actions -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1 text-dark">Xin chào, <?= e($user['full_name'] ?? 'Bạn') ?>!</h2>
        <p class="text-muted small mb-0">
            Theo dõi tình hình kinh doanh, tồn kho FEFO và công nợ cửa hàng hôm nay (<?= e(date('d/m/Y')) ?>).
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (can('sales.pos')): ?>
            <a href="<?= e(url('/sales')) ?>" class="btn btn-agri btn-sm px-3">
                <i class="bi bi-cart-check me-1"></i> Mở màn hình POS
            </a>
        <?php endif; ?>
        <?php if (can('purchases.manage')): ?>
            <a href="<?= e(url('/purchases')) ?>" class="btn btn-outline-success btn-sm px-3">
                <i class="bi bi-box-arrow-in-down me-1"></i> Nhập hàng mới
            </a>
        <?php endif; ?>
        <?php if (can('inventory.view')): ?>
            <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary btn-sm px-3">
                <i class="bi bi-boxes me-1"></i> Kiểm tra tồn kho
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Doanh thu hôm nay</div>
                    <div class="h4 fw-bold text-dark mb-1"><?= e(format_money($kpi['today_revenue'])) ?></div>
                    <div class="small text-muted">
                        <span class="badge bg-success-subtle text-success"><?= e((string) $kpi['today_invoices']) ?> hóa đơn</span>
                        <span class="ms-1">Tháng: <?= e(format_money($kpi['month_revenue'])) ?></span>
                    </div>
                </div>
                <div class="kpi-icon bg-agri-soft">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    <?php if ($canViewProfit): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-start justify-content-between gap-3">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Lợi nhuận gộp tháng</div>
                        <div class="h4 fw-bold text-success mb-1"><?= e(format_money($kpi['month_profit'] ?? 0)) ?></div>
                        <div class="small text-muted">
                            Hôm nay: <strong><?= e(format_money($kpi['today_profit'] ?? 0)) ?></strong>
                        </div>
                    </div>
                    <div class="kpi-icon bg-teal-soft">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-start justify-content-between gap-3">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Đơn hàng tháng này</div>
                        <div class="h4 fw-bold text-primary mb-1"><?= e((string) $kpi['month_invoices']) ?> đơn</div>
                        <div class="small text-muted">
                            Sản phẩm đang bán: <strong><?= e((string) $kpi['active_products']) ?></strong>
                        </div>
                    </div>
                    <div class="kpi-icon bg-blue-soft">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Giá trị tồn kho</div>
                    <div class="h4 fw-bold text-dark mb-1"><?= e(format_money($kpi['stock_value'])) ?></div>
                    <div class="small">
                        <span class="badge <?= $kpi['low_stock_count'] > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-muted' ?>">
                            <?= e((string) $kpi['low_stock_count']) ?> dưới tồn tối thiểu
                        </span>
                        <span class="badge <?= $totalExpiryAlerts > 0 ? 'bg-danger-subtle text-danger' : 'bg-light text-muted' ?> ms-1">
                            <?= e((string) $totalExpiryAlerts) ?> lô HSD
                        </span>
                    </div>
                </div>
                <div class="kpi-icon bg-amber-soft">
                    <i class="bi bi-boxes"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Công nợ &amp; Quỹ tiền</div>
                    <div class="h4 fw-bold text-dark mb-1"><?= e(format_money($kpi['cash_balance'])) ?></div>
                    <div class="small text-muted">
                        Phải thu: <strong class="text-primary"><?= e(format_money($kpi['receivable_debt'])) ?></strong>
                        <br>Phải trả NCC: <strong class="text-danger"><?= e(format_money($kpi['payable_debt'])) ?></strong>
                    </div>
                </div>
                <div class="kpi-icon bg-blue-soft">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <i class="bi bi-bar-chart-fill text-success me-2"></i>Biểu đồ Doanh thu<?= $canViewProfit ? ' & Lợi nhuận gộp' : '' ?>
                </div>
                <div class="btn-group btn-group-sm" role="group" id="chartPeriodGroup">
                    <button type="button" class="btn btn-outline-success active" data-days="7">7 ngày</button>
                    <button type="button" class="btn btn-outline-success" data-days="14">14 ngày</button>
                    <button type="button" class="btn btn-outline-success" data-days="30">30 ngày</button>
                </div>
            </div>
            <div class="card-body">
                <div style="height: 290px;">
                    <canvas id="revenueChartCanvas"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-pie-chart-fill text-warning me-2"></i>Cơ cấu Giá trị Tồn kho theo Danh mục
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                <?php if ($categoryInventory === []): ?>
                    <div class="text-center text-muted py-5">Chưa có dữ liệu tồn kho.</div>
                <?php else: ?>
                    <div style="height: 240px;">
                        <canvas id="categoryChartCanvas"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Alerts Row: Expiry & Low Stock -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                    Cảnh báo Lô hàng Hết hạn &amp; Sắp hết hạn (≤ <?= e((string) $warningDays) ?> ngày)
                </span>
                <?php if ($totalExpiryAlerts > 0): ?>
                    <span class="badge bg-danger"><?= e((string) $totalExpiryAlerts) ?> lô</span>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Mã lô</th>
                        <th>Kho</th>
                        <th class="text-end">Tồn</th>
                        <th>Hạn sử dụng</th>
                        <th class="text-end">Tình trạng</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($expiryBatches === []): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="bi bi-check-circle text-success me-1"></i>Không có lô hàng nào hết hạn hoặc cận hạn.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($expiryBatches as $batch): ?>
                            <?php $daysLeft = (int) $batch['days_left']; ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($batch['product_name']) ?></div>
                                    <small class="text-muted"><?= e($batch['sku']) ?></small>
                                </td>
                                <td><code><?= e($batch['batch_code']) ?></code></td>
                                <td><?= e($batch['warehouse_name']) ?></td>
                                <td class="text-end fw-semibold">
                                    <?= e(format_qty($batch['quantity'])) ?> <?= e($batch['unit_name']) ?>
                                </td>
                                <td><?= e(format_date($batch['expiry_date'])) ?></td>
                                <td class="text-end">
                                    <?php if ($daysLeft < 0): ?>
                                        <span class="badge bg-danger">Đã hết hạn (<?= e((string) abs($daysLeft)) ?> ngày)</span>
                                    <?php elseif ($daysLeft === 0): ?>
                                        <span class="badge bg-danger">Hết hạn hôm nay</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Còn <?= e((string) $daysLeft) ?> ngày</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-bell-fill text-warning me-2"></i>Cảnh báo Dưới tồn tối thiểu
                </span>
                <?php if ($kpi['low_stock_count'] > 0): ?>
                    <span class="badge bg-warning text-dark"><?= e((string) $kpi['low_stock_count']) ?> SP</span>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Sản phẩm</th>
                        <th class="text-end">Tồn hiện tại</th>
                        <th class="text-end">Tối thiểu</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($lowStockProducts === []): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                <i class="bi bi-check-circle text-success me-1"></i>Tất cả sản phẩm đều đạt mức tồn an toàn.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lowStockProducts as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($item['name']) ?></div>
                                    <small class="text-muted"><?= e($item['sku']) ?></small>
                                </td>
                                <td class="text-end fw-bold text-danger">
                                    <?= e(format_qty($item['current_stock'])) ?> <?= e($item['unit_name']) ?>
                                </td>
                                <td class="text-end text-muted">
                                    <?= e(format_qty($item['min_stock_level'])) ?> <?= e($item['unit_name']) ?>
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

<!-- Bottom Row: Top Products, Recent Sales, Recent Stock Transactions -->
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-award-fill text-success me-2"></i>Top bán chạy (30 ngày)
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Sản phẩm</th>
                        <th class="text-end">SL bán</th>
                        <th class="text-end">Doanh thu</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($topProducts === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Chưa có dữ liệu bán hàng.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topProducts as $prod): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($prod['name']) ?></div>
                                    <small class="text-muted"><?= e($prod['sku']) ?></small>
                                </td>
                                <td class="text-end"><?= e(format_qty($prod['total_base_qty'])) ?> <?= e($prod['unit_name']) ?></td>
                                <td class="text-end fw-semibold"><?= e(format_money($prod['total_revenue'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-receipt text-primary me-2"></i>Hóa đơn gần đây
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Mã HĐ</th>
                        <th>Khách hàng</th>
                        <th class="text-end">Tổng tiền</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($recentSales === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Chưa có hóa đơn nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentSales as $sale): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($sale['invoice_code']) ?></div>
                                    <small class="text-muted"><?= e(format_datetime($sale['sale_date'])) ?></small>
                                </td>
                                <td>
                                    <div><?= e($sale['customer_name']) ?></div>
                                    <?php if ($sale['debt_amount'] > 0): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Nợ: <?= e(format_money($sale['debt_amount'])) ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success">Đã thu đủ</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-semibold"><?= e(format_money($sale['total_amount'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-arrow-left-right text-info me-2"></i>Biến động kho gần đây
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Sản phẩm / Lô</th>
                        <th>Loại</th>
                        <th class="text-end">Thay đổi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($recentStockTx === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Chưa có biến động kho.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentStockTx as $tx): ?>
                            <?php
                            [$label, $badgeColor] = $txTypeLabels[$tx['transaction_type']] ?? [$tx['transaction_type'], 'secondary'];
                            $qtyChange = (float) $tx['quantity_change'];
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-truncate" style="max-width: 150px;" title="<?= e($tx['product_name']) ?>">
                                        <?= e($tx['product_name']) ?>
                                    </div>
                                    <small class="text-muted"><?= e($tx['batch_code']) ?> · <?= e($tx['reference_code'] ?? '') ?></small>
                                </td>
                                <td><span class="badge bg-<?= e($badgeColor) ?>-subtle text-<?= e($badgeColor) ?>"><?= e($label) ?></span></td>
                                <td class="text-end fw-bold <?= $qtyChange >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= $qtyChange >= 0 ? '+' : '' ?><?= e(format_qty($qtyChange)) ?> <?= e($tx['unit_name']) ?>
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

<?php
$chartJson = json_encode($revenueChart, JSON_UNESCAPED_UNICODE);
$catLabels = json_encode(array_column($categoryInventory, 'category_name'), JSON_UNESCAPED_UNICODE);
$catValues = json_encode(array_map('floatval', array_column($categoryInventory, 'stock_value')));
$canProfitJs = $canViewProfit ? 'true' : 'false';
$chartApiUrl = e(url('/api/dashboard/charts'));

$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canProfit = {$canProfitJs};
    const initialRevenueData = {$chartJson};
    const revCanvas = document.getElementById('revenueChartCanvas');
    let revenueChartInstance = null;

    function buildDatasets(data) {
        const datasets = [
            {
                label: 'Doanh thu (₫)',
                data: data.revenues || [],
                borderColor: '#15803d',
                backgroundColor: 'rgba(21, 128, 61, 0.14)',
                borderWidth: 2.5,
                tension: 0.35,
                fill: true,
                pointRadius: 3
            }
        ];

        if (canProfit && Array.isArray(data.profits)) {
            datasets.push({
                label: 'Lợi nhuận gộp (₫)',
                data: data.profits,
                borderColor: '#d97706',
                backgroundColor: 'rgba(217, 119, 6, 0.10)',
                borderWidth: 2,
                tension: 0.35,
                fill: false,
                pointRadius: 3
            });
        }
        return datasets;
    }

    if (revCanvas && typeof Chart !== 'undefined') {
        revenueChartInstance = new Chart(revCanvas, {
            type: 'line',
            data: {
                labels: initialRevenueData.labels || [],
                datasets: buildDatasets(initialRevenueData)
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ctx.dataset.label + ': ' + AgriApp.formatMoney(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return new Intl.NumberFormat('vi-VN').format(value);
                            }
                        }
                    }
                }
            }
        });
    }

    document.querySelectorAll('#chartPeriodGroup button[data-days]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            document.querySelectorAll('#chartPeriodGroup button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const days = btn.getAttribute('data-days') || '7';
            const res = await AgriApp.fetchJson('{$chartApiUrl}?days=' + encodeURIComponent(days));
            if (res && res.success && res.data && revenueChartInstance) {
                revenueChartInstance.data.labels = res.data.labels || [];
                revenueChartInstance.data.datasets = buildDatasets(res.data);
                revenueChartInstance.update();
            }
        });
    });

    const catCanvas = document.getElementById('categoryChartCanvas');
    const catLabels = {$catLabels};
    const catValues = {$catValues};

    if (catCanvas && typeof Chart !== 'undefined' && catLabels.length > 0) {
        new Chart(catCanvas, {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catValues,
                    backgroundColor: ['#15803d', '#22c55e', '#d97706', '#0284c7', '#7c3aed', '#64748b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ctx.label + ': ' + AgriApp.formatMoney(ctx.parsed);
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
HTML;
?>
