<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use App\Helpers\Validator;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Throwable;

/**
 * Quan ly San pham vat tu nong nghiep (da DVT, hoat chat, lich su gia, hinh anh)
 */
class ProductController extends Controller
{
    public function index(): void
    {
        $filters = [
            'q' => trim((string) $this->input('q', '')),
            'category_id' => $this->input('category_id', ''),
            'status' => $this->input('status', ''),
            'low_stock' => $this->input('low_stock', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $productModel = new Product();
        $result = $productModel->paginate($filters, $page, 15);

        $categories = (new Category())->getActiveList();

        $this->view('products/index', [
            'pageTitle' => 'Sản phẩm Vật tư Nông nghiệp',
            'products' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'categories' => $categories,
        ]);
    }

    public function create(): void
    {
        $categories = (new Category())->getActiveList();
        $units = (new Unit())->getActiveList();
        $suggestedSku = CodeGenerator::nextSequential('products', 'sku', 'SP', 4);

        $this->view('products/create', [
            'pageTitle' => 'Thêm sản phẩm mới',
            'categories' => $categories,
            'units' => $units,
            'suggestedSku' => $suggestedSku,
        ]);
    }

    public function store(): void
    {
        $sku = strtoupper(trim((string) $this->input('sku', '')));
        if ($sku === '') {
            $sku = CodeGenerator::nextSequential('products', 'sku', 'SP', 4);
        }

        $barcode = trim((string) $this->input('barcode', ''));
        $name = trim((string) $this->input('name', ''));
        $categoryId = (int) $this->input('category_id', 0);
        $baseUnitId = (int) $this->input('base_unit_id', 0);
        $costPrice = max(0, (float) $this->input('cost_price', 0));
        $retailPrice = max(0, (float) $this->input('retail_price', 0));
        $minStockLevel = max(0, (float) $this->input('min_stock_level', 0));
        $trackBatch = $this->input('track_batch') ? 1 : 0;

        $validator = new Validator();
        if (!$validator->validate(
            [
                'sku' => $sku,
                'name' => $name,
                'category_id' => $categoryId > 0 ? (string) $categoryId : '',
                'base_unit_id' => $baseUnitId > 0 ? (string) $baseUnitId : '',
            ],
            [
                'sku' => 'required|max:50',
                'name' => 'required|max:200',
                'category_id' => 'required',
                'base_unit_id' => 'required',
            ],
            [
                'sku' => 'Mã SKU',
                'name' => 'Tên sản phẩm',
                'category_id' => 'Danh mục',
                'base_unit_id' => 'Đơn vị tính cơ bản',
            ]
        )) {
            Session::setOldInput($_POST);
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/products/create');
        }

        $model = new Product();
        if ($model->existsBySku($sku)) {
            Session::setOldInput($_POST);
            Session::setFlash('danger', 'Mã SKU đã tồn tại trong hệ thống.');
            $this->redirect('/products/create');
        }

        if ($barcode !== '' && $model->existsByBarcode($barcode)) {
            Session::setOldInput($_POST);
            Session::setFlash('danger', 'Mã vạch (Barcode) đã được sử dụng cho sản phẩm khác.');
            $this->redirect('/products/create');
        }

        $extraUnits = $this->extractExtraUnitsFromPost();
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        $data = [
            'category_id' => $categoryId,
            'base_unit_id' => $baseUnitId,
            'sku' => $sku,
            'barcode' => $barcode !== '' ? $barcode : null,
            'name' => $name,
            'brand' => $this->nullIfEmpty('brand'),
            'manufacturer' => $this->nullIfEmpty('manufacturer'),
            'active_ingredient' => $this->nullIfEmpty('active_ingredient'),
            'registration_number' => $this->nullIfEmpty('registration_number'),
            'cost_price' => $costPrice,
            'retail_price' => $retailPrice,
            'min_stock_level' => $minStockLevel,
            'track_batch' => $trackBatch,
            'description' => $this->nullIfEmpty('description'),
            'status' => 'active',
            'created_by' => $userId,
        ];

        $imageFile = $_FILES['image'] ?? null;

        try {
            $newId = $model->createProduct($data, $extraUnits, is_array($imageFile) ? $imageFile : null, $userId);
            Session::clearOldInput();
            Session::setFlash('success', 'Thêm sản phẩm thành công.');
            $this->redirect('/products/' . $newId);
        } catch (Throwable $e) {
            Session::setOldInput($_POST);
            Session::setFlash('danger', 'Không thể lưu sản phẩm: ' . $e->getMessage());
            $this->redirect('/products/create');
        }
    }

    public function show(string $id): void
    {
        $product = (new Product())->findDetail((int) $id);
        if ($product === null) {
            Session::setFlash('danger', 'Không tìm thấy sản phẩm.');
            $this->redirect('/products');
        }

        $this->view('products/detail', [
            'pageTitle' => $product['name'],
            'product' => $product,
        ]);
    }

    public function edit(string $id): void
    {
        $product = (new Product())->findDetail((int) $id);
        if ($product === null) {
            Session::setFlash('danger', 'Không tìm thấy sản phẩm.');
            $this->redirect('/products');
        }

        $categories = (new Category())->getActiveList();
        $units = (new Unit())->getActiveList();

        $this->view('products/edit', [
            'pageTitle' => 'Chỉnh sửa: ' . $product['name'],
            'product' => $product,
            'categories' => $categories,
            'units' => $units,
        ]);
    }

    public function update(string $id): void
    {
        $productId = (int) $id;
        $model = new Product();
        $existing = $model->find($productId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy sản phẩm.');
            $this->redirect('/products');
        }

        $sku = strtoupper(trim((string) $this->input('sku', '')));
        $barcode = trim((string) $this->input('barcode', ''));
        $name = trim((string) $this->input('name', ''));
        $categoryId = (int) $this->input('category_id', 0);
        $baseUnitId = (int) $this->input('base_unit_id', 0);
        $costPrice = max(0, (float) $this->input('cost_price', 0));
        $retailPrice = max(0, (float) $this->input('retail_price', 0));
        $minStockLevel = max(0, (float) $this->input('min_stock_level', 0));
        $trackBatch = $this->input('track_batch') ? 1 : 0;
        $priceReason = trim((string) $this->input('price_reason', ''));

        $validator = new Validator();
        if (!$validator->validate(
            [
                'sku' => $sku,
                'name' => $name,
                'category_id' => $categoryId > 0 ? (string) $categoryId : '',
                'base_unit_id' => $baseUnitId > 0 ? (string) $baseUnitId : '',
            ],
            [
                'sku' => 'required|max:50',
                'name' => 'required|max:200',
                'category_id' => 'required',
                'base_unit_id' => 'required',
            ],
            [
                'sku' => 'Mã SKU',
                'name' => 'Tên sản phẩm',
                'category_id' => 'Danh mục',
                'base_unit_id' => 'Đơn vị tính cơ bản',
            ]
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/products/' . $productId . '/edit');
        }

        if ($model->existsBySku($sku, $productId)) {
            Session::setFlash('danger', 'Mã SKU đã tồn tại ở sản phẩm khác.');
            $this->redirect('/products/' . $productId . '/edit');
        }

        if ($barcode !== '' && $model->existsByBarcode($barcode, $productId)) {
            Session::setFlash('danger', 'Mã vạch (Barcode) đã được sử dụng cho sản phẩm khác.');
            $this->redirect('/products/' . $productId . '/edit');
        }

        $extraUnits = $this->extractExtraUnitsFromPost();
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        $data = [
            'category_id' => $categoryId,
            'base_unit_id' => $baseUnitId,
            'sku' => $sku,
            'barcode' => $barcode !== '' ? $barcode : null,
            'name' => $name,
            'brand' => $this->nullIfEmpty('brand'),
            'manufacturer' => $this->nullIfEmpty('manufacturer'),
            'active_ingredient' => $this->nullIfEmpty('active_ingredient'),
            'registration_number' => $this->nullIfEmpty('registration_number'),
            'cost_price' => $costPrice,
            'retail_price' => $retailPrice,
            'min_stock_level' => $minStockLevel,
            'track_batch' => $trackBatch,
            'description' => $this->nullIfEmpty('description'),
        ];

        $imageFile = $_FILES['image'] ?? null;

        try {
            $model->updateProduct($productId, $data, $extraUnits, is_array($imageFile) ? $imageFile : null, $userId, $priceReason);
            Session::setFlash('success', 'Cập nhật sản phẩm thành công.');
            $this->redirect('/products/' . $productId);
        } catch (Throwable $e) {
            Session::setFlash('danger', 'Không thể cập nhật sản phẩm: ' . $e->getMessage());
            $this->redirect('/products/' . $productId . '/edit');
        }
    }

    public function toggleStatus(string $id): void
    {
        $productId = (int) $id;
        $model = new Product();
        $existing = $model->find($productId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy sản phẩm.');
            $this->redirect('/products');
        }

        $newStatus = $existing['status'] === 'active' ? 'inactive' : 'active';
        $model->updateById($productId, ['status' => $newStatus]);
        AuditLogger::log('toggle_status', 'products', $productId, ['status' => $existing['status']], ['status' => $newStatus]);

        Session::setFlash('success', $newStatus === 'active' ? 'Đã mở kinh doanh lại sản phẩm.' : 'Đã ngừng kinh doanh sản phẩm.');
        $this->redirect('/products');
    }

    public function deleteImage(string $productId, string $imageId): void
    {
        $pid = (int) $productId;
        $iid = (int) $imageId;
        (new Product())->deleteImage($pid, $iid);
        Session::setFlash('success', 'Đã xóa ảnh sản phẩm.');
        $this->redirect('/products/' . $pid . '/edit');
    }

    private function extractExtraUnitsFromPost(): array
    {
        $unitIds = $_POST['extra_unit_id'] ?? [];
        $rates = $_POST['extra_conversion_rate'] ?? [];
        $prices = $_POST['extra_sale_price'] ?? [];
        $barcodes = $_POST['extra_barcode'] ?? [];
        $defPurchase = (string) ($_POST['default_purchase_row'] ?? '');
        $defSale = (string) ($_POST['default_sale_row'] ?? '');

        if (!is_array($unitIds)) {
            return [];
        }

        $rows = [];
        foreach ($unitIds as $idx => $uId) {
            $rows[] = [
                'unit_id' => (int) $uId,
                'conversion_rate' => (float) ($rates[$idx] ?? 0),
                'sale_price' => max(0, (float) ($prices[$idx] ?? 0)),
                'barcode' => (string) ($barcodes[$idx] ?? ''),
                'is_default_purchase' => ($defPurchase === (string) $idx),
                'is_default_sale' => ($defSale === (string) $idx),
            ];
        }

        return $rows;
    }

    private function nullIfEmpty(string $key): ?string
    {
        $val = trim((string) $this->input($key, ''));
        return $val !== '' ? $val : null;
    }
}
