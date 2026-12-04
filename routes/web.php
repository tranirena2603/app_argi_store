<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ModulePlaceholderController;
use App\Controllers\ProfileController;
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

// Cac phan he nghiep vu Giai doan 3 - 7 (da gan san Auth + RBAC Middleware)
$futureModules = [
    ['/products', 'products.view', 'Sản phẩm Vật tư Nông nghiệp', 'Giai đoạn 3', 'Quản lý danh sách sản phẩm, hoạt chất, số ĐKLH, đa đơn vị tính và lịch sử giá.'],
    ['/categories', 'categories.manage', 'Danh mục sản phẩm', 'Giai đoạn 3', 'Quản lý cây danh mục Phân bón, Thuốc BVTV, Hạt giống, Dụng cụ nông nghiệp.'],
    ['/units', 'categories.manage', 'Đơn vị tính', 'Giai đoạn 3', 'Quản lý danh mục đơn vị tính chuẩn (Kg, Bao, Chai, Gói, Lít, Thùng...).'],
    ['/suppliers', 'suppliers.view', 'Nhà cung cấp', 'Giai đoạn 3', 'Quản lý hồ sơ nhà cung cấp, nợ đầu kỳ, công nợ hiện tại và lịch sử nhập hàng.'],
    ['/customers', 'customers.view', 'Khách hàng', 'Giai đoạn 3', 'Quản lý khách lẻ, nông dân, đại lý, HTX, vùng trồng, cây trồng và hạn mức nợ.'],
    ['/purchases', 'purchases.view', 'Nhập hàng', 'Giai đoạn 4', 'Lập phiếu nhập hàng nhiều dòng, quy đổi ĐVT, tạo lô sản xuất và hạn sử dụng.'],
    ['/inventory', 'inventory.view', 'Quản lý kho & Lô HSD (FEFO)', 'Giai đoạn 4', 'Theo dõi tồn kho theo kho/lô, sổ cái biến động kho và cảnh báo cận hạn sử dụng.'],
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
