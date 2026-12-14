<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Quản lý Nhân viên &amp; Tài khoản</h2>
        <p class="text-muted small mb-0">Tạo tài khoản nhân viên, gán vai trò phân quyền và khóa/mở khóa đăng nhập.</p>
    </div>
    <button type="button" class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#createUserModal">
        <i class="bi bi-person-plus me-1"></i> Thêm nhân viên
    </button>
</div>

<div class="card mb-4">
    <div class="card-body py-2">
        <form method="GET" action="<?= e(url('/users')) ?>" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Mã NV, họ tên, tên đăng nhập, SĐT...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri btn-sm">Tìm kiếm</button>
                <a href="<?= e(url('/users')) ?>" class="btn btn-outline-secondary btn-sm">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Mã NV</th>
                <th>Họ tên</th>
                <th>Tên đăng nhập</th>
                <th>Liên hệ</th>
                <th>Vai trò</th>
                <th>Đăng nhập cuối</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><code><?= e($u['employee_code']) ?></code></td>
                    <td class="fw-semibold"><?= e($u['full_name']) ?></td>
                    <td><code>@<?= e($u['username']) ?></code></td>
                    <td>
                        <div><?= e($u['phone'] ?? '-') ?></div>
                        <small class="text-muted"><?= e($u['email'] ?? '') ?></small>
                    </td>
                    <td><span class="badge bg-info-subtle text-info-emphasis"><?= e(implode(', ', $u['role_names'] ?? [])) ?></span></td>
                    <td><?= e(format_datetime($u['last_login_at'])) ?></td>
                    <td class="text-center">
                        <?php if ($u['status'] === 'active'): ?>
                            <span class="badge bg-success-subtle text-success">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge bg-danger-subtle text-danger">Đã khóa</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit-user"
                                data-id="<?= e((string) $u['id']) ?>"
                                data-name="<?= e($u['full_name']) ?>"
                                data-email="<?= e((string) ($u['email'] ?? '')) ?>"
                                data-phone="<?= e((string) ($u['phone'] ?? '')) ?>"
                                data-role="<?= e((string) ($u['role_ids'][0] ?? 3)) ?>"
                                data-bs-toggle="modal" data-bs-target="#editUserModal">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" action="<?= e(url('/users/' . $u['id'] . '/toggle')) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-<?= $u['status'] === 'active' ? 'warning' : 'success' ?>">
                                <i class="bi bi-<?= $u['status'] === 'active' ? 'lock' : 'unlock' ?>"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= e(url('/users')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Thêm nhân viên mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã NV</label>
                        <input type="text" class="form-control" name="employee_code" value="<?= e($suggestedCode) ?>" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tên đăng nhập <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" minlength="6" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" name="email">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Điện thoại</label>
                        <input type="text" class="form-control" name="phone">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Vai trò</label>
                        <select class="form-select" name="role_id">
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= e((string) $r['id']) ?>"><?= e($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Lưu nhân viên</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="editUserForm" action="" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Cập nhật nhân viên</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Họ và tên</label>
                    <input type="text" class="form-control" name="full_name" id="editUserName" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" name="email" id="editUserEmail">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Điện thoại</label>
                        <input type="text" class="form-control" name="phone" id="editUserPhone">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Vai trò</label>
                    <select class="form-select" name="role_id" id="editUserRole">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= e((string) $r['id']) ?>"><?= e($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Đặt lại mật khẩu mới (để trống nếu giữ nguyên)</label>
                    <input type="password" class="form-control" name="new_password" minlength="6">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-agri">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<?php
$baseUserUrl = e(url('/users'));
$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('editUserForm').action = '{$baseUserUrl}/' + btn.dataset.id + '/update';
            document.getElementById('editUserName').value = btn.dataset.name || '';
            document.getElementById('editUserEmail').value = btn.dataset.email || '';
            document.getElementById('editUserPhone').value = btn.dataset.phone || '';
            document.getElementById('editUserRole').value = btn.dataset.role || '3';
        });
    });
});
</script>
HTML;
?>
