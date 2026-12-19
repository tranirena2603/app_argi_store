<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use App\Helpers\Security;
use App\Helpers\Validator;
use App\Models\Role;
use App\Models\User;

/**
 * Quan ly Nhan vien va Tai khoan he thong
 */
class UserController extends Controller
{
    public function index(): void
    {
        $q = trim((string) $this->input('q', ''));
        $userModel = new User();
        $users = $userModel->getAllUsersWithRoles($q);
        $roles = (new Role())->getAllRolesWithCounts();
        $suggestedCode = CodeGenerator::nextSequential('users', 'employee_code', 'NV', 3);

        $this->view('users/index', [
            'pageTitle' => 'Quản lý Nhân viên',
            'users' => $users,
            'roles' => $roles,
            'q' => $q,
            'suggestedCode' => $suggestedCode,
        ]);
    }

    public function store(): void
    {
        $username = trim((string) $this->input('username', ''));
        $fullName = trim((string) $this->input('full_name', ''));
        $email = trim((string) $this->input('email', ''));
        $password = (string) $this->input('password', '');
        $roleId = (int) $this->input('role_id', 0);
        $empCode = strtoupper(trim((string) $this->input('employee_code', '')));
        if ($empCode === '') {
            $empCode = CodeGenerator::nextSequential('users', 'employee_code', 'NV', 3);
        }

        $validator = new Validator();
        if (!$validator->validate(
            ['username' => $username, 'full_name' => $fullName, 'email' => $email, 'password' => $password],
            ['username' => 'required|min:3|max:60', 'full_name' => 'required|max:120', 'email' => 'nullable|email|max:120', 'password' => 'required|min:6'],
            ['username' => 'Tên đăng nhập', 'full_name' => 'Họ tên', 'email' => 'Email', 'password' => 'Mật khẩu']
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/users');
        }

        $userModel = new User();
        $dup = $userModel->existsUsernameOrEmail($username, $email !== '' ? $email : null);
        if ($dup !== null) {
            Session::setFlash('danger', $dup);
            $this->redirect('/users');
        }

        $authUser = auth_user();
        $newId = $userModel->createUserWithRoles([
            'store_id' => (int) ($authUser['store_id'] ?? 1),
            'employee_code' => $empCode,
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email !== '' ? $email : null,
            'phone' => trim((string) $this->input('phone', '')) ?: null,
            'password_hash' => Security::hashPassword($password),
            'status' => 'active',
        ], $roleId > 0 ? $roleId : 3);

        AuditLogger::log('create', 'users', $newId, null, ['username' => $username, 'full_name' => $fullName]);
        Session::setFlash('success', 'Đã thêm nhân viên mới thành công.');
        $this->redirect('/users');
    }

    public function update(string $id): void
    {
        $userId = (int) $id;
        $userModel = new User();
        $existing = $userModel->find($userId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy nhân viên.');
            $this->redirect('/users');
        }

        $fullName = trim((string) $this->input('full_name', ''));
        $email = trim((string) $this->input('email', ''));
        $phone = trim((string) $this->input('phone', ''));
        $roleId = (int) $this->input('role_id', 0);
        $newPassword = (string) $this->input('new_password', '');

        $dup = $userModel->existsUsernameOrEmail($existing['username'], $email !== '' ? $email : null, $userId);
        if ($dup !== null) {
            Session::setFlash('danger', $dup);
            $this->redirect('/users');
        }

        $data = [
            'full_name' => $fullName !== '' ? $fullName : $existing['full_name'],
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
        ];
        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                Session::setFlash('danger', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
                $this->redirect('/users');
            }
            $data['password_hash'] = Security::hashPassword($newPassword);
        }

        $userModel->updateUserAndRole($userId, $data, $roleId > 0 ? $roleId : 3);
        AuditLogger::log('update', 'users', $userId, ['full_name' => $existing['full_name']], ['full_name' => $data['full_name'], 'role_id' => $roleId]);

        Session::setFlash('success', 'Đã cập nhật thông tin nhân viên.');
        $this->redirect('/users');
    }

    public function toggleStatus(string $id): void
    {
        $userId = (int) $id;
        $current = auth_user();
        if ($current && (int) $current['id'] === $userId) {
            Session::setFlash('warning', 'Không thể tự khóa tài khoản đang đăng nhập.');
            $this->redirect('/users');
        }

        $userModel = new User();
        $existing = $userModel->find($userId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy nhân viên.');
            $this->redirect('/users');
        }

        $newStatus = $existing['status'] === 'active' ? 'locked' : 'active';
        $statusData = ['status' => $newStatus];
        if ($newStatus === 'active') {
            $statusData['failed_login_attempts'] = 0;
        }
        $userModel->updateById($userId, $statusData);
        AuditLogger::log('toggle_status', 'users', $userId, ['status' => $existing['status']], ['status' => $newStatus]);

        Session::setFlash('success', $newStatus === 'active' ? 'Đã mở khóa tài khoản nhân viên.' : 'Đã khóa tài khoản nhân viên.');
        $this->redirect('/users');
    }
}
