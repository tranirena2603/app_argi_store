<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\AuditLogger;
use RuntimeException;

/**
 * Model Role: quan ly vai tro va ma tran quyen han RBAC
 */
class Role extends Model
{
    protected string $table = 'roles';

    public function getAllRolesWithCounts(): array
    {
        return $this->db->fetchAll(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id = r.id) AS user_count,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS perm_count
             FROM roles r
             ORDER BY r.id ASC'
        );
    }

    public function getAllPermissionsGrouped(): array
    {
        $rows = $this->db->fetchAll('SELECT * FROM permissions ORDER BY module ASC, id ASC');
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['module']][] = $row;
        }
        return $grouped;
    }

    public function getRolePermissionIds(int $roleId): array
    {
        $rows = $this->db->fetchAll('SELECT permission_id FROM role_permissions WHERE role_id = :rid', ['rid' => $roleId]);
        return array_map('intval', array_column($rows, 'permission_id'));
    }

    public function syncPermissions(int $roleId, array $permissionIds, int $userId): void
    {
        $role = $this->find($roleId);
        if ($role === null) {
            throw new RuntimeException('Không tìm thấy vai trò.');
        }

        if ($role['code'] === 'admin') {
            throw new RuntimeException('Không được phép chỉnh sửa quyền của vai trò Admin hệ thống.');
        }

        $this->db->transaction(function () use ($roleId, $permissionIds, $userId): void {
            $oldPerms = $this->getRolePermissionIds($roleId);
            $this->db->execute('DELETE FROM role_permissions WHERE role_id = :rid', ['rid' => $roleId]);

            $cleanIds = array_unique(array_filter(array_map('intval', $permissionIds), static fn(int $id): bool => $id > 0));
            foreach ($cleanIds as $pid) {
                $this->db->execute(
                    'INSERT INTO role_permissions (role_id, permission_id) VALUES (:rid, :pid)',
                    ['rid' => $roleId, 'pid' => $pid]
                );
            }

            AuditLogger::log('update_permissions', 'roles', $roleId, ['permissions' => $oldPerms], ['permissions' => array_values($cleanIds)], $userId);
        });
    }
}
