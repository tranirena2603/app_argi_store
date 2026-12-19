<?php
$currentUser = auth_user();
$roleLabel = $currentUser['role_names'][0] ?? 'Nhân viên';
$fullName = $currentUser['full_name'] ?? 'Người dùng';
$storeName = $currentUser['store_name'] ?? 'AGRI STORE';
?>
<header class="app-navbar d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggleBtn"
            aria-label="Mở menu" aria-controls="appSidebar" aria-expanded="false">
            <i class="bi bi-list fs-5" aria-hidden="true"></i>
        </button>
        <div>
            <h1 class="h6 mb-0 fw-bold text-dark"><?= e($pageTitle ?? 'Tổng quan') ?></h1>
            <small class="text-muted d-none d-sm-inline">
                <i class="bi bi-shop me-1 text-success"></i><?= e($storeName) ?>
            </small>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3">
        <?php if (can('sales.pos')): ?>
            <a href="<?= e(url('/sales')) ?>"
                class="btn btn-agri btn-sm d-none d-sm-inline-flex align-items-center gap-1 px-3">
                <i class="bi bi-cart-plus"></i>
                <span>Bán hàng POS</span>
            </a>
        <?php endif; ?>

        <div class="dropdown">
            <button class="btn border btn-sm dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" type="button"
                data-bs-toggle="dropdown" aria-expanded="false">
                <span
                    class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center fw-bold"
                    style="width: 28px; height: 28px; font-size: 0.78rem;">
                    <?= e(mb_strtoupper(mb_substr($fullName, 0, 1, 'UTF-8'), 'UTF-8')) ?>
                </span>
                <span class="text-start d-none d-md-inline">
                    <span class="d-block fw-semibold lh-1" style="font-size: 0.82rem;"><?= e($fullName) ?></span>
                    <small class="text-muted" style="font-size: 0.7rem;"><?= e($roleLabel) ?></small>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-semibold small"><?= e($fullName) ?></div>
                    <div class="text-muted" style="font-size: 0.75rem;">
                        @<?= e($currentUser['username'] ?? '') ?> · <?= e($roleLabel) ?>
                    </div>
                </li>
                <li>
                    <a class="dropdown-item py-2" href="<?= e(url('/profile')) ?>">
                        <i class="bi bi-person-circle me-2 text-secondary"></i>Hồ sơ & Đổi mật khẩu
                    </a>
                </li>
                <li>
                    <hr class="dropdown-divider my-1">
                </li>
                <li>
                    <form method="POST" action="<?= e(url('/logout')) ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item py-2 text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>