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

    public function updateLastLogin(int $userId): ?string
    {
        $this->db->execute(
            'UPDATE users
             SET last_login_at = NOW(), failed_login_attempts = 0
             WHERE id = :id AND status = \'active\'',
            ['id' => $userId]
        );

        $status = $this->db->fetchColumn(
            'SELECT status FROM users WHERE id = :id LIMIT 1',
            ['id' => $userId]
        );

        return is_string($status) ? $status : null;
    }

    /**
     * @return array{attempts:int, locked:bool}|null
     */
    public function recordFailedLogin(int $userId, int $maxAttempts): ?array
    {
        $updatedRows = $this->db->execute(
            'UPDATE users
             SET status = CASE
                    WHEN failed_login_attempts + 1 >= :max_attempts THEN \'locked\'
                    ELSE status
                 END,
                 failed_login_attempts = failed_login_attempts + 1
             WHERE id = :id AND status = \'active\'',
            [
                'max_attempts' => $maxAttempts,
                'id' => $userId,
            ]
        );

        if ($updatedRows === 0) {
            return null;
        }

        $userState = $this->db->fetchOne(
            'SELECT status, failed_login_attempts FROM users WHERE id = :id LIMIT 1',
            ['id' => $userId]
        );

        if ($userState === null) {
            return null;
        }

        return [
            'attempts' => (int) $userState['failed_login_attempts'],
            'locked' => $userState['status'] === 'locked',
        ];
    }

    public function updatePassword(int $userId, string $plainPassword): int
    {
        return $this->updateById($userId, [
            'password_hash' => Security::hashPassword($plainPassword),
        ]);
    }

    public function getAllUsersWithRoles(?string $q = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($q !== null && trim($q) !== '') {
            $kw = '%' . trim($q) . '%';
            $where[] = '(u.employee_code LIKE :q1 OR u.full_name LIKE :q2 OR u.username LIKE :q3 OR u.phone LIKE :q4)';
            $params['q1'] = $kw;
            $params['q2'] = $kw;
            $params['q3'] = $kw;
            $params['q4'] = $kw;
        }

        $users = $this->db->fetchAll(
            'SELECT u.id, u.store_id, u.employee_code, u.full_name, u.username, u.email, u.phone, u.status, u.last_login_at,
                    s.name AS store_name
             FROM users u
             INNER JOIN stores s ON s.id = u.store_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY u.id ASC',
            $params
        );

        foreach ($users as &$u) {
            $roles = $this->db->fetchAll(
                'SELECT r.id, r.code, r.name FROM roles r INNER JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = :uid',
                ['uid' => (int) $u['id']]
            );
            $u['role_ids'] = array_map('intval', array_column($roles, 'id'));
            $u['role_names'] = array_column($roles, 'name');
        }

        return $users;
    }

    public function existsUsernameOrEmail(string $username, ?string $email, ?int $ignoreId = null): ?string
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE username = :u';
        $params = ['u' => $username];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        if ((int) $this->db->fetchColumn($sql, $params) > 0) {
            return 'Tên đăng nhập đã tồn tại.';
        }

        if ($email !== null && $email !== '') {
            $sqlE = 'SELECT COUNT(*) FROM users WHERE email = :e';
            $paramsE = ['e' => $email];
            if ($ignoreId !== null) {
                $sqlE .= ' AND id <> :id';
                $paramsE['id'] = $ignoreId;
            }
            if ((int) $this->db->fetchColumn($sqlE, $paramsE) > 0) {
                return 'Email đã được sử dụng.';
            }
        }
        return null;
    }

    public function createUserWithRoles(array $data, int $roleId): int
    {
        return (int) $this->db->transaction(function () use ($data, $roleId): int {
            $userId = $this->insert($data);
            $this->db->execute('INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)', ['uid' => $userId, 'rid' => $roleId]);
            return $userId;
        });
    }

    public function updateUserAndRole(int $userId, array $data, int $roleId): void
    {
        $this->db->transaction(function () use ($userId, $data, $roleId): void {
            $this->updateById($userId, $data);
            $this->db->execute('DELETE FROM user_roles WHERE user_id = :uid', ['uid' => $userId]);
            $this->db->execute('INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)', ['uid' => $userId, 'rid' => $roleId]);
        });
    }
}
