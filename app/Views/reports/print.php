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
<div class="container">
    <div class="text-center mb-3">
        <h4 class="fw-bold mb-1"><?= e($report['title']) ?></h4>
        <div class="text-muted">Từ ngày <?= e(format_date($fromDate)) ?> đến ngày <?= e(format_date($toDate)) ?> · Ngày xuất: <?= e(date('d/m/Y H:i')) ?></div>
    </div>

    <div class="print-table-scroll">
        <table class="table table-bordered table-sm">
            <thead class="table-light">
            <tr>
                <?php foreach ($report['columns'] as $col): ?>
                    <th><?= e($col) ?></th>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php $moneyCols = $report['moneyCols'] ?? []; ?>
            <?php foreach ($report['rows'] as $row): ?>
                <tr>
                    <?php foreach ($row as $idx => $cell): ?>
                        <td class="<?= in_array($idx, $moneyCols, true) ? 'text-end' : '' ?>">
                            <?= in_array($idx, $moneyCols, true) ? e(format_money($cell)) : (is_float($cell) ? e(format_qty($cell)) : e((string) $cell)) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-success btn-sm px-4">In / Lưu PDF</button>
    </div>
</div>
</body>
</html>
