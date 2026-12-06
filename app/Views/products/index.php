<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Danh sách Sản phẩm</h2>
        <p class="text-muted small mb-0">Quản lý Phân bón, Thuốc BVTV, Hạt giống, Dụng cụ với hoạt chất, đa ĐVT và tồn kho.</p>
    </div>
    <?php if (can('products.manage')): ?>
        <a href="<?= e(url('/products/create')) ?>" class="btn btn-agri">
            <i class="bi bi-plus-circle me-1"></i> Thêm sản phẩm
        </a>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(url('/products')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= e($filters['q']) ?>"
                       placeholder="Tên SP, SKU, barcode, hoạt chất, thương hiệu...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Danh mục</label>
                <select class="form-select" name="category_id">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e((string) $cat['id']) ?>" <?= (string) $filters['category_id'] === (string) $cat['id'] ? 'selected' : '' ?>>
                            <?= !empty($cat['parent_name']) ? e($cat['parent_name'] . ' → ') : '' ?><?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Đang kinh doanh</option>
                    <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Ngừng kinh doanh</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-agri"><i class="bi bi-search me-1"></i> Lọc</button>
                <a href="<?= e(url('/products')) ?>" class="btn btn-outline-secondary">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Sản phẩm</th>
                <th>Danh mục</th>
                <th>ĐVT cơ bản</th>
                <th class="text-end">Giá nhập</th>
                <th class="text-end">Giá bán lẻ</th>
                <th class="text-end">Tồn kho</th>
                <th class="text-center">Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($products === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Không có sản phẩm nào phù hợp.</td></tr>
            <?php else: ?>
                <?php foreach ($products as $prod): ?>
                    <?php
                    $stock = (float) $prod['total_stock'];
                    $minStock = (float) $prod['min_stock_level'];
                    $isLow = $minStock > 0 && $stock <= $minStock;
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (!empty($prod['primary_image'])): ?>
                                    <img src="<?= e(asset($prod['primary_image'])) ?>" alt="<?= e($prod['name']) ?>"
                                         class="rounded border object-fit-cover" style="width: 44px; height: 44px;">
                                <?php else: ?>
                                    <div class="rounded bg-light border d-flex align-items-center justify-content-center text-muted"
                                         style="width: 44px; height: 44px;">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <a href="<?= e(url('/products/' . $prod['id'])) ?>" class="fw-semibold text-decoration-none text-dark">
                                        <?= e($prod['name']) ?>
                                    </a>
                                    <div class="small text-muted">
                                        <code><?= e($prod['sku']) ?></code>
                                        <?php if (!empty($prod['active_ingredient'])): ?>
                                            · <span class="text-success"><?= e($prod['active_ingredient']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($prod['category_name']) ?></td>
                        <td>
                            <span class="fw-semibold"><?= e($prod['base_unit_name']) ?></span>
                            <?php if ((int) $prod['unit_count'] > 1): ?>
                                <span class="badge bg-info-subtle text-info-emphasis ms-1"><?= e((string) $prod['unit_count']) ?> ĐVT</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= e(format_money($prod['cost_price'])) ?></td>
                        <td class="text-end fw-semibold text-success"><?= e(format_money($prod['retail_price'])) ?></td>
                        <td class="text-end">
                            <span class="fw-bold <?= $isLow ? 'text-danger' : 'text-dark' ?>">
                                <?= e(format_qty($stock)) ?>
                            </span>
                            <small class="text-muted"><?= e($prod['base_unit_name']) ?></small>
                            <?php if ($isLow): ?>
                                <div><span class="badge bg-warning-subtle text-warning-emphasis">Dưới tối thiểu</span></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($prod['status'] === 'active'): ?>
                                <span class="badge bg-success-subtle text-success">Đang bán</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary">Ngừng bán</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= e(url('/products/' . $prod['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="Chi tiết">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if (can('products.manage')): ?>
                                <a href="<?= e(url('/products/' . $prod['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="<?= e(url('/products/' . $prod['id'] . '/toggle')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-<?= $prod['status'] === 'active' ? 'warning' : 'success' ?>"
                                            title="<?= $prod['status'] === 'active' ? 'Ngừng kinh doanh' : 'Mở bán lại' ?>">
                                        <i class="bi bi-<?= $prod['status'] === 'active' ? 'pause-circle' : 'play-circle' ?>"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pagination['totalPages'] > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <small class="text-muted">Tổng: <?= e((string) $pagination['total']) ?> sản phẩm</small>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $pagination['totalPages']; $p++): ?>
                        <?php
                        $query = array_merge($filters, ['page' => $p]);
                        $href = url('/products') . '?' . http_build_query($query);
                        ?>
                        <li class="page-item <?= $p === $pagination['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($href) ?>"><?= e((string) $p) ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>
