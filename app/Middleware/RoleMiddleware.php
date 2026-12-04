<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;

/**
 * Kiem tra quyen RBAC (permission_code hoac role_code) tai tang Backend
 */
class RoleMiddleware
{
    public function handle(string $permissionExpression): void
    {
        $user = Session::get('auth_user');
        if (!is_array($user)) {
            $this->denyForbidden('Bạn chưa đăng nhập.');
        }

        $roles = $user['roles'] ?? [];
        if (in_array('admin', $roles, true)) {
            return;
        }

        $requiredAny = array_filter(array_map('trim', explode('|', $permissionExpression)));
        $userPermissions = $user['permissions'] ?? [];

        foreach ($requiredAny as $perm) {
            if (in_array($perm, $userPermissions, true)) {
                return;
            }
        }

        $this->denyForbidden('Bạn không có quyền truy cập hoặc thực hiện thao tác này.');
    }

    public function handleRole(string $roleExpression): void
    {
        $user = Session::get('auth_user');
        if (!is_array($user)) {
            $this->denyForbidden('Bạn chưa đăng nhập.');
        }

        $allowedRoles = array_filter(array_map('trim', explode('|', $roleExpression)));
        $userRoles = $user['roles'] ?? [];

        foreach ($allowedRoles as $role) {
            if (in_array($role, $userRoles, true)) {
                return;
            }
        }

        $this->denyForbidden('Vai trò tài khoản không được phép thực hiện thao tác này.');
    }

    private function denyForbidden(string $message): void
    {
        http_response_code(403);

        if ($this->isAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => $message,
                'data' => null,
                'errors' => [],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $view403 = VIEW_PATH . '/errors/403.php';
        if (is_file($view403)) {
            $pageTitle = '403 - Không có quyền truy cập';
            $errorMessage = $message;
            require $view403;
            exit;
        }

        echo '403 - Khong co quyen truy cap';
        exit;
    }

    private function isAjaxRequest(): bool
    {
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        return $requestedWith === 'xmlhttprequest'
            || strpos($accept, 'application/json') !== false
            || strpos($uri, '/api/') !== false;
    }
}
