<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Helpers\Security;

/**
 * Model User: xac thuc dang nhap, vai tro va quyen han RBAC
 */
class User extends Model
{
    protected string $table = 'users';

    public function findByLogin(string $login): ?array
    {
        $sql = 'SELECT u.*, s.name AS store_name, s.code AS store_code
                FROM users u
                INNER JOIN stores s ON s.id = u.store_id
                WHERE u.username = :username OR u.email = :email
                LIMIT 1';

        return $this->db->fetchOne($sql, [
            'username' => $login,
            'email' => $login,
        ]);
    }

    public function findActiveWithRolesAndPermissions(int $userId): ?array
    {
        $sql = "SELECT u.id, u.store_id, u.employee_code, u.full_name, u.username, u.email,
                       u.phone, u.avatar, u.status, u.last_login_at,
                       s.name AS store_name, s.code AS store_code
                FROM users u
                INNER JOIN stores s ON s.id = u.store_id
                WHERE u.id = :id AND u.status = 'active' AND s.is_active = 1
                LIMIT 1";

        $user = $this->db->fetchOne($sql, ['id' => $userId]);
        if ($user === null) {
            return null;
        }

        return $this->attachRolesAndPermissions($user);
    }

    public function attachRolesAndPermissions(array $user): array
    {
        $userId = (int) $user['id'];

        $rolesRows = $this->db->fetchAll(
            'SELECT r.id, r.code, r.name
             FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = :user_id
             ORDER BY r.id ASC',
            ['user_id' => $userId]
        );

        $roleCodes = [];
        $roleNames = [];
        foreach ($rolesRows as $row) {
            $roleCodes[] = $row['code'];
            $roleNames[] = $row['name'];
        }

        $permRows = $this->db->fetchAll(
            'SELECT DISTINCT p.code
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = :user_id
             ORDER BY p.code ASC',
            ['user_id' => $userId]
        );

        $permissionCodes = array_column($permRows, 'code');

        unset($user['password_hash']);
        $user['roles'] = $roleCodes;
        $user['role_names'] = $roleNames;
        $user['permissions'] = $permissionCodes;

        return $user;
    }

    public function verifyPasswordById(int $userId, string $plainPassword): bool
    {
        $hash = $this->db->fetchColumn(
            'SELECT password_hash FROM users WHERE id = :id LIMIT 1',
            ['id' => $userId]
        );

        if (!is_string($hash) || $hash === '') {
            return false;
        }

        return Security::verifyPassword($plainPassword, $hash);
    }

    public function updateLastLogin(int $userId): void
    {
        $this->db->execute(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id',
            ['id' => $userId]
        );
    }

    public function updatePassword(int $userId, string $plainPassword): int
    {
        return $this->updateById($userId, [
            'password_hash' => Security::hashPassword($plainPassword),
        ]);
    }
}
