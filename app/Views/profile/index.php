<?php
$oldUsername = (string) old('username', '');
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-person-badge me-2 text-success"></i>Thông tin tài khoản
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold fs-4"
                        style="width: 58px; height: 58px;">
                        <?= e(mb_strtoupper(mb_substr($user['full_name'] ?? 'U', 0, 1, 'UTF-8'), 'UTF-8')) ?>
                    </div>
                    <div>
                        <h2 class="h5 fw-bold mb-0"><?= e($user['full_name'] ?? '') ?></h2>
                        <div class="text-muted small">@<?= e($user['username'] ?? '') ?> · Mã NV:
                            <?= e($user['employee_code'] ?? '') ?></div>
                        <span class="badge bg-success-subtle text-success mt-1">
                            <?= e(implode(', ', $user['role_names'] ?? [])) ?>
                        </span>
                    </div>
                </div>

                <dl class="row small mb-0">
                    <dt class="col-4 text-muted">Cửa hàng</dt>
                    <dd class="col-8"><?= e($user['store_name'] ?? '') ?></dd>

                    <dt class="col-4 text-muted">Email</dt>
                    <dd class="col-8"><?= e($user['email'] ?? 'Chưa cập nhật') ?></dd>

                    <dt class="col-4 text-muted">Điện thoại</dt>
                    <dd class="col-8"><?= e($user['phone'] ?? 'Chưa cập nhật') ?></dd>

                    <dt class="col-4 text-muted">Đăng nhập cuối</dt>
                    <dd class="col-8 mb-0"><?= e(format_datetime($user['last_login_at'] ?? null)) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-shield-lock me-2 text-warning"></i>Đổi mật khẩu đăng nhập
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(url('/profile/password')) ?>">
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
                                value="<?= e($oldUsername) ?>" placeholder="VD:admin" required autofocus>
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
                </form>
            </div>
        </div>
    </div>
</div>