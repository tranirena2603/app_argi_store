<?php
$appName = (string) env_val('APP_NAME', 'AGRI STORE');
$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | ' . $appName : $appName;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('assets/css/app.css') . '?v=' . filemtime(__DIR__ . '/../../../public/assets/css/app.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset('assets/css/typography.css') . '?v=' . filemtime(__DIR__ . '/../../../public/assets/css/typography.css')) ?>" rel="stylesheet">
    <?php if (!empty($pageStyles)): ?>
        <?= $pageStyles ?>
    <?php endif; ?>
</head>
<body>
<div class="app-wrapper">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
