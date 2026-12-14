<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Model Report: 10 bao cao chuyen sau (Doanh thu, Loi nhuan, Ton kho FEFO, Cong no, So quy, Chi phi)
 */
class Report extends Model
{
    protected string $table = 'sales';

    public function getReportData(string $type, string $fromDate, string $toDate, bool $canProfit): array
    {
        switch ($type) {
            case 'profit_summary':
                if (!$canProfit) {
                    return ['title' => 'Không có quyền xem lợi nhuận', 'columns' => [], 'rows' => [], 'totals' => []];
                }
                $rows = $this->db->fetchAll(
                    "SELECT s.invoice_code, s.sale_date, COALESCE(c.name, 'Khách lẻ') AS customer_name,
                            s.total_amount, s.total_cost, (s.total_amount - s.total_cost) AS gross_profit
                     FROM sales s
                     LEFT JOIN customers c ON c.id = s.customer_id
                     WHERE s.status = 'completed' AND DATE(s.sale_date) BETWEEN :from_d AND :to_d
                     ORDER BY s.sale_date DESC",
                    ['from_d' => $fromDate, 'to_d' => $toDate]
                );
                return [
                    'title' => 'Báo cáo Lợi nhuận gộp theo Hóa đơn',
                    'columns' => ['Mã HĐ', 'Ngày bán', 'Khách hàng', 'Doanh thu', 'Giá vốn', 'Lợi nhuận gộp'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['invoice_code'],
                        $r['sale_date'],
                        $r['customer_name'],
                        (float) $r['total_amount'],
                        (float) $r['total_cost'],
                        (float) $r['gross_profit'],
                    ], $rows),
                    'moneyCols' => [3, 4, 5],
                ];

            case 'top_products':
                $rows = $this->db->fetchAll(
                    "SELECT p.sku, p.name, u.name AS unit_name,
                            SUM(sd.base_quantity) AS total_qty,
                            SUM(sd.line_total) AS total_revenue
                     FROM sale_details sd
                     INNER JOIN sales s ON s.id = sd.sale_id
                     INNER JOIN products p ON p.id = sd.product_id
                     INNER JOIN units u ON u.id = p.base_unit_id
                     WHERE s.status = 'completed' AND DATE(s.sale_date) BETWEEN :from_d AND :to_d
                     GROUP BY p.id, p.sku, p.name, u.name
                     ORDER BY total_revenue DESC",
                    ['from_d' => $fromDate, 'to_d' => $toDate]
                );
                return [
                    'title' => 'Báo cáo Top Sản phẩm bán chạy',
                    'columns' => ['SKU', 'Tên sản phẩm', 'ĐVT cơ bản', 'SL bán (quy đổi)', 'Doanh thu'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['sku'],
                        $r['name'],
                        $r['unit_name'],
                        (float) $r['total_qty'],
                        (float) $r['total_revenue'],
                    ], $rows),
                    'moneyCols' => [4],
                ];

            case 'purchases_supplier':
                $rows = $this->db->fetchAll(
                    "SELECT sup.code, sup.name, COUNT(pr.id) AS receipt_count,
                            COALESCE(SUM(pr.total_amount), 0) AS total_amount,
                            COALESCE(SUM(pr.paid_amount), 0) AS paid_amount,
                            COALESCE(SUM(pr.debt_amount), 0) AS debt_amount
                     FROM purchase_receipts pr
                     INNER JOIN suppliers sup ON sup.id = pr.supplier_id
                     WHERE pr.status = 'confirmed' AND DATE(pr.receipt_date) BETWEEN :from_d AND :to_d
                     GROUP BY sup.id, sup.code, sup.name
                     ORDER BY total_amount DESC",
                    ['from_d' => $fromDate, 'to_d' => $toDate]
                );
                return [
                    'title' => 'Báo cáo Nhập hàng theo Nhà cung cấp',
                    'columns' => ['Mã NCC', 'Nhà cung cấp', 'Số phiếu nhập', 'Tổng tiền nhập', 'Đã trả', 'Còn nợ'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['code'],
                        $r['name'],
                        (int) $r['receipt_count'],
                        (float) $r['total_amount'],
                        (float) $r['paid_amount'],
                        (float) $r['debt_amount'],
                    ], $rows),
                    'moneyCols' => [3, 4, 5],
                ];

            case 'stock_summary':
                $rows = $this->db->fetchAll(
                    "SELECT p.sku, p.name, w.name AS warehouse_name, u.name AS unit_name,
                            SUM(ws.quantity) AS total_qty,
                            SUM(ws.quantity * pb.cost_price) AS stock_value
                     FROM warehouse_stocks ws
                     INNER JOIN products p ON p.id = ws.product_id
                     INNER JOIN warehouses w ON w.id = ws.warehouse_id
                     INNER JOIN units u ON u.id = p.base_unit_id
                     INNER JOIN product_batches pb ON pb.id = ws.batch_id
                     WHERE ws.quantity > 0
                     GROUP BY p.id, p.sku, p.name, w.id, w.name, u.name
                     ORDER BY p.name ASC"
                );
                return [
                    'title' => 'Báo cáo Tồn kho hiện tại theo Kho',
                    'columns' => ['SKU', 'Sản phẩm', 'Kho hàng', 'ĐVT', 'Số lượng tồn', 'Giá trị tồn'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['sku'],
                        $r['name'],
                        $r['warehouse_name'],
                        $r['unit_name'],
                        (float) $r['total_qty'],
                        (float) $r['stock_value'],
                    ], $rows),
                    'moneyCols' => [5],
                ];

            case 'expiry_batches':
                $rows = $this->db->fetchAll(
                    "SELECT p.sku, p.name, w.name AS warehouse_name, pb.batch_code, pb.expiry_date,
                            ws.quantity, u.name AS unit_name, DATEDIFF(pb.expiry_date, CURDATE()) AS days_left
                     FROM warehouse_stocks ws
                     INNER JOIN product_batches pb ON pb.id = ws.batch_id
                     INNER JOIN products p ON p.id = ws.product_id
                     INNER JOIN warehouses w ON w.id = ws.warehouse_id
                     INNER JOIN units u ON u.id = p.base_unit_id
                     WHERE ws.quantity > 0 AND pb.expiry_date IS NOT NULL
                     ORDER BY pb.expiry_date ASC"
                );
                return [
                    'title' => 'Báo cáo Lô hàng & Hạn sử dụng (FEFO)',
                    'columns' => ['SKU', 'Sản phẩm', 'Kho', 'Mã lô', 'Hạn sử dụng', 'Tồn kho', 'ĐVT', 'Số ngày còn lại'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['sku'],
                        $r['name'],
                        $r['warehouse_name'],
                        $r['batch_code'],
                        $r['expiry_date'],
                        (float) $r['quantity'],
                        $r['unit_name'],
                        (int) $r['days_left'],
                    ], $rows),
                    'moneyCols' => [],
                ];

            case 'customer_debts':
                $rows = $this->db->fetchAll(
                    "SELECT code, name, phone, growing_area, credit_limit, current_debt
                     FROM customers WHERE is_active = 1 AND current_debt > 0 ORDER BY current_debt DESC"
                );
                return [
                    'title' => 'Báo cáo Công nợ phải thu Khách hàng',
                    'columns' => ['Mã KH', 'Khách hàng', 'SĐT', 'Vùng trồng', 'Hạn mức nợ', 'Dư nợ hiện tại'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['code'],
                        $r['name'],
                        $r['phone'] ?? '-',
                        $r['growing_area'] ?? '-',
                        (float) $r['credit_limit'],
                        (float) $r['current_debt'],
                    ], $rows),
                    'moneyCols' => [4, 5],
                ];

            case 'supplier_debts':
                $rows = $this->db->fetchAll(
                    "SELECT code, name, phone, contact_person, current_debt
                     FROM suppliers WHERE is_active = 1 AND current_debt > 0 ORDER BY current_debt DESC"
                );
                return [
                    'title' => 'Báo cáo Công nợ phải trả Nhà cung cấp',
                    'columns' => ['Mã NCC', 'Nhà cung cấp', 'SĐT', 'Người liên hệ', 'Dư nợ phải trả'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['code'],
                        $r['name'],
                        $r['phone'] ?? '-',
                        $r['contact_person'] ?? '-',
                        (float) $r['current_debt'],
                    ], $rows),
                    'moneyCols' => [4],
                ];

            case 'cash_flow':
                $rows = $this->db->fetchAll(
                    "SELECT ct.transaction_code, ct.transaction_date, ca.name AS account_name,
                            ct.transaction_type, ct.category, ct.payer_receiver, ct.amount, ct.balance_after
                     FROM cash_transactions ct
                     INNER JOIN cash_accounts ca ON ca.id = ct.cash_account_id
                     WHERE ct.status = 'confirmed' AND DATE(ct.transaction_date) BETWEEN :from_d AND :to_d
                     ORDER BY ct.transaction_date DESC",
                    ['from_d' => $fromDate, 'to_d' => $toDate]
                );
                return [
                    'title' => 'Báo cáo Sổ quỹ Thu Chi',
                    'columns' => ['Mã GD', 'Thời gian', 'Quỹ tiền', 'Thu/Chi', 'Nhóm', 'Đối tượng', 'Số tiền', 'Số dư sau'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['transaction_code'],
                        $r['transaction_date'],
                        $r['account_name'],
                        $r['transaction_type'] === 'in' ? 'Thu (+)' : 'Chi (-)',
                        $r['category'],
                        $r['payer_receiver'] ?? '-',
                        (float) $r['amount'],
                        (float) $r['balance_after'],
                    ], $rows),
                    'moneyCols' => [6, 7],
                ];

            case 'expenses':
                $rows = $this->db->fetchAll(
                    "SELECT e.expense_code, e.expense_date, ec.name AS cat_name, e.recipient, e.description, e.amount
                     FROM expenses e
                     INNER JOIN expense_categories ec ON ec.id = e.expense_category_id
                     WHERE e.status = 'confirmed' AND DATE(e.expense_date) BETWEEN :from_d AND :to_d
                     ORDER BY e.expense_date DESC",
                    ['from_d' => $fromDate, 'to_d' => $toDate]
                );
                return [
                    'title' => 'Báo cáo Chi phí vận hành',
                    'columns' => ['Mã CP', 'Ngày chi', 'Loại chi phí', 'Người nhận', 'Nội dung', 'Số tiền'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['expense_code'],
                        $r['expense_date'],
                        $r['cat_name'],
                        $r['recipient'] ?? '-',
                        $r['description'] ?? '-',
                        (float) $r['amount'],
                    ], $rows),
                    'moneyCols' => [5],
                ];

            case 'revenue_daily':
            default:
                $rows = $this->db->fetchAll(
                    "SELECT DATE(sale_date) AS sale_day,
                            COUNT(*) AS invoice_count,
                            SUM(total_amount) AS revenue,
                            SUM(paid_amount) AS paid,
                            SUM(debt_amount) AS debt
                     FROM sales
                     WHERE status = 'completed' AND DATE(sale_date) BETWEEN :from_d AND :to_d
                     GROUP BY DATE(sale_date)
                     ORDER BY sale_day DESC",
                    ['from_d' => $fromDate, 'to_d' => $toDate]
                );
                return [
                    'title' => 'Báo cáo Doanh thu bán hàng theo Ngày',
                    'columns' => ['Ngày', 'Số hóa đơn', 'Tổng doanh thu', 'Đã thu tiền', 'Khách ghi nợ'],
                    'rows' => array_map(static fn(array $r): array => [
                        $r['sale_day'],
                        (int) $r['invoice_count'],
                        (float) $r['revenue'],
                        (float) $r['paid'],
                        (float) $r['debt'],
                    ], $rows),
                    'moneyCols' => [2, 3, 4],
                ];
        }
    }
}
