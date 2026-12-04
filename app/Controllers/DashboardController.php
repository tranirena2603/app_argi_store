<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Dashboard;
use App\Models\Setting;

/**
 * Trang tong quan Dashboard & API du lieu bieu do
 */
class DashboardController extends Controller
{
    public function index(): void
    {
        $settingModel = new Setting();
        $settings = $settingModel->getAllMap();
        $warningDays = (int) ($settings['expiry_warning_days'] ?? env_val('EXPIRY_WARNING_DAYS', 30));
        if ($warningDays <= 0) {
            $warningDays = 30;
        }

        $dashboard = new Dashboard();
        $kpi = $dashboard->getKpiSummary($warningDays);

        $canViewProfit = can('reports.profit');
        if (!$canViewProfit) {
            unset($kpi['today_profit'], $kpi['month_profit']);
        }

        $revenueChart = $dashboard->getRevenueChart(7);
        if (!$canViewProfit) {
            unset($revenueChart['profits']);
        }

        $categoryInventory = $dashboard->getInventoryByCategory();
        $lowStockProducts = $dashboard->getLowStockProducts(6);
        $expiryBatches = $dashboard->getExpiryAlertBatches($warningDays, 8);
        $topProducts = $dashboard->getTopSellingProducts(5);
        $recentSales = $dashboard->getRecentSales(6);
        $recentStockTx = $dashboard->getRecentStockTransactions(6);

        $this->view('dashboard/index', [
            'pageTitle' => 'Tổng quan hệ thống',
            'warningDays' => $warningDays,
            'kpi' => $kpi,
            'canViewProfit' => $canViewProfit,
            'revenueChart' => $revenueChart,
            'categoryInventory' => $categoryInventory,
            'lowStockProducts' => $lowStockProducts,
            'expiryBatches' => $expiryBatches,
            'topProducts' => $topProducts,
            'recentSales' => $recentSales,
            'recentStockTx' => $recentStockTx,
        ]);
    }

    public function chartData(): void
    {
        $days = (int) $this->input('days', 7);
        $dashboard = new Dashboard();
        $chart = $dashboard->getRevenueChart($days);

        if (!can('reports.profit')) {
            unset($chart['profits']);
        }

        $this->jsonSuccess('Tải dữ liệu biểu đồ thành công', $chart);
    }
}
