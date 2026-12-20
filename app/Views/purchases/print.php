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
            .print-table-scroll > table { min-width: 680px; }
        }
        @media print {
            .no-print { display: none !important; }
            .print-table-scroll { overflow: visible; }
            .print-table-scroll > table { min-width: 100%; }
        }
    </style>
</head>
<body class="p-4">
<div class="container" style="max-width: 820px;">
    <div class="d-flex justify-content-between align-items-start mb-3 print-header">
        <div>
            <h5 class="fw-bold mb-1"><?= e($receipt['store_name']) ?></h5>
            <div><?= e($receipt['store_address'] ?? '') ?></div>
            <div>ĐT: <?= e($receipt['store_phone'] ?? '') ?></div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-uppercase mb-1">Phiếu nhập hàng</h4>
            <div>Số phiếu: <strong><?= e($receipt['receipt_code']) ?></strong></div>
            <div>Ngày: <?= e(format_datetime($receipt['receipt_date'])) ?></div>
        </div>
    </div>

    <div class="border rounded p-2 mb-3">
        <div><strong>Nhà cung cấp:</strong> <?= e($receipt['supplier_name']) ?> (<?= e($receipt['supplier_code']) ?>)</div>
        <div><strong>Kho nhập:</strong> <?= e($receipt['warehouse_name']) ?> · <strong>Người lập:</strong> <?= e($receipt['created_by_name']) ?></div>
    </div>

    <div class="print-table-scroll">
        <table class="table table-bordered table-sm mb-3">
            <thead class="table-light">
            <tr>
                <th>STT</th>
                <th>Sản phẩm</th>
                <th>Lô / HSD</th>
                <th>ĐVT</th>
                <th class="text-end">SL</th>
                <th class="text-end">Đơn giá</th>
                <th class="text-end">Thành tiền</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($receipt['details'] as $i => $d): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($d['product_name']) ?></td>
                    <td><?= e($d['batch_code']) ?> (<?= e(format_date($d['expiry_date'])) ?>)</td>
                    <td><?= e($d['unit_name']) ?></td>
                    <td class="text-end"><?= e(format_qty($d['quantity'])) ?></td>
                    <td class="text-end"><?= e(format_money($d['unit_price'])) ?></td>
                    <td class="text-end"><?= e(format_money($d['line_total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="row justify-content-end mb-4 print-totals">
        <div class="col-5">
            <table class="table table-sm mb-0">
                <tr><td>Tổng tiền hàng:</td><td class="text-end"><?= e(format_money($receipt['subtotal'])) ?></td></tr>
                <tr><td>Chiết khấu:</td><td class="text-end">-<?= e(format_money($receipt['discount_amount'])) ?></td></tr>
                <tr><td>Thuế:</td><td class="text-end"><?= e(format_money($receipt['tax_amount'])) ?></td></tr>
                <tr class="fw-bold"><td>Tổng cộng:</td><td class="text-end"><?= e(format_money($receipt['total_amount'])) ?></td></tr>
                <tr><td>Đã thanh toán:</td><td class="text-end"><?= e(format_money($receipt['paid_amount'])) ?></td></tr>
                <tr class="fw-bold"><td>Còn nợ NCC:</td><td class="text-end"><?= e(format_money($receipt['debt_amount'])) ?></td></tr>
            </table>
        </div>
    </div>

    <div class="row text-center mt-5">
        <div class="col-4"><strong>Người lập phiếu</strong><br><small>(Ký, họ tên)</small></div>
        <div class="col-4"><strong>Thủ kho</strong><br><small>(Ký, họ tên)</small></div>
        <div class="col-4"><strong>Nhà cung cấp</strong><br><small>(Ký, họ tên)</small></div>
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-success btn-sm px-4">In phiếu</button>
    </div>
</div>
</body>
</html>
