<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Session;
use Throwable;

/**
 * Ghi nhat ky thao tac he thong vao bang audit_logs
 */
class AuditLogger
{
    public static function log(
        string $action,
        string $tableName,
        ?int $recordId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $overrideUserId = null,
        ?string $overrideUsername = null
    ): void {
        try {
            $authUser = Session::get('auth_user');
            $userId = $overrideUserId ?? (isset($authUser['id']) ? (int) $authUser['id'] : null);
            $username = $overrideUsername ?? ($authUser['username'] ?? null);

            $sql = 'INSERT INTO `audit_logs`
                (`user_id`, `username`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `ip_address`, `user_agent`)
                VALUES (:user_id, :username, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent)';

            Database::getInstance()->execute($sql, [
                'user_id' => $userId,
                'username' => $username,
                'action' => $action,
                'table_name' => $tableName,
                'record_id' => $recordId,
                'old_values' => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                'new_values' => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => Security::clientIp(),
                'user_agent' => Security::userAgent(),
            ]);
        } catch (Throwable $e) {
            Logger::warning('Khong the ghi audit_logs: ' . $e->getMessage());
        }
    }
}
