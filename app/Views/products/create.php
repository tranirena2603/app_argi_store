<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Thêm sản phẩm mới</h2>
        <p class="text-muted small mb-0">Khai báo thông tin vật tư nông nghiệp, hoạt chất, giá bán và quy đổi đa đơn vị tính.</p>
    </div>
    <a href="<?= e(url('/products')) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Quay lại
    </a>
</div>

<form method="POST" action="<?= e(url('/products')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-info-circle me-2 text-success"></i>Thông tin chung &amp; Đặc thù nông nghiệp</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Mã SKU</label>
                            <input type="text" class="form-control" name="sku" value="<?= e(old('sku', $suggestedSku)) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Mã vạch (Barcode)</label>
                            <input type="text" class="form-control" name="barcode" value="<?= e(old('barcode', '')) ?>" placeholder="EAN / Code128">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Danh mục <span class="text-danger">*</span></label>
                            <select class="form-select" name="category_id" required>
                                <option value="">-- Chọn danh mục --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e((string) $cat['id']) ?>" <?= (string) old('category_id', '') === (string) $cat['id'] ? 'selected' : '' ?>>
                                        <?= !empty($cat['parent_name']) ? e($cat['parent_name'] . ' → ') : '' ?><?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Tên sản phẩm <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="<?= e(old('name', '')) ?>"
                                   placeholder="VD: Phân bón NPK Đầu Trâu 20-20-15+TE" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Hoạt chất (Thuốc BVTV / Thành phần phân bón)</label>
                            <input type="text" class="form-control" name="active_ingredient" value="<?= e(old('active_ingredient', '')) ?>"
                                   placeholder="VD: Azoxystrobin 200g/L + Difenoconazole 125g/L">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số đăng ký lưu hành</label>
                            <input type="text" class="form-control" name="registration_number" value="<?= e(old('registration_number', '')) ?>"
                                   placeholder="VD: 1842/CNĐKT-BVTV">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Thương hiệu</label>
                            <input type="text" class="form-control" name="brand" value="<?= e(old('brand', '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nhà sản xuất</label>
                            <input type="text" class="form-control" name="manufacturer" value="<?= e(old('manufacturer', '')) ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Mô tả &amp; Hướng dẫn sử dụng / Liều lượng pha</label>
                            <textarea class="form-control" name="description" rows="3"><?= e(old('description', '')) ?></textarea>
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
                    <p class="text-muted small mb-3">
                        Tồn kho luôn tính theo <strong>ĐVT cơ bản</strong> (VD: Kg, Chai). Nếu nhập/bán theo Bao (50 Kg) hoặc Thùng (40 Chai), thêm dòng quy đổi bên dưới.
                    </p>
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
                            <tbody></tbody>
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
                        <label class="form-label small fw-semibold">ĐVT cơ bản (Quản lý tồn kho) <span class="text-danger">*</span></label>
                        <select class="form-select" name="base_unit_id" required>
                            <option value="">-- Chọn ĐVT cơ bản --</option>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= e((string) $u['id']) ?>" <?= (string) old('base_unit_id', '') === (string) $u['id'] ? 'selected' : '' ?>>
                                    <?= e($u['name']) ?> (<?= e($u['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Giá nhập / Giá vốn (theo ĐVT cơ bản)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="cost_price" value="<?= e(old('cost_price', '0')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Giá bán lẻ (theo ĐVT cơ bản)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="retail_price" value="<?= e(old('retail_price', '0')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mức tồn kho tối thiểu (cảnh báo)</label>
                        <input type="number" step="0.0001" min="0" class="form-control" name="min_stock_level" value="<?= e(old('min_stock_level', '0')) ?>">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="trackBatch" name="track_batch" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="trackBatch">Quản lý theo Lô &amp; Hạn sử dụng (FEFO)</label>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-image me-2 text-info"></i>Hình ảnh sản phẩm</div>
                <div class="card-body">
                    <input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted d-block mt-2">Hỗ trợ JPG, PNG, WEBP. Tối đa 5MB.</small>
                </div>
            </div>

            <button type="submit" class="btn btn-agri w-100 py-2 fw-semibold">
                <i class="bi bi-save me-1"></i> Lưu sản phẩm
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

$pageScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
    const unitOptions = {$unitOptionsJson};
    const tbody = document.querySelector('#extraUnitsTable tbody');
    let rowIdx = 0;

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
