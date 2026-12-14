<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; color: #111; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4">
<div class="container">
    <div class="text-center mb-3">
        <h4 class="fw-bold mb-1"><?= e($report['title']) ?></h4>
        <div class="text-muted">Từ ngày <?= e(format_date($fromDate)) ?> đến ngày <?= e(format_date($toDate)) ?> · Ngày xuất: <?= e(date('d/m/Y H:i')) ?></div>
    </div>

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

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-success btn-sm px-4">In / Lưu PDF</button>
    </div>
</div>
</body>
</html>
