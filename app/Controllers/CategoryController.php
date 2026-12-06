<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use App\Helpers\Validator;
use App\Models\Category;

/**
 * Quan ly danh muc san pham (cay danh muc)
 */
class CategoryController extends Controller
{
    public function index(): void
    {
        $keyword = trim((string) $this->input('q', ''));
        $status = (string) $this->input('status', '');

        $model = new Category();
        $categories = $model->getAllWithStats($keyword, $status);
        $parents = $model->getParentOptions();

        $this->view('categories/index', [
            'pageTitle' => 'Danh mục sản phẩm',
            'categories' => $categories,
            'parents' => $parents,
            'keyword' => $keyword,
            'statusFilter' => $status,
        ]);
    }

    public function store(): void
    {
        $model = new Category();
        $code = strtoupper(trim((string) $this->input('code', '')));
        if ($code === '') {
            $code = CodeGenerator::nextSequential('product_categories', 'code', 'DM', 3);
        }

        $name = trim((string) $this->input('name', ''));
        $parentIdRaw = $this->input('parent_id', '');
        $parentId = ($parentIdRaw !== '' && $parentIdRaw !== null) ? (int) $parentIdRaw : null;
        $description = trim((string) $this->input('description', ''));
        $sortOrder = (int) $this->input('sort_order', 0);

        $validator = new Validator();
        if (!$validator->validate(
            ['code' => $code, 'name' => $name],
            ['code' => 'required|max:30', 'name' => 'required|max:120'],
            ['code' => 'Mã danh mục', 'name' => 'Tên danh mục']
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/categories');
        }

        if ($model->existsByCode($code)) {
            Session::setFlash('danger', 'Mã danh mục đã tồn tại.');
            $this->redirect('/categories');
        }

        if ($parentId !== null && $model->find($parentId) === null) {
            Session::setFlash('danger', 'Danh mục cha không hợp lệ.');
            $this->redirect('/categories');
        }

        $data = [
            'parent_id' => $parentId,
            'code' => $code,
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'sort_order' => $sortOrder,
            'is_active' => 1,
        ];

        $newId = $model->insert($data);
        AuditLogger::log('create', 'product_categories', $newId, null, $data);

        Session::setFlash('success', 'Thêm danh mục sản phẩm thành công.');
        $this->redirect('/categories');
    }

    public function update(string $id): void
    {
        $catId = (int) $id;
        $model = new Category();
        $existing = $model->find($catId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy danh mục.');
            $this->redirect('/categories');
        }

        $code = strtoupper(trim((string) $this->input('code', '')));
        $name = trim((string) $this->input('name', ''));
        $parentIdRaw = $this->input('parent_id', '');
        $parentId = ($parentIdRaw !== '' && $parentIdRaw !== null) ? (int) $parentIdRaw : null;
        $description = trim((string) $this->input('description', ''));
        $sortOrder = (int) $this->input('sort_order', 0);

        $validator = new Validator();
        if (!$validator->validate(
            ['code' => $code, 'name' => $name],
            ['code' => 'required|max:30', 'name' => 'required|max:120'],
            ['code' => 'Mã danh mục', 'name' => 'Tên danh mục']
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/categories');
        }

        if ($model->existsByCode($code, $catId)) {
            Session::setFlash('danger', 'Mã danh mục đã tồn tại.');
            $this->redirect('/categories');
        }

        if ($parentId === $catId) {
            Session::setFlash('danger', 'Danh mục không thể chọn chính nó làm danh mục cha.');
            $this->redirect('/categories');
        }

        $data = [
            'parent_id' => $parentId,
            'code' => $code,
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'sort_order' => $sortOrder,
        ];

        $model->updateById($catId, $data);
        AuditLogger::log('update', 'product_categories', $catId, $existing, $data);

        Session::setFlash('success', 'Cập nhật danh mục thành công.');
        $this->redirect('/categories');
    }

    public function toggleStatus(string $id): void
    {
        $catId = (int) $id;
        $model = new Category();
        $existing = $model->find($catId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy danh mục.');
            $this->redirect('/categories');
        }

        $newStatus = ((int) $existing['is_active'] === 1) ? 0 : 1;
        if ($newStatus === 0 && $model->hasActiveChildren($catId)) {
            Session::setFlash('warning', 'Không thể ngừng hoạt động danh mục đang có danh mục con hoạt động.');
            $this->redirect('/categories');
        }

        $model->updateById($catId, ['is_active' => $newStatus]);
        AuditLogger::log('toggle_status', 'product_categories', $catId, ['is_active' => $existing['is_active']], ['is_active' => $newStatus]);

        Session::setFlash('success', $newStatus === 1 ? 'Đã kích hoạt lại danh mục.' : 'Đã ngừng hoạt động danh mục.');
        $this->redirect('/categories');
    }
}
