<?php

use App\Core\Session;

$appName = (string) env_val('APP_NAME', 'AGRI STORE');
$storeName = $store['name'] ?? 'Cửa hàng Vật tư Nông nghiệp AGRI STORE';
$storeAddress = $store['address'] ?? '';
$flashes = Session::pullAllFlashes();
$loginAttemptsRemaining = isset($flashes['login_attempts_remaining'])
    ? (int) $flashes['login_attempts_remaining']
    : null;
unset($flashes['login_attempts_remaining']);
$oldUsername = (string) old('username', '');
Session::clearOldInput();
$isDebug = (bool) env_val('APP_DEBUG', false);
$appCssPath = PUBLIC_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR
    . 'css' . DIRECTORY_SEPARATOR . 'app.css';
$appCssVersion = filemtime($appCssPath);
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('assets/css/app.css') . '?v=' . $appCssVersion) ?>" rel="stylesheet">
    <link href="<?= e(asset('assets/css/typography.css') . '?v=' . filemtime(PUBLIC_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'typography.css')) ?>" rel="stylesheet">
</head>

<body class="auth-page">
    <main class="auth-card row g-0">
        <aside class="col-lg-5 auth-hero">
            <div class="auth-brand">
                <div class="auth-brand-mark" aria-hidden="true">
                    <i class="bi bi-flower1"></i>
                </div>
                <div>
                    <div class="auth-brand-name">AGRI STORE</div>
                    <small>ERP · POS · Kho FEFO</small>
                </div>
            </div>

            <div class="auth-hero-copy">
                <h2>Quản lý Cửa hàng Vật tư Nông nghiệp <span>Toàn diện</span></h2>
                <p>
                    Số hóa quy trình bán hàng đa đơn vị tính, kiểm soát lô sản xuất &amp; hạn sử dụng FEFO,
                    theo dõi công nợ mùa vụ và sổ quỹ tiền mặt minh bạch.
                </p>

                <ul class="auth-features">
                    <li><i class="bi bi-shield-check" aria-hidden="true"></i><span>Xuất kho FEFO ưu tiên hàng cận hạn sử dụng</span></li>
                    <li><i class="bi bi-sliders" aria-hidden="true"></i><span>Quy đổi đa đơn vị tính (Bao / Kg, Thùng / Chai)</span></li>
                    <li><i class="bi bi-graph-up-arrow" aria-hidden="true"></i><span>Phân quyền chặt chẽ theo 5 vai trò nghiệp vụ</span></li>
                </ul>
            </div>

            <div class="auth-store">
                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                <div>
                    <div class="auth-store-name"><?= e($storeName) ?></div>
                    <?php if ($storeAddress !== ''): ?>
                    <div class="auth-store-address"><?= e($storeAddress) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

        <section class="col-lg-7 auth-content" aria-labelledby="login-title">
            <?php if ($flashes !== []): ?>
            <?php
            $alertIcons = [
                'success' => 'bi-check-circle-fill',
                'danger' => 'bi-exclamation-triangle-fill',
                'warning' => 'bi-exclamation-circle-fill',
                'info' => 'bi-info-circle-fill',
            ];
            ?>
            <div class="auth-toast-stack" aria-live="polite">
                <?php foreach ($flashes as $type => $message): ?>
                <?php $bsType = in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'info'; ?>
                <div class="alert alert-<?= e($bsType) ?> alert-dismissible fade show auth-alert" role="alert">
                    <i class="bi <?= e($alertIcons[$bsType]) ?> auth-alert-icon" aria-hidden="true"></i>
                    <span class="auth-alert-body">
                        <span class="auth-alert-message"><?= e($message) ?></span>
                        <?php if ($type === 'danger' && $loginAttemptsRemaining !== null): ?>
                        <span class="auth-attempts-remaining">
                            Số lần đăng nhập còn lại là
                            <strong class="auth-attempt-count"
                                aria-label="<?= e($loginAttemptsRemaining) ?> lần">
                                <?= e($loginAttemptsRemaining) ?>
                            </strong>
                            lần.
                        </span>
                        <?php if ($loginAttemptsRemaining === 0): ?>
                        <span class="auth-lockout-message">
                            Tài khoản đã bị khóa. Vui lòng liên hệ Quản trị viên để mở khóa.
                        </span>
                        <?php endif; ?>
                        <?php endif; ?>
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <header class="auth-heading">
                <svg class="auth-heading-leaf" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M20 3.5C12.1 3.5 5 5.6 3.9 11.7c-.6 3.2 2.2 6 5.4 5.4C15.4 16 17.5 8.9 20 3.5Z" fill="currentColor" />
                    <path d="M4.7 19.3c3.3-4.1 6.7-7.4 11-10.7" fill="none" stroke="#fff" stroke-linecap="round" stroke-width="1.4" />
                </svg>
                <h1 id="login-title">Đăng nhập hệ thống</h1>
                <p>Nhập tài khoản nhân viên để bắt đầu ca làm việc</p>
            </header>

            <form id="loginForm" method="POST" action="<?= e(url('/login')) ?>" autocomplete="off" novalidate>
                <?= csrf_field() ?>
                <div class="login-field">
                    <label for="username" class="form-label">
                        <i class="bi bi-person-fill" aria-hidden="true"></i>
                        Tên đăng nhập hoặc Email
                    </label>
                    <div class="input-group modern-input">
                        <span class="input-group-text" aria-hidden="true">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" class="form-control" id="username" name="username"
                            value="<?= e($oldUsername) ?>" placeholder="VD: admin" autocomplete="username" required autofocus>
                    </div>
                    <p class="login-validation-error" id="usernameError" role="alert" hidden>
                        Điền đầy đủ thông tin, không được để trống.
                    </p>
                </div>
                <div class="login-field">
                    <label for="password" class="form-label">
                        <i class="bi bi-lock-fill" aria-hidden="true"></i>
                        Mật khẩu
                    </label>
                    <div class="input-group modern-input">
                        <span class="input-group-text" aria-hidden="true">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" class="form-control" id="password" name="password"
                            placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                        <button class="btn password-toggle" type="button" id="togglePasswordBtn"
                            title="Hiện/Ẩn mật khẩu" aria-label="Hiện mật khẩu">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="login-validation-error" id="passwordError" role="alert" hidden>
                        Điền đầy đủ thông tin, không được để trống.
                    </p>
                </div>
                <button type="submit" class="btn btn-agri auth-submit">
                    <span><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Đăng nhập</span>
                    <i class="bi bi-chevron-right auth-submit-arrow" aria-hidden="true"></i>
                </button>
            </form>

            <?php if ($isDebug): ?>
            <section class="demo-access" aria-label="Tài khoản kiểm thử nhanh">
                <button type="button" class="demo-access-toggle" id="demoAccessToggle"
                    aria-expanded="true" aria-controls="demoAccessPanel">
                    <span class="demo-access-toggle-label">Ẩn tài khoản kiểm thử</span>
                    <i class="bi bi-chevron-down demo-access-toggle-icon" aria-hidden="true"></i>
                </button>
                <div class="demo-access-panel" id="demoAccessPanel">
                    <div class="demo-access-heading">
                        <span></span>
                        <p>Tài khoản kiểm thử nhanh (Mật khẩu: <code>password</code>):</p>
                        <span></span>
                    </div>
                    <div class="demo-access-list">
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
                        <button type="button" class="quick-login-btn" data-username="<?= e($u) ?>">
                            <i class="bi bi-person-fill" aria-hidden="true"></i>
                            <?= e($label) ?> (<?= e($u) ?>)
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>
        </section>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function() {
        const loginForm = document.getElementById('loginForm');
        const usernameInput = document.getElementById('username');
        const usernameError = document.getElementById('usernameError');
        const pwdInput = document.getElementById('password');
        const passwordError = document.getElementById('passwordError');
        const toggleBtn = document.getElementById('togglePasswordBtn');

        function clearValidationError(input, error) {
            error.hidden = true;
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
        }

        if (loginForm && usernameInput && usernameError && pwdInput && passwordError) {
            loginForm.addEventListener('submit', function(event) {
                clearValidationError(usernameInput, usernameError);
                clearValidationError(pwdInput, passwordError);

                let invalidInput = null;
                let errorMessage = null;
                if (usernameInput.value.trim() === '') {
                    invalidInput = usernameInput;
                    errorMessage = usernameError;
                } else if (pwdInput.value === '') {
                    invalidInput = pwdInput;
                    errorMessage = passwordError;
                }

                if (invalidInput && errorMessage) {
                    event.preventDefault();
                    errorMessage.hidden = false;
                    invalidInput.setAttribute('aria-invalid', 'true');
                    invalidInput.setAttribute('aria-describedby', errorMessage.id);
                    invalidInput.focus();
                }
            });

            usernameInput.addEventListener('input', function() {
                clearValidationError(usernameInput, usernameError);
            });
            pwdInput.addEventListener('input', function() {
                clearValidationError(pwdInput, passwordError);
            });
        }

        if (toggleBtn && pwdInput) {
            toggleBtn.addEventListener('click', function() {
                const isPwd = pwdInput.type === 'password';
                pwdInput.type = isPwd ? 'text' : 'password';
                toggleBtn.innerHTML = isPwd ? '<i class="bi bi-eye-slash"></i>' :
                    '<i class="bi bi-eye"></i>';
                toggleBtn.setAttribute('aria-label', isPwd ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            });
        }

        const demoAccessToggle = document.getElementById('demoAccessToggle');
        const demoAccessPanel = document.getElementById('demoAccessPanel');
        if (demoAccessToggle && demoAccessPanel) {
            demoAccessToggle.addEventListener('click', function() {
                const isExpanded = demoAccessToggle.getAttribute('aria-expanded') === 'true';
                demoAccessToggle.setAttribute('aria-expanded', String(!isExpanded));
                demoAccessPanel.hidden = isExpanded;
                demoAccessToggle.querySelector('.demo-access-toggle-label').textContent =
                    isExpanded ? 'Hiện tài khoản kiểm thử' : 'Ẩn tài khoản kiểm thử';
            });
        }

        document.querySelectorAll('.quick-login-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                usernameInput.value = btn.dataset.username || '';
                pwdInput.value = 'password';
                clearValidationError(usernameInput, usernameError);
                clearValidationError(pwdInput, passwordError);
            });
        });
    })();
    </script>
</body>

</html>