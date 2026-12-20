<?php

declare(strict_types=1);

use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\CashController;
use App\Controllers\CategoryController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\DatabaseExplorerController;
use App\Controllers\DebtController;
use App\Controllers\ExpenseController;
use App\Controllers\InventoryController;
use App\Controllers\ProductController;
use App\Controllers\ProfileController;
use App\Controllers\PurchaseController;
use App\Controllers\ReportController;
use App\Controllers\ReturnController;
use App\Controllers\RoleController;
use App\Controllers\SaleController;
use App\Controllers\SettingController;
use App\Controllers\StocktakeController;
use App\Controllers\SupplierController;
use App\Controllers\TransferController;
use App\Controllers\UnitController;
use App\Controllers\UserController;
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

// Giai doan 5: POS Ban hang, Hoa don & Tra hang Khach/NCC
$router->get('/sales', [SaleController::class, 'pos'], ['auth', 'permission:sales.pos']);
$router->get('/api/sales/products', [SaleController::class, 'apiProducts'], ['auth', 'permission:sales.pos']);
$router->post('/sales', [SaleController::class, 'store'], ['auth', 'permission:sales.pos']);
$router->get('/sales/history', [SaleController::class, 'history'], ['auth', 'permission:sales.view']);
$router->get('/sales/{id}', [SaleController::class, 'show'], ['auth', 'permission:sales.view']);
$router->get('/sales/{id}/print', [SaleController::class, 'printView'], ['auth', 'permission:sales.view|sales.pos']);
$router->post('/sales/{id}/cancel', [SaleController::class, 'cancel'], ['auth', 'permission:sales.cancel']);

$router->get('/returns', [ReturnController::class, 'index'], ['auth', 'permission:returns.manage']);
$router->get('/returns/sales/create', [ReturnController::class, 'createSalesReturn'], ['auth', 'permission:returns.manage']);
$router->post('/returns/sales', [ReturnController::class, 'storeSalesReturn'], ['auth', 'permission:returns.manage']);
$router->get('/returns/sales/{id}', [ReturnController::class, 'showSalesReturn'], ['auth', 'permission:returns.manage']);
$router->get('/returns/purchases/create', [ReturnController::class, 'createPurchaseReturn'], ['auth', 'permission:returns.manage']);
$router->post('/returns/purchases', [ReturnController::class, 'storePurchaseReturn'], ['auth', 'permission:returns.manage']);
$router->get('/returns/purchases/{id}', [ReturnController::class, 'showPurchaseReturn'], ['auth', 'permission:returns.manage']);

// Giai doan 6: Cong no, Thu chi So quy, Chi phi, Chuyen kho, Kiem ke kho
$router->get('/debts', [DebtController::class, 'index'], ['auth', 'permission:debts.manage']);
$router->get('/debts/allocate/{partnerType}/{partnerId}', [DebtController::class, 'allocateForm'], ['auth', 'permission:debts.manage']);
$router->post('/debts/payments', [DebtController::class, 'storePayment'], ['auth', 'permission:debts.manage']);

$router->get('/cash', [CashController::class, 'index'], ['auth', 'permission:cash.manage']);
$router->post('/cash/vouchers', [CashController::class, 'storeVoucher'], ['auth', 'permission:cash.manage']);
$router->post('/cash/accounts', [CashController::class, 'storeAccount'], ['auth', 'permission:cash.manage']);

$router->get('/expenses', [ExpenseController::class, 'index'], ['auth', 'permission:expenses.manage']);
$router->post('/expenses', [ExpenseController::class, 'store'], ['auth', 'permission:expenses.manage']);
$router->post('/expenses/{id}/cancel', [ExpenseController::class, 'cancel'], ['auth', 'permission:expenses.manage']);
$router->post('/expenses/categories', [ExpenseController::class, 'storeCategory'], ['auth', 'permission:expenses.manage']);

$router->get('/transfers', [TransferController::class, 'index'], ['auth', 'permission:inventory.transfer']);
$router->get('/transfers/create', [TransferController::class, 'create'], ['auth', 'permission:inventory.transfer']);
$router->post('/transfers', [TransferController::class, 'store'], ['auth', 'permission:inventory.transfer']);
$router->get('/transfers/{id}', [TransferController::class, 'show'], ['auth', 'permission:inventory.transfer']);
$router->post('/transfers/{id}/confirm', [TransferController::class, 'confirm'], ['auth', 'permission:inventory.transfer']);

$router->get('/stocktakes', [StocktakeController::class, 'index'], ['auth', 'permission:inventory.stocktake']);
$router->get('/stocktakes/create', [StocktakeController::class, 'create'], ['auth', 'permission:inventory.stocktake']);
$router->post('/stocktakes', [StocktakeController::class, 'store'], ['auth', 'permission:inventory.stocktake']);
$router->get('/stocktakes/{id}', [StocktakeController::class, 'show'], ['auth', 'permission:inventory.stocktake']);
$router->post('/stocktakes/{id}/confirm', [StocktakeController::class, 'confirm'], ['auth', 'permission:inventory.stocktake']);

// Giai doan 7: Bao cao, Nhan vien, Phan quyen, Cai dat & Sao luu, Nhat ky
$router->get('/reports', [ReportController::class, 'index'], ['auth', 'permission:reports.view']);
$router->get('/reports/export', [ReportController::class, 'exportCsv'], ['auth', 'permission:reports.view']);
$router->get('/reports/print', [ReportController::class, 'printReport'], ['auth', 'permission:reports.view']);

$router->get('/users', [UserController::class, 'index'], ['auth', 'permission:users.manage']);
$router->post('/users', [UserController::class, 'store'], ['auth', 'permission:users.manage']);
$router->post('/users/{id}/update', [UserController::class, 'update'], ['auth', 'permission:users.manage']);
$router->post('/users/{id}/toggle', [UserController::class, 'toggleStatus'], ['auth', 'permission:users.manage']);

$router->get('/roles', [RoleController::class, 'index'], ['auth', 'permission:roles.manage']);
$router->post('/roles/{id}/permissions', [RoleController::class, 'updatePermissions'], ['auth', 'permission:roles.manage']);

$router->get('/settings', [SettingController::class, 'index'], ['auth', 'permission:settings.manage']);
$router->post('/settings', [SettingController::class, 'update'], ['auth', 'permission:settings.manage']);
$router->post('/settings/backup', [SettingController::class, 'backup'], ['auth', 'permission:settings.manage']);
$router->post('/settings/backups/{filename}/delete', [SettingController::class, 'deleteBackup'], ['auth', 'permission:settings.manage']);
$router->get('/settings/backups/{filename}', [SettingController::class, 'downloadBackup'], ['auth', 'permission:settings.manage']);

// Database Explorer: chi danh cho admin va su dung ket noi MySQL chi doc rieng
$router->get('/database', [DatabaseExplorerController::class, 'index'], ['auth', 'role:admin']);
$router->get('/api/database/tables', [DatabaseExplorerController::class, 'tables'], ['auth', 'role:admin']);
$router->get('/api/database/structure/{table}', [DatabaseExplorerController::class, 'structure'], ['auth', 'role:admin']);
$router->get('/api/database/browse/{table}', [DatabaseExplorerController::class, 'browse'], ['auth', 'role:admin']);
$router->get('/api/database/history', [DatabaseExplorerController::class, 'history'], ['auth', 'role:admin']);
$router->post('/api/database/query', [DatabaseExplorerController::class, 'query'], ['auth', 'role:admin']);

$router->get('/audit-logs', [AuditLogController::class, 'index'], ['auth', 'permission:audit.view']);
