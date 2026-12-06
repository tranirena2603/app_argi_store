<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h2 class="h4 fw-bold mb-0"><?= e($product['name']) ?></h2>
            <?php if ($product['status'] === 'active'): ?>
                <span class="badge bg-success-subtle text-success">Đang kinh doanh</span>
            <?php else: ?>
                <span class="badge bg-secondary-subtle text-secondary">Ngừng kinh doanh</span>
            <?php endif; ?>
        </div>
        <small class="text-muted">SKU: <code><?= e($product['sku']) ?></code> · Danh mục: <?= e($product['category_name']) ?></small>
    </div>
    <div class="d-flex gap-2">
        <?php if (can('products.manage')): ?>
            <a href="<?= e(url('/products/' . $product['id'] . '/edit')) ?>" class="btn btn-agri">
                <i class="bi bi-pencil me-1"></i> Chỉnh sửa
            </a>
        <?php endif; ?>
        <a href="<?= e(url('/products')) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Danh sách
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-card-text me-2 text-success"></i>Thông tin chi tiết</div>
            <div class="card-body">
                <?php if (!empty($product['images'])): ?>
                    <div class="mb-3 text-center">
                        <img src="<?= e(asset($product['images'][0]['image_path'])) ?>" alt="<?= e($product['name']) ?>"
                             class="img-fluid rounded border" style="max-height: 220px; object-fit: contain;">
                    </div>
                <?php endif; ?>

                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Mã vạch</dt>
                    <dd class="col-7"><?= e($product['barcode'] ?? '-') ?></dd>

                    <dt class="col-5 text-muted">ĐVT cơ bản</dt>
                    <dd class="col-7 fw-semibold"><?= e($product['base_unit_name']) ?></dd>

                    <dt class="col-5 text-muted">Giá nhập (cơ bản)</dt>
                    <dd class="col-7"><?= e(format_money($product['cost_price'])) ?></dd>

                    <dt class="col-5 text-muted">Giá bán lẻ (cơ bản)</dt>
                    <dd class="col-7 fw-bold text-success"><?= e(format_money($product['retail_price'])) ?></dd>

                    <dt class="col-5 text-muted">Tổng tồn kho</dt>
                    <dd class="col-7 fw-bold"><?= e(format_qty($product['total_stock'])) ?> <?= e($product['base_unit_name']) ?></dd>

                    <dt class="col-5 text-muted">Tồn tối thiểu</dt>
                    <dd class="col-7"><?= e(format_qty($product['min_stock_level'])) ?> <?= e($product['base_unit_name']) ?></dd>

                    <dt class="col-5 text-muted">Hoạt chất</dt>
                    <dd class="col-7"><?= e($product['active_ingredient'] ?? '-') ?></dd>

                    <dt class="col-5 text-muted">Số ĐKLH</dt>
                    <dd class="col-7"><?= e($product['registration_number'] ?? '-') ?></dd>

                    <dt class="col-5 text-muted">Thương hiệu / NSX</dt>
                    <dd class="col-7"><?= e(trim(($product['brand'] ?? '') . ' - ' . ($product['manufacturer'] ?? ''), ' -') ?: '-') ?></dd>

                    <dt class="col-5 text-muted">Theo dõi Lô/HSD</dt>
                    <dd class="col-7"><?= (int) $product['track_batch'] === 1 ? 'Có (Xuất kho FEFO)' : 'Không' ?></dd>

                    <?php if (!empty($product['description'])): ?>
                        <dt class="col-12 text-muted mt-2">Hướng dẫn / Mô tả</dt>
                        <dd class="col-12 mb-0"><?= nl2br(e($product['description'])) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-rulers me-2 text-primary"></i>Bảng quy đổi Đơn vị tính</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Đơn vị tính</th>
                        <th class="text-end">Hệ số quy đổi</th>
                        <th class="text-end">Giá bán</th>
                        <th>Barcode</th>
                        <th>Mặc định</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($product['units'] as $pu): ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= e($pu['unit_name']) ?>
                                <?php if ((int) $pu['is_base_unit'] === 1): ?>
                                    <span class="badge bg-success-subtle text-success ms-1">Cơ bản</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">1 <?= e($pu['unit_name']) ?> = <?= e(format_qty($pu['conversion_rate'])) ?> <?= e($product['base_unit_name']) ?></td>
                            <td class="text-end fw-semibold"><?= e(format_money($pu['sale_price'])) ?></td>
                            <td><code><?= e($pu['barcode'] ?? '-') ?></code></td>
                            <td>
                                <?php if ((int) $pu['is_default_purchase'] === 1): ?><span class="badge bg-info-subtle text-info-emphasis">Nhập</span><?php endif; ?>
                                <?php if ((int) $pu['is_default_sale'] === 1): ?><span class="badge bg-primary-subtle text-primary">Bán</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-boxes me-2 text-warning"></i>Tồn kho hiện tại theo Kho &amp; Lô</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Kho</th>
                        <th>Mã lô</th>
                        <th>Hạn sử dụng</th>
                        <th class="text-end">Giá vốn lô</th>
                        <th class="text-end">Số lượng tồn</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($product['stocks'] === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Chưa có tồn kho.</td></tr>
                    <?php else: ?>
                        <?php foreach ($product['stocks'] as $st): ?>
                            <tr>
                                <td><?= e($st['warehouse_name']) ?></td>
                                <td><code><?= e($st['batch_code']) ?></code></td>
                                <td><?= e(format_date($st['expiry_date'])) ?></td>
                                <td class="text-end"><?= e(format_money($st['cost_price'])) ?></td>
                                <td class="text-end fw-bold"><?= e(format_qty($st['quantity'])) ?> <?= e($product['base_unit_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history me-2 text-info"></i>Lịch sử thay đổi giá</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead class="table-light">
                    <tr>
                        <th>Thời gian</th>
                        <th>Loại giá</th>
                        <th class="text-end">Giá cũ</th>
                        <th class="text-end">Giá mới</th>
                        <th>Lý do / Người sửa</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($product['price_history'] === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Chưa có lịch sử điều chỉnh giá.</td></tr>
                    <?php else: ?>
                        <?php foreach ($product['price_history'] as $ph): ?>
                            <tr>
                                <td><?= e(format_datetime($ph['effective_from'])) ?></td>
                                <td>
                                    <span class="badge bg-<?= $ph['price_type'] === 'cost' ? 'secondary' : 'success' ?>-subtle text-<?= $ph['price_type'] === 'cost' ? 'secondary' : 'success' ?>">
                                        <?= $ph['price_type'] === 'cost' ? 'Giá nhập' : 'Giá bán' ?>
                                    </span>
                                    <?php if (!empty($ph['unit_name'])): ?>
                                        <small class="text-muted">(<?= e($ph['unit_name']) ?>)</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-muted"><?= e(format_money($ph['old_price'])) ?></td>
                                <td class="text-end fw-semibold"><?= e(format_money($ph['new_price'])) ?></td>
                                <td>
                                    <div><?= e($ph['reason'] ?? '-') ?></div>
                                    <small class="text-muted"><?= e($ph['changed_by_name'] ?? '') ?></small>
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
