<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Chỉnh sửa Sản phẩm: <?= e($product['name']) ?></h2>
        <p class="text-muted small mb-0">SKU: <code><?= e($product['sku']) ?></code> — Thay đổi giá sẽ tự động ghi vào Lịch sử giá.</p>
    </div>
    <a href="<?= e(url('/products/' . $product['id'])) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Quay lại chi tiết
    </a>
</div>

<form method="POST" action="<?= e(url('/products/' . $product['id'] . '/update')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-info-circle me-2 text-success"></i>Thông tin chung &amp; Đặc thù nông nghiệp</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Mã SKU <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="sku" value="<?= e($product['sku']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Mã vạch (Barcode)</label>
                            <input type="text" class="form-control" name="barcode" value="<?= e((string) ($product['barcode'] ?? '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Danh mục <span class="text-danger">*</span></label>
                            <select class="form-select" name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e((string) $cat['id']) ?>" <?= (int) $product['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                                        <?= !empty($cat['parent_name']) ? e($cat['parent_name'] . ' → ') : '' ?><?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Tên sản phẩm <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="<?= e($product['name']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Hoạt chất</label>
                            <input type="text" class="form-control" name="active_ingredient" value="<?= e((string) ($product['active_ingredient'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số đăng ký lưu hành</label>
                            <input type="text" class="form-control" name="registration_number" value="<?= e((string) ($product['registration_number'] ?? '')) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Thương hiệu</label>
                            <input type="text" class="form-control" name="brand" value="<?= e((string) ($product['brand'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nhà sản xuất</label>
                            <input type="text" class="form-control" name="manufacturer" value="<?= e((string) ($product['manufacturer'] ?? '')) ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Mô tả &amp; Hướng dẫn sử dụng</label>
                            <textarea class="form-control" name="description" rows="3"><?= e((string) ($product['description'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-rulers me-2 text-primary"></i>Quy đổi Đa đơn vị tính (ĐVT phụ)</span>
                    <button type="button" class="btn btn-sm btn-outline-success" id="addUnitRowBtn">
                        <i class="bi bi-plus-lg me-1"></i> Thêm ĐVT quy đổi
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle mb-0" id="extraUnitsTable">
                            <thead class="table-light small">
                            <tr>
                                <th>ĐVT phụ</th>
                                <th style="width: 130px;">Hệ số quy đổi</th>
                                <th style="width: 150px;">Giá bán (₫)</th>
                                <th>Barcode riêng</th>
                                <th class="text-center" style="width: 75px;">MĐ Nhập</th>
                                <th class="text-center" style="width: 75px;">MĐ Bán</th>
                                <th style="width: 45px;"></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $extraIdx = 0;
                            foreach ($product['units'] as $pu):
                                if ((int) $pu['is_base_unit'] === 1) {
                                    continue;
                                }
                                $curIdx = $extraIdx++;
                            ?>
                                <tr>
                                    <td>
                                        <select class="form-select form-select-sm" name="extra_unit_id[<?= $curIdx ?>]" required>
                                            <?php foreach ($units as $u): ?>
                                                <option value="<?= e((string) $u['id']) ?>" <?= (int) $pu['unit_id'] === (int) $u['id'] ? 'selected' : '' ?>>
                                                    <?= e($u['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="number" step="0.0001" min="0.0001" class="form-control form-control-sm" name="extra_conversion_rate[<?= $curIdx ?>]" value="<?= e((string) (float) $pu['conversion_rate']) ?>" required></td>
                                    <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="extra_sale_price[<?= $curIdx ?>]" value="<?= e((string) (float) $pu['sale_price']) ?>"></td>
                                    <td><input type="text" class="form-control form-control-sm" name="extra_barcode[<?= $curIdx ?>]" value="<?= e((string) ($pu['barcode'] ?? '')) ?>"></td>
                                    <td class="text-center"><input class="form-check-input" type="radio" name="default_purchase_row" value="<?= $curIdx ?>" <?= (int) $pu['is_default_purchase'] === 1 ? 'checked' : '' ?>></td>
                                    <td class="text-center"><input class="form-check-input" type="radio" name="default_sale_row" value="<?= $curIdx ?>" <?= (int) $pu['is_default_sale'] === 1 ? 'checked' : '' ?>></td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-unit-row"><i class="bi bi-trash"></i></button></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-currency-dollar me-2 text-warning"></i>ĐVT cơ bản, Giá &amp; Tồn kho</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">ĐVT cơ bản <span class="text-danger">*</span></label>
                        <select class="form-select" name="base_unit_id" required>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= e((string) $u['id']) ?>" <?= (int) $product['base_unit_id'] === (int) $u['id'] ? 'selected' : '' ?>>
                                    <?= e($u['name']) ?> (<?= e($u['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Giá nhập / Giá vốn (ĐVT cơ bản)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="cost_price" value="<?= e((string) (float) $product['cost_price']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Giá bán lẻ (ĐVT cơ bản)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="retail_price" value="<?= e((string) (float) $product['retail_price']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Lý do điều chỉnh giá (nếu đổi giá)</label>
                        <input type="text" class="form-control" name="price_reason" placeholder="VD: Cập nhật giá vụ Đông Xuân">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mức tồn tối thiểu</label>
                        <input type="number" step="0.0001" min="0" class="form-control" name="min_stock_level" value="<?= e((string) (float) $product['min_stock_level']) ?>">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="trackBatch" name="track_batch" value="1" <?= (int) $product['track_batch'] === 1 ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="trackBatch">Quản lý theo Lô &amp; Hạn sử dụng (FEFO)</label>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-image me-2 text-info"></i>Hình ảnh sản phẩm</div>
                <div class="card-body">
                    <?php if (!empty($product['images'])): ?>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <?php foreach ($product['images'] as $img): ?>
                                <div class="position-relative border rounded p-1">
                                    <img src="<?= e(asset($img['image_path'])) ?>" alt="Ảnh SP" style="width: 72px; height: 72px; object-fit: cover;">
                                    <button type="submit"
                                            formaction="<?= e(url('/products/' . $product['id'] . '/images/' . $img['id'] . '/delete')) ?>"
                                            formmethod="POST"
                                            class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 px-1"
                                            title="Xóa ảnh">
                                        &times;
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp">
                </div>
            </div>

            <button type="submit" class="btn btn-agri w-100 py-2 fw-semibold">
                <i class="bi bi-check2-circle me-1"></i> Cập nhật sản phẩm
            </button>
        </div>
    </div>
</form>

<?php
$unitOptionsHtml = '<option value="">-- Chọn ĐVT --</option>';
foreach ($units as $u) {
    $unitOptionsHtml .= '<option value="' . e((string) $u['id']) . '">' . e($u['name']) . '</option>';
}
$unitOptionsJson = json_encode($unitOptionsHtml, JSON_UNESCAPED_UNICODE);
$startIdx = (int) $extraIdx;

$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    const unitOptions = {$unitOptionsJson};
    const tbody = document.querySelector('#extraUnitsTable tbody');
    let rowIdx = {$startIdx};

    function addRow() {
        const idx = rowIdx++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select class="form-select form-select-sm" name="extra_unit_id[\${idx}]" required>\${unitOptions}</select></td>
            <td><input type="number" step="0.0001" min="0.0001" class="form-control form-control-sm" name="extra_conversion_rate[\${idx}]" placeholder="VD: 50" required></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="extra_sale_price[\${idx}]" value="0"></td>
            <td><input type="text" class="form-control form-control-sm" name="extra_barcode[\${idx}]" placeholder="Tùy chọn"></td>
            <td class="text-center"><input class="form-check-input" type="radio" name="default_purchase_row" value="\${idx}"></td>
            <td class="text-center"><input class="form-check-input" type="radio" name="default_sale_row" value="\${idx}"></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-unit-row"><i class="bi bi-trash"></i></button></td>
        `;
        tbody.appendChild(tr);
    }

    document.getElementById('addUnitRowBtn').addEventListener('click', addRow);
    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-unit-row');
        if (btn) {
            btn.closest('tr').remove();
        }
    });
});
</script>
HTML;
?>
