<div class="mb-4">
    <h2 class="h4 fw-bold mb-1">Nhật ký Hoạt động Hệ thống (Audit Logs)</h2>
    <p class="text-muted small mb-0">Theo dõi lịch sử thao tác, thay đổi dữ liệu (trước/sau) và địa chỉ IP người dùng.</p>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/audit-logs')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($filters['q']) ?>" placeholder="Username, hành động, tên bảng, IP...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Từ ngày</label>
                <input type="date" class="form-control" name="from_date" value="<?= e($filters['from_date']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Đến ngày</label>
                <input type="date" class="form-control" name="to_date" value="<?= e($filters['to_date']) ?>">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-agri">Lọc nhật ký</button>
                <a href="<?= e(url('/audit-logs')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small">
            <thead class="table-light">
            <tr>
                <th>Thời gian</th>
                <th>Người dùng</th>
                <th>Hành động</th>
                <th>Bảng / ID</th>
                <th>Dữ liệu chi tiết</th>
                <th>IP</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($logs === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Không có nhật ký hoạt động nào.</td></tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= e(format_datetime($log['created_at'])) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($log['full_name'] ?? $log['username'] ?? 'System') ?></div>
                            <small class="text-muted">@<?= e($log['username'] ?? '-') ?></small>
                        </td>
                        <td><span class="badge bg-info-subtle text-info-emphasis"><?= e($log['action']) ?></span></td>
                        <td><code><?= e($log['table_name']) ?></code><?= $log['record_id'] ? ' #' . e((string) $log['record_id']) : '' ?></td>
                        <td style="max-width: 340px;">
                            <?php if (!empty($log['old_values'])): ?>
                                <div class="text-muted text-truncate" title="<?= e($log['old_values']) ?>">Cũ: <code><?= e($log['old_values']) ?></code></div>
                            <?php endif; ?>
                            <?php if (!empty($log['new_values'])): ?>
                                <div class="text-truncate" title="<?= e($log['new_values']) ?>">Mới: <code><?= e($log['new_values']) ?></code></div>
                            <?php endif; ?>
                        </td>
                        <td><code><?= e($log['ip_address'] ?? '-') ?></code></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
