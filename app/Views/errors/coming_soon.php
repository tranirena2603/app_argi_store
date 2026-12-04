<div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5 px-4">
        <div class="rounded-circle bg-agri-soft d-inline-flex align-items-center justify-content-center mb-3"
             style="width: 72px; height: 72px; font-size: 2rem;">
            <i class="bi bi-tools"></i>
        </div>
        <span class="badge bg-success-subtle text-success mb-2"><?= e($phaseLabel ?? 'Đang triển khai') ?></span>
        <h2 class="h4 fw-bold text-dark mb-2">Phân hệ <?= e($moduleTitle ?? '') ?></h2>
        <p class="text-muted mx-auto mb-4" style="max-width: 560px;">
            <?= e($description ?? 'Phân hệ này đã được phân quyền RBAC sẵn sàng và sẽ được triển khai đầy đủ ở giai đoạn tiếp theo trong lộ trình.') ?>
        </p>
        <a href="<?= e(url('/dashboard')) ?>" class="btn btn-agri px-4">
            <i class="bi bi-arrow-left me-1"></i> Quay lại Tổng quan
        </a>
    </div>
</div>
