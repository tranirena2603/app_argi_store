<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Models\Setting;
use Throwable;

/**
 * Cai dat he thong, thong tin cua hang & Sao luu co so du lieu (.sql)
 */
class SettingController extends Controller
{
    public function index(): void
    {
        $model = new Setting();
        $user = auth_user();
        $storeId = (int) ($user['store_id'] ?? 1);

        $this->view('settings/index', [
            'pageTitle' => 'Cài đặt hệ thống & Sao lưu',
            'store' => $model->getStore($storeId),
            'settings' => $model->getAllMap(),
            'backups' => $model->listBackups(),
        ]);
    }

    public function update(): void
    {
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        $storeId = (int) ($user['store_id'] ?? 1);

        $storeData = [
            'name' => trim((string) $this->input('store_name', 'AGRI STORE')),
            'phone' => trim((string) $this->input('store_phone', '')),
            'email' => trim((string) $this->input('store_email', '')),
            'address' => trim((string) $this->input('store_address', '')),
            'tax_code' => trim((string) $this->input('store_tax_code', '')),
            'invoice_footer' => trim((string) $this->input('invoice_footer', '')),
        ];

        $settingsMap = [
            'store_name' => $storeData['name'],
            'store_phone' => $storeData['phone'],
            'store_address' => $storeData['address'],
            'expiry_warning_days' => max(1, (int) $this->input('expiry_warning_days', 30)),
            'allow_sell_expired' => $this->input('allow_sell_expired') ? '1' : '0',
            'default_tax_percent' => max(0, min(100, (float) $this->input('default_tax_percent', 0))),
            'currency_symbol' => trim((string) $this->input('currency_symbol', '₫')) ?: '₫',
        ];

        try {
            (new Setting())->saveSettingsAndStore($storeId, $storeData, $settingsMap, $userId);
            AuditLogger::log('update', 'settings', $storeId, null, $settingsMap, $userId);
            Session::setFlash('success', 'Đã lưu cài đặt hệ thống thành công.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể lưu cài đặt: ' . $e->getMessage());
        }

        $this->redirect('/settings');
    }

    public function backup(): void
    {
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            $filename = (new Setting())->generateDatabaseBackup();
            AuditLogger::log('backup', 'database', null, null, ['file' => $filename], $userId);
            Session::setFlash('success', 'Đã tạo file sao lưu cơ sở dữ liệu: ' . $filename);
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Sao lưu thất bại: ' . $e->getMessage());
        }

        $this->redirect('/settings');
    }

    public function downloadBackup(string $filename): void
    {
        $safeName = basename($filename);
        if (!preg_match('/^[a-zA-Z0-9_.-]+\.sql$/', $safeName)) {
            http_response_code(400);
            exit('Tên tệp sao lưu không hợp lệ.');
        }

        $backupDir = defined('BACKUP_PATH') ? BACKUP_PATH : dirname(__DIR__, 2) . '/storage/backups';
        $fullPath = $backupDir . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($fullPath)) {
            Session::setFlash('danger', 'Không tìm thấy file sao lưu.');
            $this->redirect('/settings');
        }

        header('Content-Type: application/sql; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . (string) filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    public function deleteBackup(string $filename): void
    {
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);
        $safeName = basename($filename);

        try {
            (new Setting())->deleteBackup($safeName);
            AuditLogger::log('delete', 'database_backup', null, ['file' => $safeName], null, $userId);
            Session::setFlash('success', 'Đã xóa file sao lưu: ' . $safeName);
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể xóa file sao lưu: ' . $e->getMessage());
        }

        $this->redirect('/settings');
    }
}
