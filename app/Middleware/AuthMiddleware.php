<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;
use App\Models\User;

/**
 * Kiem tra phien dang nhap va trang thai hoat dong cua tai khoan
 */
class AuthMiddleware
{
    public function handle(): void
    {
        $userId = Session::get('auth_user_id');
        if (!$userId) {
            $this->denyUnauthenticated('Vui lòng đăng nhập để tiếp tục.');
        }

        $userModel = new User();
        $freshUser = $userModel->findActiveWithRolesAndPermissions((int) $userId);

        if ($freshUser === null) {
            Session::destroy();
            $appConfig = require ROOT_PATH . '/config/app.php';
            Session::start($appConfig['session'] ?? []);
            $this->denyUnauthenticated('Tài khoản của bạn đã bị khóa hoặc không còn hoạt động.');
        }

        // Dong bo thong tin quyen moi nhat tu database
        Session::set('auth_user', $freshUser);
    }

    public function handleGuestOnly(): void
    {
        $userId = Session::get('auth_user_id');
        if ($userId) {
            $userModel = new User();
            $freshUser = $userModel->findActiveWithRolesAndPermissions((int) $userId);
            if ($freshUser !== null) {
                Session::set('auth_user', $freshUser);
                header('Location: ' . url('/dashboard'));
                exit;
            }
            Session::remove('auth_user_id');
            Session::remove('auth_user');
        }
    }

    private function denyUnauthenticated(string $message): void
    {
        if ($this->isAjaxRequest()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => $message,
                'data' => null,
                'errors' => [],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        Session::setFlash('warning', $message);
        header('Location: ' . url('/login'));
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
