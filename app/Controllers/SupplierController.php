<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use App\Helpers\Validator;
use App\Models\Supplier;

/**
 * Quan ly Nha cung cap vat tu nong nghiep
 */
class SupplierController extends Controller
{
    public function index(): void
    {
        $filters = [
            'q' => trim((string) $this->input('q', '')),
            'status' => (string) $this->input('status', ''),
            'has_debt' => (string) $this->input('has_debt', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $model = new Supplier();
        $result = $model->paginate($filters, $page, 15);
        $suggestedCode = CodeGenerator::nextSequential('suppliers', 'code', 'NCC', 3);

        $this->view('suppliers/index', [
            'pageTitle' => 'Nhà cung cấp',
            'suppliers' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'suggestedCode' => $suggestedCode,
        ]);
    }

    public function store(): void
    {
        $model = new Supplier();
        $code = strtoupper(trim((string) $this->input('code', '')));
        if ($code === '') {
            $code = CodeGenerator::nextSequential('suppliers', 'code', 'NCC', 3);
        }

        $name = trim((string) $this->input('name', ''));
        $email = trim((string) $this->input('email', ''));

        $validator = new Validator();
        if (!$validator->validate(
            ['code' => $code, 'name' => $name, 'email' => $email],
            ['code' => 'required|max:30', 'name' => 'required|max:180', 'email' => 'nullable|email|max:120'],
            ['code' => 'Mã NCC', 'name' => 'Tên nhà cung cấp', 'email' => 'Email']
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/suppliers');
        }

        if ($model->existsByCode($code)) {
            Session::setFlash('danger', 'Mã nhà cung cấp đã tồn tại.');
            $this->redirect('/suppliers');
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        $data = [
            'code' => $code,
            'name' => $name,
            'phone' => $this->nullIfEmpty('phone'),
            'email' => $email !== '' ? $email : null,
            'address' => $this->nullIfEmpty('address'),
            'tax_code' => $this->nullIfEmpty('tax_code'),
            'contact_person' => $this->nullIfEmpty('contact_person'),
            'bank_name' => $this->nullIfEmpty('bank_name'),
            'bank_account' => $this->nullIfEmpty('bank_account'),
            'opening_debt' => max(0, (float) $this->input('opening_debt', 0)),
            'notes' => $this->nullIfEmpty('notes'),
            'is_active' => 1,
        ];

        $newId = $model->createSupplier($data, $userId);
        Session::setFlash('success', 'Thêm nhà cung cấp thành công.');
        $this->redirect('/suppliers/' . $newId);
    }

    public function show(string $id): void
    {
        $supplier = (new Supplier())->findDetail((int) $id);
        if ($supplier === null) {
            Session::setFlash('danger', 'Không tìm thấy nhà cung cấp.');
            $this->redirect('/suppliers');
        }

        $this->view('suppliers/detail', [
            'pageTitle' => $supplier['name'],
            'supplier' => $supplier,
        ]);
    }

    public function update(string $id): void
    {
        $supplierId = (int) $id;
        $model = new Supplier();
        $existing = $model->find($supplierId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy nhà cung cấp.');
            $this->redirect('/suppliers');
        }

        $code = strtoupper(trim((string) $this->input('code', '')));
        $name = trim((string) $this->input('name', ''));
        $email = trim((string) $this->input('email', ''));

        $validator = new Validator();
        if (!$validator->validate(
            ['code' => $code, 'name' => $name, 'email' => $email],
            ['code' => 'required|max:30', 'name' => 'required|max:180', 'email' => 'nullable|email|max:120'],
            ['code' => 'Mã NCC', 'name' => 'Tên nhà cung cấp', 'email' => 'Email']
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/suppliers/' . $supplierId);
        }

        if ($model->existsByCode($code, $supplierId)) {
            Session::setFlash('danger', 'Mã nhà cung cấp đã tồn tại.');
            $this->redirect('/suppliers/' . $supplierId);
        }

        $data = [
            'code' => $code,
            'name' => $name,
            'phone' => $this->nullIfEmpty('phone'),
            'email' => $email !== '' ? $email : null,
            'address' => $this->nullIfEmpty('address'),
            'tax_code' => $this->nullIfEmpty('tax_code'),
            'contact_person' => $this->nullIfEmpty('contact_person'),
            'bank_name' => $this->nullIfEmpty('bank_name'),
            'bank_account' => $this->nullIfEmpty('bank_account'),
            'notes' => $this->nullIfEmpty('notes'),
        ];

        $model->updateById($supplierId, $data);
        AuditLogger::log('update', 'suppliers', $supplierId, $existing, $data);

        Session::setFlash('success', 'Cập nhật nhà cung cấp thành công.');
        $this->redirect('/suppliers/' . $supplierId);
    }

    public function toggleStatus(string $id): void
    {
        $supplierId = (int) $id;
        $model = new Supplier();
        $existing = $model->find($supplierId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy nhà cung cấp.');
            $this->redirect('/suppliers');
        }

        $newStatus = ((int) $existing['is_active'] === 1) ? 0 : 1;
        $model->updateById($supplierId, ['is_active' => $newStatus]);
        AuditLogger::log('toggle_status', 'suppliers', $supplierId, ['is_active' => $existing['is_active']], ['is_active' => $newStatus]);

        Session::setFlash('success', $newStatus === 1 ? 'Đã kích hoạt nhà cung cấp.' : 'Đã ngừng hợp tác nhà cung cấp.');
        $this->redirect('/suppliers');
    }

    private function nullIfEmpty(string $key): ?string
    {
        $val = trim((string) $this->input($key, ''));
        return $val !== '' ? $val : null;
    }
}
