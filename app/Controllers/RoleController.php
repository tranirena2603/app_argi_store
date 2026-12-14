<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Role;
use Throwable;

/**
 * Quan ly Vai tro va Phan quyen chi tiet (RBAC)
 */
class RoleController extends Controller
{
    public function index(): void
    {
        $roleModel = new Role();
        $roles = $roleModel->getAllRolesWithCounts();
        $selectedRoleId = (int) $this->input('role_id', !empty($roles) ? (int) $roles[0]['id'] : 1);
        $selectedRole = $roleModel->find($selectedRoleId) ?? ($roles[0] ?? null);
        $groupedPerms = $roleModel->getAllPermissionsGrouped();
        $assignedIds = $selectedRole !== null ? $roleModel->getRolePermissionIds((int) $selectedRole['id']) : [];

        $this->view('roles/index', [
            'pageTitle' => 'Phân quyền Vai trò (RBAC)',
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'groupedPerms' => $groupedPerms,
            'assignedIds' => $assignedIds,
        ]);
    }

    public function updatePermissions(string $id): void
    {
        $roleId = (int) $id;
        $permIds = $_POST['permissions'] ?? [];
        if (!is_array($permIds)) {
            $permIds = [];
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        try {
            (new Role())->syncPermissions($roleId, $permIds, $userId);
            Session::setFlash('success', 'Đã cập nhật ma trận phân quyền thành công.');
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể cập nhật phân quyền: ' . $e->getMessage());
        }

        $this->redirect('/roles?role_id=' . $roleId);
    }
}
