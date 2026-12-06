<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\Validator;
use App\Models\Unit;

/**
 * Quan ly don vi tinh chuan
 */
class UnitController extends Controller
{
    public function index(): void
    {
        $keyword = trim((string) $this->input('q', ''));
        $status = (string) $this->input('status', '');

        $model = new Unit();
        $units = $model->getAllWithStats($keyword, $status);

        $this->view('units/index', [
            'pageTitle' => 'Đơn vị tính',
            'units' => $units,
            'keyword' => $keyword,
            'statusFilter' => $status,
        ]);
    }

    public function store(): void
    {
        $code = strtoupper(trim((string) $this->input('code', '')));
        $name = trim((string) $this->input('name', ''));
        $description = trim((string) $this->input('description', ''));

        $validator = new Validator();
        if (!$validator->validate(
            ['code' => $code, 'name' => $name],
            ['code' => 'required|max:20', 'name' => 'required|max:60'],
            ['code' => 'Mã ĐVT', 'name' => 'Tên đơn vị tính']
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/units');
        }

        $model = new Unit();
        $dupError = $model->existsByCodeOrName($code, $name);
        if ($dupError !== null) {
            Session::setFlash('danger', $dupError);
            $this->redirect('/units');
        }

        $data = [
            'code' => $code,
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'is_active' => 1,
        ];

        $newId = $model->insert($data);
        AuditLogger::log('create', 'units', $newId, null, $data);

        Session::setFlash('success', 'Thêm đơn vị tính thành công.');
        $this->redirect('/units');
    }

    public function update(string $id): void
    {
        $unitId = (int) $id;
        $model = new Unit();
        $existing = $model->find($unitId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy đơn vị tính.');
            $this->redirect('/units');
        }

        $code = strtoupper(trim((string) $this->input('code', '')));
        $name = trim((string) $this->input('name', ''));
        $description = trim((string) $this->input('description', ''));

        $validator = new Validator();
        if (!$validator->validate(
            ['code' => $code, 'name' => $name],
            ['code' => 'required|max:20', 'name' => 'required|max:60'],
            ['code' => 'Mã ĐVT', 'name' => 'Tên đơn vị tính']
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/units');
        }

        $dupError = $model->existsByCodeOrName($code, $name, $unitId);
        if ($dupError !== null) {
            Session::setFlash('danger', $dupError);
            $this->redirect('/units');
        }

        $data = [
            'code' => $code,
            'name' => $name,
            'description' => $description !== '' ? $description : null,
        ];

        $model->updateById($unitId, $data);
        AuditLogger::log('update', 'units', $unitId, $existing, $data);

        Session::setFlash('success', 'Cập nhật đơn vị tính thành công.');
        $this->redirect('/units');
    }

    public function toggleStatus(string $id): void
    {
        $unitId = (int) $id;
        $model = new Unit();
        $existing = $model->find($unitId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy đơn vị tính.');
            $this->redirect('/units');
        }

        $newStatus = ((int) $existing['is_active'] === 1) ? 0 : 1;
        $model->updateById($unitId, ['is_active' => $newStatus]);
        AuditLogger::log('toggle_status', 'units', $unitId, ['is_active' => $existing['is_active']], ['is_active' => $newStatus]);

        Session::setFlash('success', $newStatus === 1 ? 'Đã kích hoạt đơn vị tính.' : 'Đã ngừng sử dụng đơn vị tính.');
        $this->redirect('/units');
    }
}
