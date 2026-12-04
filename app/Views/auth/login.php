<?php

use App\Core\Session;

$appName = (string) env_val('APP_NAME', 'AGRI STORE');
$storeName = $store['name'] ?? 'Cửa hàng Vật tư Nông nghiệp AGRI STORE';
$storeAddress = $store['address'] ?? '';
$flashes = Session::pullAllFlashes();
$oldUsername = (string) old('username', '');
Session::clearOldInput();
$isDebug = (bool) env_val('APP_DEBUG', false);
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>Đăng nhập | <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('assets/css/app.css')) ?>" rel="stylesheet">
</head>

<body class="auth-page">

    <div class="auth-card bg-white row g-0">
        <div class="col-lg-5 auth-hero p-4 p-md-5 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="rounded-3 bg-white bg-opacity-25 d-flex align-items-center justify-content-center"
                        style="width: 48px; height: 48px;">
                        <i class="bi bi-flower1 fs-3 text-white"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4 lh-1">AGRI STORE</div>
                        <small class="text-white-50">ERP · POS · Kho FEFO</small>
                    </div>
                </div>

                <h2 class="h4 fw-bold mb-3">Quản lý Cửa hàng Vật tư Nông nghiệp Toàn diện</h2>
                <p class="text-white-50 small mb-4">
                    Số hóa quy trình bán hàng đa đơn vị tính, kiểm soát lô sản xuất &amp; hạn sử dụng FEFO,
                    theo dõi công nợ mùa vụ và sổ quỹ tiền mặt minh bạch.
                </p>

                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill text-warning"></i>
                        <span>Xuất kho FEFO ưu tiên hàng cận hạn sử dụng</span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill text-warning"></i>
                        <span>Quy đổi đa đơn vị tính (Bao / Kg, Thùng / Chai)</span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill text-warning"></i>
                        <span>Phân quyền chặt chẽ theo 5 vai trò nghiệp vụ</span>
                    </li>
                </ul>
            </div>

            <div class="pt-4 mt-4 border-top border-white border-opacity-25 small text-white-50">
                <div class="fw-semibold text-white"><?= e($storeName) ?></div>
                <?php if ($storeAddress !== ''): ?>
                    <div><i class="bi bi-geo-alt me-1"></i><?= e($storeAddress) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-7 p-4 p-md-5 d-flex flex-column justify-content-center">
            <div class="mb-4">
                <h1 class="h4 fw-bold text-dark mb-1">Đăng nhập hệ thống</h1>
                <p class="text-muted small mb-0">Nhập tài khoản nhân viên để bắt đầu ca làm việc</p>
            </div>

            <?php foreach ($flashes as $type => $message): ?>
                <?php $bsType = in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'info'; ?>
                <div class="alert alert-<?= e($bsType) ?> alert-dismissible fade show py-2 small" role="alert">
                    <?= e($message) ?>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            <?php endforeach; ?>

            <form method="POST" action="<?= e(url('/login')) ?>" autocomplete="off">
                <?= csrf_field() ?>

                <div class="mb-4 login-field">
                    <label for="username" class="form-label fw-semibold">
                        Tên đăng nhập hoặc Email
                    </label>

                    <div class="input-group modern-input">
                        <span class="input-group-text">
                            <i class="bi bi-person"></i>
                        </span>

                        <input type="text" class="form-control" id="username" name="username"
                            value="<?= e($oldUsername) ?>" placeholder="admin" required autofocus>
                    </div>
                </div>

                <div class="mb-4 login-field">
                    <label for="password" class="form-label fw-semibold">
                        Mật khẩu
                    </label>

                    <div class="input-group modern-input">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>

                        <input type="password" class="form-control" id="password" name="password"
                            placeholder="Nhập mật khẩu" required>

                        <button class="btn password-toggle" type="button" id="togglePasswordBtn"
                            title="Hiện/Ẩn mật khẩu">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-agri w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
                </button>
            </form>

            <?php if ($isDebug): ?>
                <div class="mt-4 pt-3 border-top">
                    <div class="small text-muted fw-semibold mb-2">
                        <i class="bi bi-info-circle me-1 text-success"></i>Tài khoản kiểm thử nhanh (Mật khẩu:
                        <code>password</code>):
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php
                        $demoUsers = [
                            ['admin', 'Admin'],
                            ['quanly', 'Quản lý'],
                            ['banhang', 'Bán hàng'],
                            ['thukho', 'Thủ kho'],
                            ['ketoan', 'Kế toán'],
                        ];
                        foreach ($demoUsers as [$u, $label]):
                        ?>
                            <button type="button" class="btn btn-outline-success btn-sm quick-login-btn"
                                data-username="<?= e($u) ?>">
                                <?= e($label) ?> (<?= e($u) ?>)
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            const pwdInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            if (toggleBtn && pwdInput) {
                toggleBtn.addEventListener('click', function() {
                    const isPwd = pwdInput.type === 'password';
                    pwdInput.type = isPwd ? 'text' : 'password';
                    toggleBtn.innerHTML = isPwd ? '<i class="bi bi-eye-slash"></i>' :
                        '<i class="bi bi-eye"></i>';
                });
            }

            document.querySelectorAll('.quick-login-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    document.getElementById('username').value = btn.dataset.username || '';
                    document.getElementById('password').value = 'password';
                });
            });
        })();
    </script>
</body>

</html>