<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\Validator;
use App\Models\User;

/**
 * Ho so ca nhan va doi mat khau nguoi dung dang nhap
 */
class ProfileController extends Controller
{
    public function index(): void
    {
        $user = auth_user();
        $this->view('profile/index', [
            'pageTitle' => 'Hồ sơ cá nhân',
            'user' => $user,
        ]);
    }

    public function updatePassword(): void
    {
        $user = auth_user();
        if ($user === null) {
            $this->redirect('/login');
        }

        $currentPassword = (string) $this->input('current_password', '');
        $newPassword = (string) $this->input('new_password', '');
        $confirmPassword = (string) $this->input('new_password_confirmation', '');

        $validator = new Validator();
        $valid = $validator->validate(
            [
                'current_password' => $currentPassword,
                'new_password' => $newPassword,
                'new_password_confirmation' => $confirmPassword,
            ],
            [
                'current_password' => 'required',
                'new_password' => 'required|min:6|max:100|confirmed',
            ],
            [
                'current_password' => 'Mật khẩu hiện tại',
                'new_password' => 'Mật khẩu mới',
            ]
        );

        if (!$valid) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/profile');
        }

        $userModel = new User();
        $userId = (int) $user['id'];
        if (!$userModel->verifyPasswordById($userId, $currentPassword)) {
            Session::setFlash('danger', 'Mật khẩu hiện tại không đúng.');
            $this->redirect('/profile');
        }

        $userModel->updatePassword($userId, $newPassword);
        AuditLogger::log('change_password', 'users', $userId, null, ['username' => $user['username']]);

        Session::setFlash('success', 'Đổi mật khẩu thành công.');
        $this->redirect('/profile');
    }
}
