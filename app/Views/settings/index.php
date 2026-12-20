<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Cài đặt Hệ thống &amp; Sao lưu Dữ liệu</h2>
        <p class="text-muted small mb-0">Thông tin cửa hàng in hóa đơn, ngưỡng cảnh báo HSD/FEFO và sao lưu database (.sql).</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <form method="POST" action="<?= e(url('/settings')) ?>" class="card">
            <?= csrf_field() ?>
            <div class="card-header"><i class="bi bi-gear me-2 text-success"></i>Cấu hình Cửa hàng &amp; Nghiệp vụ</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tên cửa hàng</label>
                        <input type="text" class="form-control" name="store_name" value="<?= e($store['name'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã số thuế</label>
                        <input type="text" class="form-control" name="store_tax_code" value="<?= e($store['tax_code'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Số điện thoại</label>
                        <input type="text" class="form-control" name="store_phone" value="<?= e($store['phone'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" name="store_email" value="<?= e($store['email'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Địa chỉ</label>
                        <input type="text" class="form-control" name="store_address" value="<?= e($store['address'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Lời cảm ơn chân trang hóa đơn</label>
                        <textarea class="form-control" name="invoice_footer" rows="2"><?= e($store['invoice_footer'] ?? '') ?></textarea>
                    </div>
                    <hr class="my-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Cảnh báo HSD trước (ngày)</label>
                        <input type="number" min="1" class="form-control" name="expiry_warning_days" value="<?= e($settings['expiry_warning_days'] ?? '30') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Thuế VAT mặc định (%)</label>
                        <input type="number" step="0.5" min="0" max="100" class="form-control" name="default_tax_percent" value="<?= e($settings['default_tax_percent'] ?? '0') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Ký hiệu tiền tệ</label>
                        <input type="text" class="form-control" name="currency_symbol" value="<?= e($settings['currency_symbol'] ?? '₫') ?>">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="allowSellExpired" name="allow_sell_expired" value="1"
                                <?= ($settings['allow_sell_expired'] ?? '0') === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="allowSellExpired">
                                Cho phép POS bán hàng từ lô đã hết hạn sử dụng (mặc định tắt để đảm bảo an toàn)
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-agri">
                    <i class="bi bi-save me-1"></i> Lưu cài đặt
                </button>
            </div>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-database-down me-2 text-primary"></i>Sao lưu Database (.sql)</span>
                <form method="POST" action="<?= e(url('/settings/backup')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-agri">
                        <i class="bi bi-plus-circle me-1"></i> Tạo bản sao lưu ngay
                    </button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Tên file</th>
                        <th>Dung lượng</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($backups === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Chưa có bản sao lưu nào trong <code>storage/backups/</code>.</td></tr>
                    <?php else: ?>
                        <?php foreach ($backups as $bk): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($bk['name']) ?></div>
                                    <small class="text-muted"><?= e(format_datetime($bk['created_at'])) ?></small>
                                </td>
                                <td><?= e(number_format($bk['size'] / 1024, 1)) ?> KB</td>
                                <td class="text-end">
                                    <a href="<?= e(url('/settings/backups/' . urlencode($bk['name']))) ?>"
                                       class="btn btn-sm btn-outline-primary" title="Tải bản sao lưu" aria-label="Tải bản sao lưu <?= e($bk['name']) ?>">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <form method="POST" action="<?= e(url('/settings/backups/' . urlencode($bk['name']) . '/delete')) ?>"
                                          class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa bản sao lưu này? Thao tác này không thể hoàn tác.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                title="Xóa bản sao lưu" aria-label="Xóa bản sao lưu <?= e($bk['name']) ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
