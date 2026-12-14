<div class="mb-4">
    <h2 class="h4 fw-bold mb-1">Phân quyền Vai trò (RBAC)</h2>
    <p class="text-muted small mb-0">Cấu hình chi tiết từng quyền nghiệp vụ được phép kiểm tra tại Backend Middleware cho từng vai trò.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Danh sách Vai trò</div>
            <div class="list-group list-group-flush">
                <?php foreach ($roles as $r): ?>
                    <a href="<?= e(url('/roles?role_id=' . $r['id'])) ?>"
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= ($selectedRole && (int) $selectedRole['id'] === (int) $r['id']) ? 'active' : '' ?>">
                        <div>
                            <div class="fw-semibold"><?= e($r['name']) ?></div>
                            <small class="opacity-75"><code><?= e($r['code']) ?></code> · <?= e((string) $r['user_count']) ?> nhân viên</small>
                        </div>
                        <span class="badge bg-light text-dark"><?= e((string) $r['perm_count']) ?> quyền</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if ($selectedRole !== null): ?>
            <form method="POST" action="<?= e(url('/roles/' . $selectedRole['id'] . '/permissions')) ?>" class="card">
                <?= csrf_field() ?>
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Quyền hạn của vai trò: <strong><?= e($selectedRole['name']) ?></strong></span>
                    <?php if ($selectedRole['code'] !== 'admin'): ?>
                        <button type="submit" class="btn btn-agri btn-sm">
                            <i class="bi bi-save me-1"></i> Lưu phân quyền
                        </button>
                    <?php else: ?>
                        <span class="badge bg-success">Toàn quyền hệ thống (mặc định)</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach ($groupedPerms as $module => $perms): ?>
                            <div class="col-md-6">
                                <div class="border rounded p-2 h-100">
                                    <div class="fw-bold small text-uppercase text-success mb-2"><?= e($module) ?></div>
                                    <?php foreach ($perms as $p): ?>
                                        <div class="form-check small mb-1">
                                            <input class="form-check-input" type="checkbox"
                                                   name="permissions[]"
                                                   value="<?= e((string) $p['id']) ?>"
                                                   id="perm_<?= e((string) $p['id']) ?>"
                                                   <?= in_array((int) $p['id'], $assignedIds, true) ? 'checked' : '' ?>
                                                   <?= $selectedRole['code'] === 'admin' ? 'disabled' : '' ?>>
                                            <label class="form-check-label" for="perm_<?= e((string) $p['id']) ?>">
                                                <?= e($p['name']) ?> <code class="text-muted">(<?= e($p['code']) ?>)</code>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
