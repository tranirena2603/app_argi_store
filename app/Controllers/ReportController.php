<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Report;

/**
 * Bao cao thong ke & Xuat Excel (CSV UTF-8 BOM) / In PDF
 */
class ReportController extends Controller
{
    public function index(): void
    {
        $canProfit = can('reports.profit');
        $type = (string) $this->input('type', 'revenue_daily');
        if ($type === 'profit_summary' && !$canProfit) {
            $type = 'revenue_daily';
        }

        $fromDate = (string) $this->input('from_date', date('Y-m-01'));
        $toDate = (string) $this->input('to_date', date('Y-m-d'));

        $reportData = (new Report())->getReportData($type, $fromDate, $toDate, $canProfit);

        $this->view('reports/index', [
            'pageTitle' => 'Báo cáo Thống kê',
            'type' => $type,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'canProfit' => $canProfit,
            'report' => $reportData,
        ]);
    }

    public function exportCsv(): void
    {
        $canProfit = can('reports.profit');
        $type = (string) $this->input('type', 'revenue_daily');
        if ($type === 'profit_summary' && !$canProfit) {
            http_response_code(403);
            exit('Không có quyền xuất báo cáo lợi nhuận.');
        }

        $fromDate = (string) $this->input('from_date', date('Y-m-01'));
        $toDate = (string) $this->input('to_date', date('Y-m-d'));

        $report = (new Report())->getReportData($type, $fromDate, $toDate, $canProfit);
        $filename = 'bao_cao_' . preg_replace('/[^a-z0-9_]/i', '_', $type) . '_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            // UTF-8 BOM de Excel hien thi chuan tieng Viet
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [$report['title']]);
            fputcsv($out, ['Từ ngày:', $fromDate, 'Đến ngày:', $toDate]);
            fputcsv($out, []);
            fputcsv($out, $report['columns']);
            foreach ($report['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }
        exit;
    }

    public function printReport(): void
    {
        $canProfit = can('reports.profit');
        $type = (string) $this->input('type', 'revenue_daily');
        if ($type === 'profit_summary' && !$canProfit) {
            $type = 'revenue_daily';
        }
        $fromDate = (string) $this->input('from_date', date('Y-m-01'));
        $toDate = (string) $this->input('to_date', date('Y-m-d'));

        $report = (new Report())->getReportData($type, $fromDate, $toDate, $canProfit);

        $this->view('reports/print', [
            'pageTitle' => $report['title'],
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'report' => $report,
        ], null);
    }
}
