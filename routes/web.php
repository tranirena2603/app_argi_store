<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\InventoryController;
use App\Controllers\ModulePlaceholderController;
use App\Controllers\ProductController;
use App\Controllers\ProfileController;
use App\Controllers\PurchaseController;
use App\Controllers\SupplierController;
use App\Controllers\UnitController;
use App\Core\Router;

/** @var Router $router */

// Xac thuc dang nhap / dang xuat
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

// Trang chu & Dashboard
$router->get('/', [DashboardController::class, 'index'], ['auth', 'permission:dashboard.view']);
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth', 'permission:dashboard.view']);
$router->get('/api/dashboard/charts', [DashboardController::class, 'chartData'], ['auth', 'permission:dashboard.view']);

// Ho so ca nhan
$router->get('/profile', [ProfileController::class, 'index'], ['auth']);
$router->post('/profile/password', [ProfileController::class, 'updatePassword'], ['auth']);

// Giai doan 3: Danh muc, Don vi tinh, San pham, Nha cung cap, Khach hang
$router->get('/categories', [CategoryController::class, 'index'], ['auth', 'permission:categories.manage']);
$router->post('/categories', [CategoryController::class, 'store'], ['auth', 'permission:categories.manage']);
$router->post('/categories/{id}/update', [CategoryController::class, 'update'], ['auth', 'permission:categories.manage']);
$router->post('/categories/{id}/toggle', [CategoryController::class, 'toggleStatus'], ['auth', 'permission:categories.manage']);

$router->get('/units', [UnitController::class, 'index'], ['auth', 'permission:categories.manage']);
$router->post('/units', [UnitController::class, 'store'], ['auth', 'permission:categories.manage']);
$router->post('/units/{id}/update', [UnitController::class, 'update'], ['auth', 'permission:categories.manage']);
$router->post('/units/{id}/toggle', [UnitController::class, 'toggleStatus'], ['auth', 'permission:categories.manage']);

$router->get('/products', [ProductController::class, 'index'], ['auth', 'permission:products.view']);
$router->get('/products/create', [ProductController::class, 'create'], ['auth', 'permission:products.manage']);
$router->post('/products', [ProductController::class, 'store'], ['auth', 'permission:products.manage']);
$router->get('/products/{id}', [ProductController::class, 'show'], ['auth', 'permission:products.view']);
$router->get('/products/{id}/edit', [ProductController::class, 'edit'], ['auth', 'permission:products.manage']);
$router->post('/products/{id}/update', [ProductController::class, 'update'], ['auth', 'permission:products.manage']);
$router->post('/products/{id}/toggle', [ProductController::class, 'toggleStatus'], ['auth', 'permission:products.manage']);
$router->post('/products/{productId}/images/{imageId}/delete', [ProductController::class, 'deleteImage'], ['auth', 'permission:products.manage']);

$router->get('/suppliers', [SupplierController::class, 'index'], ['auth', 'permission:suppliers.view']);
$router->post('/suppliers', [SupplierController::class, 'store'], ['auth', 'permission:suppliers.manage']);
$router->get('/suppliers/{id}', [SupplierController::class, 'show'], ['auth', 'permission:suppliers.view']);
$router->post('/suppliers/{id}/update', [SupplierController::class, 'update'], ['auth', 'permission:suppliers.manage']);
$router->post('/suppliers/{id}/toggle', [SupplierController::class, 'toggleStatus'], ['auth', 'permission:suppliers.manage']);

$router->get('/customers', [CustomerController::class, 'index'], ['auth', 'permission:customers.view']);
$router->post('/customers', [CustomerController::class, 'store'], ['auth', 'permission:customers.manage']);
$router->get('/customers/{id}', [CustomerController::class, 'show'], ['auth', 'permission:customers.view']);
$router->post('/customers/{id}/update', [CustomerController::class, 'update'], ['auth', 'permission:customers.manage']);
$router->post('/customers/{id}/toggle', [CustomerController::class, 'toggleStatus'], ['auth', 'permission:customers.manage']);

// Giai doan 4: Nhap hang, Lo/HSD, Ton kho FEFO, The kho
$router->get('/purchases', [PurchaseController::class, 'index'], ['auth', 'permission:purchases.view']);
$router->get('/purchases/create', [PurchaseController::class, 'create'], ['auth', 'permission:purchases.manage']);
$router->post('/purchases', [PurchaseController::class, 'store'], ['auth', 'permission:purchases.manage']);
$router->get('/purchases/{id}', [PurchaseController::class, 'show'], ['auth', 'permission:purchases.view']);
$router->get('/purchases/{id}/print', [PurchaseController::class, 'printView'], ['auth', 'permission:purchases.view']);
$router->post('/purchases/{id}/confirm', [PurchaseController::class, 'confirm'], ['auth', 'permission:purchases.manage']);
$router->post('/purchases/{id}/cancel', [PurchaseController::class, 'cancel'], ['auth', 'permission:purchases.manage']);

$router->get('/inventory', [InventoryController::class, 'index'], ['auth', 'permission:inventory.view']);
$router->get('/inventory/transactions', [InventoryController::class, 'transactions'], ['auth', 'permission:inventory.view']);
$router->post('/inventory/adjust', [InventoryController::class, 'adjust'], ['auth', 'permission:inventory.stocktake']);
$router->get('/api/inventory/fefo-preview', [InventoryController::class, 'fefoPreview'], ['auth', 'permission:inventory.view|sales.pos']);

// Cac phan he nghiep vu Giai doan 5 - 7 (da gan san Auth + RBAC Middleware)
$futureModules = [
    ['/sales', 'sales.pos', 'Bán hàng (POS)', 'Giai đoạn 5', 'Màn hình bán hàng POS tìm nhanh/quét barcode, quy đổi đa ĐVT và tự động xuất kho FEFO.'],
    ['/returns', 'returns.manage', 'Trả hàng Khách & NCC', 'Giai đoạn 5', 'Xử lý trả hàng khách (phân loại tốt/hỏng/hết hạn) và trả hàng nhà cung cấp.'],
    ['/debts', 'debts.manage', 'Công nợ Khách hàng & NCC', 'Giai đoạn 6', 'Sổ cái công nợ và lập chứng từ thanh toán phân bổ nhiều hóa đơn/phiếu nhập.'],
    ['/cash', 'cash.manage', 'Thu chi & Sổ quỹ', 'Giai đoạn 6', 'Quản lý tài khoản tiền mặt/ngân hàng, phiếu thu/chi và sổ quỹ tổng hợp.'],
    ['/expenses', 'expenses.manage', 'Chi phí vận hành', 'Giai đoạn 6', 'Quản lý các khoản chi phí cửa hàng (mặt bằng, điện nước, vận chuyển, lương).'],
    ['/transfers', 'inventory.transfer', 'Chuyển kho nội bộ', 'Giai đoạn 6', 'Luân chuyển đích danh sản phẩm và lô hàng giữa các kho trong 1 transaction.'],
    ['/stocktakes', 'inventory.stocktake', 'Kiểm kê kho', 'Giai đoạn 6', 'Kiểm kê tồn thực tế theo lô và tự động sinh bút toán cân bằng kho.'],
    ['/reports', 'reports.view', 'Báo cáo thống kê', 'Giai đoạn 7', 'Hệ thống 10 báo cáo doanh thu, lợi nhuận, tồn kho FEFO, công nợ và xuất Excel/PDF.'],
    ['/users', 'users.manage', 'Quản lý nhân viên', 'Giai đoạn 7', 'Quản lý tài khoản nhân viên, gán cửa hàng, vai trò và trạng thái hoạt động.'],
    ['/roles', 'roles.manage', 'Phân quyền vai trò (RBAC)', 'Giai đoạn 7', 'Cấu hình ma trận quyền hạn chi tiết cho từng vai trò trong cửa hàng.'],
    ['/settings', 'settings.manage', 'Cài đặt hệ thống & Sao lưu', 'Giai đoạn 7', 'Cấu hình thông tin cửa hàng, ngưỡng cảnh báo HSD và sao lưu cơ sở dữ liệu (.sql).'],
    ['/audit-logs', 'audit.view', 'Nhật ký hoạt động', 'Giai đoạn 7', 'Tra cứu lịch sử thao tác người dùng, thay đổi dữ liệu và địa chỉ IP.'],
];

foreach ($futureModules as [$path, $permission, $title, $phase, $desc]) {
    $router->get(
        $path,
        static function () use ($title, $phase, $desc): void {
            (new ModulePlaceholderController())->show($title, $phase, $desc);
        },
        ['auth', 'permission:' . $permission]
    );
}
