<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset('assets/css/typography.css') . '?v=' . filemtime(PUBLIC_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'typography.css')) ?>" rel="stylesheet">
    <style>
        @media screen and (max-width: 767.98px) {
            body { padding: 0.75rem !important; }
            .container { padding-right: 0.25rem; padding-left: 0.25rem; }
            .print-header { flex-wrap: wrap; gap: 0.75rem; }
            .print-header > * { flex: 1 1 100%; max-width: 100%; }
            .print-header .text-end { text-align: left !important; }
            .print-totals > [class*="col-"] { flex: 0 0 100%; max-width: 100%; }
            .print-table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .print-table-scroll > table { min-width: 620px; }
        }
        @media print {
            .no-print { display: none !important; }
            .print-table-scroll { overflow: visible; }
            .print-table-scroll > table { min-width: 100%; }
        }
    </style>
</head>
<body class="p-4">
<div class="container" style="max-width: 720px;">
    <div class="text-center border-bottom pb-2 mb-3">
        <h5 class="fw-bold mb-1"><?= e($sale['store_name']) ?></h5>
        <div><?= e($sale['store_address'] ?? '') ?></div>
        <div>ĐT: <?= e($sale['store_phone'] ?? '') ?></div>
    </div>

    <div class="d-flex justify-content-between mb-3 print-header">
        <div>
            <div><strong>Khách hàng:</strong> <?= e($sale['customer_name']) ?></div>
            <?php if (!empty($sale['customer_phone'])): ?><div><strong>SĐT:</strong> <?= e($sale['customer_phone']) ?></div><?php endif; ?>
        </div>
        <div class="text-end">
            <h5 class="fw-bold mb-1">HÓA ĐƠN BÁN HÀNG</h5>
            <div>Số: <strong><?= e($sale['invoice_code']) ?></strong></div>
            <div>Ngày: <?= e(format_datetime($sale['sale_date'])) ?></div>
        </div>
    </div>

    <div class="print-table-scroll">
        <table class="table table-bordered table-sm mb-3">
            <thead class="table-light">
            <tr>
                <th>STT</th>
                <th>Sản phẩm</th>
                <th>ĐVT</th>
                <th class="text-end">SL</th>
                <th class="text-end">Đơn giá</th>
                <th class="text-end">Thành tiền</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($sale['details'] as $i => $d): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($d['product_name']) ?> <small class="text-muted">(<?= e($d['batch_code']) ?>)</small></td>
                    <td><?= e($d['unit_name']) ?></td>
                    <td class="text-end"><?= e(format_qty($d['quantity'])) ?></td>
                    <td class="text-end"><?= e(format_money($d['unit_price'])) ?></td>
                    <td class="text-end"><?= e(format_money($d['line_total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="row justify-content-end mb-3 print-totals">
        <div class="col-6">
            <table class="table table-sm mb-0">
                <tr><td>Tạm tính:</td><td class="text-end"><?= e(format_money($sale['subtotal'])) ?></td></tr>
                <?php if ((float) $sale['discount_amount'] > 0): ?>
                    <tr><td>Chiết khấu:</td><td class="text-end">-<?= e(format_money($sale['discount_amount'])) ?></td></tr>
                <?php endif; ?>
                <?php if ((float) $sale['tax_amount'] > 0): ?>
                    <tr><td>VAT (<?= e((string) $sale['tax_percent']) ?>%):</td><td class="text-end"><?= e(format_money($sale['tax_amount'])) ?></td></tr>
                <?php endif; ?>
                <tr class="fw-bold"><td>Tổng thanh toán:</td><td class="text-end"><?= e(format_money($sale['total_amount'])) ?></td></tr>
                <tr><td>Đã thanh toán:</td><td class="text-end"><?= e(format_money($sale['paid_amount'])) ?></td></tr>
                <?php if ((float) $sale['debt_amount'] > 0): ?>
                    <tr class="fw-bold"><td>Còn nợ:</td><td class="text-end"><?= e(format_money($sale['debt_amount'])) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <div class="text-center border-top pt-2 small text-muted">
        <?= e($sale['invoice_footer'] ?? 'Cảm ơn Quý khách đã mua hàng tại AGRI STORE!') ?>
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-success btn-sm px-4">In hóa đơn</button>
    </div>
</div>
</body>
</html>
