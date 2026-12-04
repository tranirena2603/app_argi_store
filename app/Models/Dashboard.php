<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Model Dashboard: tong hop KPI doanh thu, ton kho, cong no, quy tien, canh bao HSD/ton toi thieu
 */
class Dashboard extends Model
{
    protected string $table = 'sales';

    public function getKpiSummary(int $expiryWarningDays = 30): array
    {
        $todaySales = $this->db->fetchOne(
            "SELECT COUNT(*) AS invoice_count,
                    COALESCE(SUM(total_amount), 0) AS revenue,
                    COALESCE(SUM(total_cost), 0) AS cost
             FROM sales
             WHERE status = 'completed' AND DATE(sale_date) = CURDATE()"
        ) ?? [];

        $monthSales = $this->db->fetchOne(
            "SELECT COUNT(*) AS invoice_count,
                    COALESCE(SUM(total_amount), 0) AS revenue,
                    COALESCE(SUM(total_cost), 0) AS cost
             FROM sales
             WHERE status = 'completed'
               AND YEAR(sale_date) = YEAR(CURDATE())
               AND MONTH(sale_date) = MONTH(CURDATE())"
        ) ?? [];

        $inventorySummary = $this->db->fetchOne(
            "SELECT COALESCE(SUM(ws.quantity * pb.cost_price), 0) AS stock_value,
                    COALESCE(SUM(ws.quantity), 0) AS total_units
             FROM warehouse_stocks ws
             INNER JOIN product_batches pb ON pb.id = ws.batch_id
             INNER JOIN products p ON p.id = ws.product_id
             WHERE p.status = 'active' AND ws.quantity > 0"
        ) ?? [];

        $activeProductsCount = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM products WHERE status = 'active'"
        );

        $receivableDebt = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(current_debt), 0) FROM customers WHERE is_active = 1 AND current_debt > 0"
        );

        $payableDebt = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(current_debt), 0) FROM suppliers WHERE is_active = 1 AND current_debt > 0"
        );

        $cashBalance = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(current_balance), 0) FROM cash_accounts WHERE is_active = 1"
        );

        $cashFlowToday = $this->db->fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN transaction_type = 'in' THEN amount ELSE 0 END), 0) AS total_in,
                COALESCE(SUM(CASE WHEN transaction_type = 'out' THEN amount ELSE 0 END), 0) AS total_out
             FROM cash_transactions
             WHERE status = 'confirmed' AND DATE(transaction_date) = CURDATE()"
        ) ?? [];

        $lowStockCount = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM (
                SELECT p.id, p.min_stock_level, COALESCE(SUM(ws.quantity), 0) AS total_qty
                FROM products p
                LEFT JOIN warehouse_stocks ws ON ws.product_id = p.id
                WHERE p.status = 'active' AND p.min_stock_level > 0
                GROUP BY p.id, p.min_stock_level
                HAVING total_qty <= p.min_stock_level
             ) t"
        );

        $expiringCount = (int) $this->db->fetchColumn(
            "SELECT COUNT(*)
             FROM warehouse_stocks ws
             INNER JOIN product_batches pb ON pb.id = ws.batch_id
             WHERE ws.quantity > 0
               AND pb.expiry_date IS NOT NULL
               AND pb.expiry_date >= CURDATE()
               AND pb.expiry_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)",
            ['days' => $expiryWarningDays]
        );

        $expiredCount = (int) $this->db->fetchColumn(
            "SELECT COUNT(*)
             FROM warehouse_stocks ws
             INNER JOIN product_batches pb ON pb.id = ws.batch_id
             WHERE ws.quantity > 0
               AND pb.expiry_date IS NOT NULL
               AND pb.expiry_date < CURDATE()"
        );

        $todayRevenue = (float) ($todaySales['revenue'] ?? 0);
        $todayCost = (float) ($todaySales['cost'] ?? 0);
        $monthRevenue = (float) ($monthSales['revenue'] ?? 0);
        $monthCost = (float) ($monthSales['cost'] ?? 0);

        return [
            'today_invoices' => (int) ($todaySales['invoice_count'] ?? 0),
            'today_revenue' => $todayRevenue,
            'today_profit' => $todayRevenue - $todayCost,
            'month_invoices' => (int) ($monthSales['invoice_count'] ?? 0),
            'month_revenue' => $monthRevenue,
            'month_profit' => $monthRevenue - $monthCost,
            'stock_value' => (float) ($inventorySummary['stock_value'] ?? 0),
            'active_products' => $activeProductsCount,
            'receivable_debt' => $receivableDebt,
            'payable_debt' => $payableDebt,
            'cash_balance' => $cashBalance,
            'today_cash_in' => (float) ($cashFlowToday['total_in'] ?? 0),
            'today_cash_out' => (float) ($cashFlowToday['total_out'] ?? 0),
            'low_stock_count' => $lowStockCount,
            'expiring_count' => $expiringCount,
            'expired_count' => $expiredCount,
        ];
    }

    public function getRevenueChart(int $days = 7): array
    {
        $days = in_array($days, [7, 14, 30], true) ? $days : 7;

        $rows = $this->db->fetchAll(
            "SELECT DATE(sale_date) AS sale_day,
                    COALESCE(SUM(total_amount), 0) AS revenue,
                    COALESCE(SUM(total_cost), 0) AS cost
             FROM sales
             WHERE status = 'completed'
               AND sale_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(sale_date)
             ORDER BY sale_day ASC",
            ['days' => $days - 1]
        );

        $byDate = [];
        foreach ($rows as $row) {
            $byDate[$row['sale_day']] = [
                'revenue' => (float) $row['revenue'],
                'cost' => (float) $row['cost'],
            ];
        }

        $labels = [];
        $revenues = [];
        $profits = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $dateKey = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('d/m', strtotime($dateKey));
            $rev = $byDate[$dateKey]['revenue'] ?? 0.0;
            $cost = $byDate[$dateKey]['cost'] ?? 0.0;
            $revenues[] = $rev;
            $profits[] = $rev - $cost;
        }

        return [
            'labels' => $labels,
            'revenues' => $revenues,
            'profits' => $profits,
        ];
    }

    public function getInventoryByCategory(): array
    {
        return $this->db->fetchAll(
            "SELECT COALESCE(parent.name, cat.name) AS category_name,
                    COALESCE(SUM(ws.quantity * pb.cost_price), 0) AS stock_value
             FROM warehouse_stocks ws
             INNER JOIN products p ON p.id = ws.product_id
             INNER JOIN product_categories cat ON cat.id = p.category_id
             LEFT JOIN product_categories parent ON parent.id = cat.parent_id
             INNER JOIN product_batches pb ON pb.id = ws.batch_id
             WHERE ws.quantity > 0 AND p.status = 'active'
             GROUP BY COALESCE(parent.name, cat.name)
             ORDER BY stock_value DESC"
        );
    }

    public function getLowStockProducts(int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        return $this->db->fetchAll(
    "SELECT p.id, p.sku, p.name, p.min_stock_level, u.name AS unit_name,
            COALESCE(SUM(ws.quantity), 0) AS current_stock
     FROM products p
     INNER JOIN units u ON u.id = p.base_unit_id
     LEFT JOIN warehouse_stocks ws ON ws.product_id = p.id
     WHERE p.status = 'active' AND p.min_stock_level > 0
     GROUP BY p.id, p.sku, p.name, p.min_stock_level, u.name
     HAVING COALESCE(SUM(ws.quantity), 0) <= p.min_stock_level
     ORDER BY (COALESCE(SUM(ws.quantity), 0) - p.min_stock_level) ASC
     LIMIT {$limit}"
);
    }

    public function getExpiryAlertBatches(int $warningDays = 30, int $limit = 8): array
    {
        $limit = max(1, min(20, $limit));
        return $this->db->fetchAll(
            "SELECT p.sku, p.name AS product_name, u.name AS unit_name,
                    w.name AS warehouse_name, pb.batch_code, pb.expiry_date,
                    ws.quantity,
                    DATEDIFF(pb.expiry_date, CURDATE()) AS days_left
             FROM warehouse_stocks ws
             INNER JOIN product_batches pb ON pb.id = ws.batch_id
             INNER JOIN products p ON p.id = ws.product_id
             INNER JOIN units u ON u.id = p.base_unit_id
             INNER JOIN warehouses w ON w.id = ws.warehouse_id
             WHERE ws.quantity > 0
               AND pb.expiry_date IS NOT NULL
               AND pb.expiry_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
             ORDER BY pb.expiry_date ASC
             LIMIT {$limit}",
            ['days' => $warningDays]
        );
    }

    public function getTopSellingProducts(int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        return $this->db->fetchAll(
            "SELECT p.sku, p.name, u.name AS unit_name,
                    COALESCE(SUM(sd.base_quantity), 0) AS total_base_qty,
                    COALESCE(SUM(sd.line_total), 0) AS total_revenue
             FROM sale_details sd
             INNER JOIN sales s ON s.id = sd.sale_id
             INNER JOIN products p ON p.id = sd.product_id
             INNER JOIN units u ON u.id = p.base_unit_id
             WHERE s.status = 'completed'
               AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY p.id, p.sku, p.name, u.name
             ORDER BY total_revenue DESC
             LIMIT {$limit}"
        );
    }

    public function getRecentSales(int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        return $this->db->fetchAll(
            "SELECT s.id, s.invoice_code, s.sale_date, s.total_amount, s.paid_amount,
                    s.debt_amount, s.payment_status, s.status,
                    COALESCE(c.name, 'Khách lẻ') AS customer_name,
                    u.full_name AS staff_name
             FROM sales s
             LEFT JOIN customers c ON c.id = s.customer_id
             INNER JOIN users u ON u.id = s.created_by
             ORDER BY s.sale_date DESC, s.id DESC
             LIMIT {$limit}"
        );
    }

    public function getRecentStockTransactions(int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        return $this->db->fetchAll(
            "SELECT st.transaction_code, st.transaction_type, st.reference_code,
                    st.quantity_change, st.quantity_after, st.created_at,
                    p.name AS product_name, un.name AS unit_name,
                    pb.batch_code, w.name AS warehouse_name
             FROM stock_transactions st
             INNER JOIN products p ON p.id = st.product_id
             INNER JOIN units un ON un.id = p.base_unit_id
             INNER JOIN product_batches pb ON pb.id = st.batch_id
             INNER JOIN warehouses w ON w.id = st.warehouse_id
             ORDER BY st.created_at DESC, st.id DESC
             LIMIT {$limit}"
        );
    }
}
