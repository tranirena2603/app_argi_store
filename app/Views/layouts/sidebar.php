<?php
$menuSections = [
    [
        'title' => 'Tổng quan',
        'items' => [
            ['label' => 'Tổng quan', 'icon' => 'bi-speedometer2', 'path' => '/dashboard', 'perm' => 'dashboard.view'],
        ],
    ],
    [
        'title' => 'Danh mục & Đối tác',
        'items' => [
            ['label' => 'Sản phẩm', 'icon' => 'bi-box-seam', 'path' => '/products', 'perm' => 'products.view'],
            ['label' => 'Danh mục sản phẩm', 'icon' => 'bi-diagram-3', 'path' => '/categories', 'perm' => 'categories.manage'],
            ['label' => 'Đơn vị tính', 'icon' => 'bi-rulers', 'path' => '/units', 'perm' => 'categories.manage'],
            ['label' => 'Nhà cung cấp', 'icon' => 'bi-truck', 'path' => '/suppliers', 'perm' => 'suppliers.view'],
            ['label' => 'Khách hàng', 'icon' => 'bi-people', 'path' => '/customers', 'perm' => 'customers.view'],
        ],
    ],
    [
        'title' => 'Giao dịch & Kho FEFO',
        'items' => [
            ['label' => 'Bán hàng (POS)', 'icon' => 'bi-cart-check', 'path' => '/sales', 'perm' => 'sales.pos'],
            ['label' => 'Hóa đơn bán hàng', 'icon' => 'bi-receipt-cutoff', 'path' => '/sales/history', 'perm' => 'sales.view'],
            ['label' => 'Nhập hàng', 'icon' => 'bi-box-arrow-in-down', 'path' => '/purchases', 'perm' => 'purchases.view'],
            ['label' => 'Quản lý kho', 'icon' => 'bi-boxes', 'path' => '/inventory', 'perm' => 'inventory.view'],
            ['label' => 'Chuyển kho', 'icon' => 'bi-arrow-left-right', 'path' => '/transfers', 'perm' => 'inventory.transfer'],
            ['label' => 'Kiểm kê kho', 'icon' => 'bi-clipboard-check', 'path' => '/stocktakes', 'perm' => 'inventory.stocktake'],
            ['label' => 'Trả hàng', 'icon' => 'bi-arrow-return-left', 'path' => '/returns', 'perm' => 'returns.manage'],
        ],
    ],
    [
        'title' => 'Tài chính & Báo cáo',
        'items' => [
            ['label' => 'Công nợ', 'icon' => 'bi-journal-text', 'path' => '/debts', 'perm' => 'debts.manage'],
            ['label' => 'Thu chi sổ quỹ', 'icon' => 'bi-wallet2', 'path' => '/cash', 'perm' => 'cash.manage'],
            ['label' => 'Chi phí vận hành', 'icon' => 'bi-receipt', 'path' => '/expenses', 'perm' => 'expenses.manage'],
            ['label' => 'Báo cáo thống kê', 'icon' => 'bi-bar-chart-line', 'path' => '/reports', 'perm' => 'reports.view'],
        ],
    ],
    [
        'title' => 'Hệ thống',
        'items' => [
            ['label' => 'Quản lý nhân viên', 'icon' => 'bi-person-badge', 'path' => '/users', 'perm' => 'users.manage'],
            ['label' => 'Phân quyền vai trò', 'icon' => 'bi-shield-lock', 'path' => '/roles', 'perm' => 'roles.manage'],
            ['label' => 'Cài đặt hệ thống', 'icon' => 'bi-gear', 'path' => '/settings', 'perm' => 'settings.manage'],
            ['label' => 'Database Explorer', 'icon' => 'bi-database-gear', 'path' => '/database', 'perm' => 'database.explorer'],
            ['label' => 'Nhật ký hoạt động', 'icon' => 'bi-clock-history', 'path' => '/audit-logs', 'perm' => 'audit.view'],
        ],
    ],
];
?>
<aside class="app-sidebar" id="appSidebar">
    <a href="<?= e(url('/dashboard')) ?>" class="sidebar-brand text-decoration-none text-white">
        <div class="sidebar-brand-icon">
            <i class="bi bi-flower1"></i>
        </div>
        <div>
            <div class="fw-bold lh-sm fs-6">AGRI STORE</div>
            <small class="text-white-50">Vật tư Nông nghiệp</small>
        </div>
    </a>

    <label class="sidebar-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" id="sidebarMenuSearch" placeholder="Lọc chức năng..."
               aria-label="Lọc chức năng hệ thống" aria-controls="sidebarNav" autocomplete="off">
    </label>

    <nav class="sidebar-nav" id="sidebarNav" aria-label="Điều hướng chính">
        <?php foreach ($menuSections as $section): ?>
            <?php
            $visibleItems = array_filter($section['items'], static fn(array $item): bool => can($item['perm']));
            if ($visibleItems === []) {
                continue;
            }
            ?>
            <div class="sidebar-nav-section">
                <div class="sidebar-section-title"><?= e($section['title']) ?></div>
                <?php foreach ($visibleItems as $item): ?>
                    <a href="<?= e(url($item['path'])) ?>"
                       class="sidebar-link <?= is_active_route($item['path']) ? 'active' : '' ?>">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <div class="sidebar-empty" id="sidebarMenuEmpty" role="status" hidden>
            Không tìm thấy chức năng phù hợp.
        </div>
    </nav>
</aside>
<div class="app-main">
