<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AuditLog;

/**
 * Tra cuu Nhat ky hoat dong he thong (Audit Logs)
 */
class AuditLogController extends Controller
{
    public function index(): void
    {
        $filters = [
            'q' => trim((string) $this->input('q', '')),
            'from_date' => (string) $this->input('from_date', ''),
            'to_date' => (string) $this->input('to_date', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $result = (new AuditLog())->paginate($filters, $page, 25);

        $this->view('audit_logs/index', [
            'pageTitle' => 'Nhật ký hoạt động',
            'logs' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
        ]);
    }
}
