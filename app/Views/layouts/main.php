<?php
use App\Core\Session;

require VIEW_PATH . '/layouts/header.php';
require VIEW_PATH . '/layouts/sidebar.php';
require VIEW_PATH . '/layouts/navbar.php';

$flashes = Session::pullAllFlashes();
?>
<main class="app-content">
    <?php foreach ($flashes as $type => $message): ?>
        <?php
        $bsType = in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'info';
        $icon = match ($bsType) {
            'success' => 'bi-check-circle-fill',
            'danger' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default => 'bi-info-circle-fill',
        };
        ?>
        <div class="alert alert-<?= e($bsType) ?> alert-dismissible fade show alert-auto-dismiss d-flex align-items-center gap-2 shadow-sm" role="alert">
            <i class="bi <?= e($icon) ?>"></i>
            <div><?= e($message) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    <?php endforeach; ?>

    <?= $content ?>
</main>
<?php require VIEW_PATH . '/layouts/footer.php'; ?>
