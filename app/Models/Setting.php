<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Model Setting: doc cau hinh he thong va thong tin cua hang
 */
class Setting extends Model
{
    protected string $table = 'settings';

    public function getAllMap(): array
    {
        $rows = $this->db->fetchAll('SELECT setting_key, setting_value FROM settings');
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        return $map;
    }

    public function getValue(string $key, $default = null)
    {
        $val = $this->db->fetchColumn(
            'SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1',
            ['key' => $key]
        );

        return ($val === false || $val === null) ? $default : $val;
    }

    public function getStore(int $storeId = 1): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM stores WHERE id = :id LIMIT 1',
            ['id' => $storeId]
        );
    }

    public function saveSettingsAndStore(int $storeId, array $storeData, array $settingsMap, int $userId): void
    {
        $this->db->transaction(function () use ($storeId, $storeData, $settingsMap, $userId): void {
            $this->db->execute(
                'UPDATE stores SET name = :name, phone = :phone, email = :email, address = :address, tax_code = :tax, invoice_footer = :footer WHERE id = :id',
                [
                    'name' => $storeData['name'],
                    'phone' => $storeData['phone'],
                    'email' => $storeData['email'],
                    'address' => $storeData['address'],
                    'tax' => $storeData['tax_code'],
                    'footer' => $storeData['invoice_footer'],
                    'id' => $storeId,
                ]
            );

            foreach ($settingsMap as $key => $val) {
                $exists = (int) $this->db->fetchColumn('SELECT COUNT(*) FROM settings WHERE setting_key = :k', ['k' => $key]);
                if ($exists > 0) {
                    $this->db->execute(
                        'UPDATE settings SET setting_value = :v, updated_by = :uid WHERE setting_key = :k',
                        ['v' => (string) $val, 'uid' => $userId, 'k' => $key]
                    );
                } else {
                    $this->db->execute(
                        "INSERT INTO settings (setting_key, setting_value, setting_group, updated_by) VALUES (:k, :v, 'general', :uid)",
                        ['k' => $key, 'v' => (string) $val, 'uid' => $userId]
                    );
                }
            }
        });
    }

    public function generateDatabaseBackup(): string
    {
        $backupDir = defined('BACKUP_PATH') ? BACKUP_PATH : dirname(__DIR__, 2) . '/storage/backups';
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0775, true);
        }

        $filename = 'agri_store_backup_' . date('Ymd_His') . '.sql';
        $fullPath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        $pdo = $this->db->getPdo();
        $tables = $this->db->fetchAll('SHOW TABLES');
        $sqlOut = "-- AGRI STORE DATABASE BACKUP\n-- Generated at: " . date('Y-m-d H:i:s') . "\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $tRow) {
            $tableName = (string) array_values($tRow)[0];
            $createRow = $this->db->fetchOne("SHOW CREATE TABLE `{$tableName}`");
            $createSql = $createRow['Create Table'] ?? '';
            $sqlOut .= "DROP TABLE IF EXISTS `{$tableName}`;\n{$createSql};\n\n";

            $rows = $this->db->fetchAll("SELECT * FROM `{$tableName}`");
            if ($rows !== []) {
                $cols = array_keys($rows[0]);
                $colList = '`' . implode('`, `', $cols) . '`';
                foreach ($rows as $r) {
                    $vals = [];
                    foreach ($cols as $c) {
                        $v = $r[$c];
                        $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
                    }
                    $sqlOut .= "INSERT INTO `{$tableName}` ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
                }
                $sqlOut .= "\n";
            }
        }

        $sqlOut .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        file_put_contents($fullPath, $sqlOut);

        return $filename;
    }

    public function listBackups(): array
    {
        $backupDir = defined('BACKUP_PATH') ? BACKUP_PATH : dirname(__DIR__, 2) . '/storage/backups';
        if (!is_dir($backupDir)) {
            return [];
        }
        $files = glob($backupDir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        rsort($files);
        $list = [];
        foreach ($files as $f) {
            $list[] = [
                'name' => basename($f),
                'size' => filesize($f) ?: 0,
                'created_at' => date('Y-m-d H:i:s', filemtime($f) ?: time()),
            ];
        }
        return $list;
    }

    public function deleteBackup(string $filename): void
    {
        if (basename($filename) !== $filename || !preg_match('/^[a-zA-Z0-9_.-]+\.sql$/D', $filename)) {
            throw new \InvalidArgumentException('Tên tệp sao lưu không hợp lệ.');
        }

        $backupDir = defined('BACKUP_PATH') ? BACKUP_PATH : dirname(__DIR__, 2) . '/storage/backups';
        $fullPath = $backupDir . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($fullPath)) {
            throw new \RuntimeException('Không tìm thấy file sao lưu.');
        }
        if (!unlink($fullPath)) {
            throw new \RuntimeException('Không thể xóa file sao lưu.');
        }
    }
}
