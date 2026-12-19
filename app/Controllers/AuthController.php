<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\Security;
use App\Helpers\Validator;
use App\Models\Setting;
use App\Models\User;

/**
 * Xu ly dang nhap va dang xuat he thong
 */
class AuthController extends Controller
{
    private const MAX_FAILED_LOGIN_ATTEMPTS = 10;

    public function showLogin(): void
    {
        $settingModel = new Setting();
        $store = $settingModel->getStore(1);

        $this->view('auth/login', [
            'pageTitle' => 'Đăng nhập hệ thống',
            'store' => $store,
        ], null);
    }

    public function login(): void
    {
        $username = trim((string) $this->input('username', ''));
        $password = (string) $this->input('password', '');

        Session::setOldInput(['username' => $username]);

        $validator = new Validator();
        $valid = $validator->validate(
            ['username' => $username, 'password' => $password],
            ['username' => 'required|min:2|max:120', 'password' => 'required'],
            ['username' => 'Tên đăng nhập / Email', 'password' => 'Mật khẩu']
        );

        if (!$valid) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/login');
        }

        $userModel = new User();
        $user = $userModel->findByLogin($username);

        if ($user === null || !Security::verifyPassword($password, (string) $user['password_hash'])) {
            AuditLogger::log('login_failed', 'users', $user !== null ? (int) $user['id'] : null, null, ['username' => $username], null, $username);
            $failedLogin = $user !== null
                ? $userModel->recordFailedLogin((int) $user['id'], self::MAX_FAILED_LOGIN_ATTEMPTS)
                : null;
            $isLocked = $failedLogin !== null && $failedLogin['locked'];

            if ($isLocked && $user !== null) {
                AuditLogger::log(
                    'lock_account',
                    'users',
                    (int) $user['id'],
                    ['status' => 'active'],
                    [
                        'status' => 'locked',
                        'failed_login_attempts' => $failedLogin['attempts'],
                        'reason' => self::MAX_FAILED_LOGIN_ATTEMPTS . ' failed login attempts',
                    ],
                    null,
                    $username
                );
            }

            if ($failedLogin !== null) {
                $remainingAttempts = max(
                    0,
                    self::MAX_FAILED_LOGIN_ATTEMPTS - $failedLogin['attempts']
                );
                Session::setFlash('login_attempts_remaining', (string) $remainingAttempts);
            }

            Session::setFlash('danger', 'Tên đăng nhập hoặc tài khoản không chính xác.');
            $this->redirect('/login');
        }

        if ($user['status'] === 'locked') {
            Session::setFlash('danger', 'Tài khoản của bạn đang bị khóa. Vui lòng liên hệ Quản trị viên.');
            $this->redirect('/login');
        }

        if ($user['status'] !== 'active') {
            Session::setFlash('danger', 'Tài khoản của bạn hiện đang ngừng hoạt động.');
            $this->redirect('/login');
        }

        $authUser = $userModel->attachRolesAndPermissions($user);
        $loginStatus = $userModel->updateLastLogin((int) $authUser['id']);
        if ($loginStatus !== 'active') {
            Session::setFlash(
                'danger',
                $loginStatus === 'locked'
                    ? 'Tài khoản của bạn đang bị khóa. Vui lòng liên hệ Quản trị viên.'
                    : 'Tài khoản của bạn hiện đang ngừng hoạt động.'
            );
            $this->redirect('/login');
        }

        Session::clearOldInput();
        Session::regenerate();
        Security::regenerateCsrfToken();

        Session::set('auth_user_id', (int) $authUser['id']);
        Session::set('auth_user', $authUser);

        AuditLogger::log('login', 'users', (int) $authUser['id'], null, ['username' => $authUser['username']]);

        Session::setFlash('success', 'Xin chào ' . $authUser['full_name'] . '! Chào mừng bạn đến với AGRI STORE.');
        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        $user = auth_user();
        if ($user !== null) {
            AuditLogger::log('logout', 'users', (int) $user['id'], null, ['username' => $user['username']]);
        }

        Session::destroy();

        $appConfig = require ROOT_PATH . '/config/app.php';
        Session::start($appConfig['session'] ?? []);
        Session::setFlash('success', 'Bạn đã đăng xuất khỏi hệ thống an toàn.');
        $this->redirect('/login');
    }
}
