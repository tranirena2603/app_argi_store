<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\CodeGenerator;
use App\Helpers\Validator;
use App\Models\Customer;

/**
 * Quan ly Khach hang (Nong dan, Dai ly, HTX, Khach le)
 */
class CustomerController extends Controller
{
    public function index(): void
    {
        $filters = [
            'q' => trim((string) $this->input('q', '')),
            'customer_type' => (string) $this->input('customer_type', ''),
            'status' => (string) $this->input('status', ''),
            'has_debt' => (string) $this->input('has_debt', ''),
        ];
        $page = max(1, (int) $this->input('page', 1));

        $model = new Customer();
        $result = $model->paginate($filters, $page, 15);
        $suggestedCode = CodeGenerator::nextSequential('customers', 'code', 'KH', 4);

        $this->view('customers/index', [
            'pageTitle' => 'Khách hàng',
            'customers' => $result['items'],
            'pagination' => $result,
            'filters' => $filters,
            'suggestedCode' => $suggestedCode,
        ]);
    }

    public function store(): void
    {
        $model = new Customer();
        $code = strtoupper(trim((string) $this->input('code', '')));
        if ($code === '') {
            $code = CodeGenerator::nextSequential('customers', 'code', 'KH', 4);
        }

        $name = trim((string) $this->input('name', ''));
        $email = trim((string) $this->input('email', ''));
        $customerType = (string) $this->input('customer_type', 'farmer');

        $validator = new Validator();
        if (!$validator->validate(
            ['code' => $code, 'name' => $name, 'email' => $email, 'customer_type' => $customerType],
            [
                'code' => 'required|max:30',
                'name' => 'required|max:180',
                'email' => 'nullable|email|max:120',
                'customer_type' => 'required|in:retail,farmer,agent,cooperative',
            ],
            [
                'code' => 'Mã khách hàng',
                'name' => 'Tên khách hàng',
                'email' => 'Email',
                'customer_type' => 'Nhóm khách hàng',
            ]
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/customers');
        }

        if ($model->existsByCode($code)) {
            Session::setFlash('danger', 'Mã khách hàng đã tồn tại.');
            $this->redirect('/customers');
        }

        $user = auth_user();
        $userId = (int) ($user['id'] ?? 1);

        $data = [
            'code' => $code,
            'name' => $name,
            'phone' => $this->nullIfEmpty('phone'),
            'email' => $email !== '' ? $email : null,
            'address' => $this->nullIfEmpty('address'),
            'customer_type' => $customerType,
            'tax_code' => $this->nullIfEmpty('tax_code'),
            'growing_area' => $this->nullIfEmpty('growing_area'),
            'crop_type' => $this->nullIfEmpty('crop_type'),
            'season_note' => $this->nullIfEmpty('season_note'),
            'credit_limit' => max(0, (float) $this->input('credit_limit', 0)),
            'opening_debt' => max(0, (float) $this->input('opening_debt', 0)),
            'is_walk_in' => 0,
            'is_active' => 1,
        ];

        $newId = $model->createCustomer($data, $userId);
        Session::setFlash('success', 'Thêm khách hàng thành công.');
        $this->redirect('/customers/' . $newId);
    }

    public function show(string $id): void
    {
        $customer = (new Customer())->findDetail((int) $id);
        if ($customer === null) {
            Session::setFlash('danger', 'Không tìm thấy khách hàng.');
            $this->redirect('/customers');
        }

        $this->view('customers/detail', [
            'pageTitle' => $customer['name'],
            'customer' => $customer,
        ]);
    }

    public function update(string $id): void
    {
        $customerId = (int) $id;
        $model = new Customer();
        $existing = $model->find($customerId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy khách hàng.');
            $this->redirect('/customers');
        }

        $code = strtoupper(trim((string) $this->input('code', '')));
        $name = trim((string) $this->input('name', ''));
        $email = trim((string) $this->input('email', ''));
        $customerType = (string) $this->input('customer_type', 'farmer');

        $validator = new Validator();
        if (!$validator->validate(
            ['code' => $code, 'name' => $name, 'email' => $email, 'customer_type' => $customerType],
            [
                'code' => 'required|max:30',
                'name' => 'required|max:180',
                'email' => 'nullable|email|max:120',
                'customer_type' => 'required|in:retail,farmer,agent,cooperative',
            ],
            [
                'code' => 'Mã khách hàng',
                'name' => 'Tên khách hàng',
                'email' => 'Email',
                'customer_type' => 'Nhóm khách hàng',
            ]
        )) {
            Session::setFlash('danger', (string) $validator->firstError());
            $this->redirect('/customers/' . $customerId);
        }

        if ($model->existsByCode($code, $customerId)) {
            Session::setFlash('danger', 'Mã khách hàng đã tồn tại.');
            $this->redirect('/customers/' . $customerId);
        }

        $data = [
            'code' => $code,
            'name' => $name,
            'phone' => $this->nullIfEmpty('phone'),
            'email' => $email !== '' ? $email : null,
            'address' => $this->nullIfEmpty('address'),
            'customer_type' => $customerType,
            'tax_code' => $this->nullIfEmpty('tax_code'),
            'growing_area' => $this->nullIfEmpty('growing_area'),
            'crop_type' => $this->nullIfEmpty('crop_type'),
            'season_note' => $this->nullIfEmpty('season_note'),
            'credit_limit' => max(0, (float) $this->input('credit_limit', 0)),
        ];

        $model->updateById($customerId, $data);
        AuditLogger::log('update', 'customers', $customerId, $existing, $data);

        Session::setFlash('success', 'Cập nhật khách hàng thành công.');
        $this->redirect('/customers/' . $customerId);
    }

    public function toggleStatus(string $id): void
    {
        $customerId = (int) $id;
        $model = new Customer();
        $existing = $model->find($customerId);
        if ($existing === null) {
            Session::setFlash('danger', 'Không tìm thấy khách hàng.');
            $this->redirect('/customers');
        }

        if ((int) $existing['is_walk_in'] === 1) {
            Session::setFlash('warning', 'Không thể ngừng hoạt động tài khoản Khách lẻ mặc định.');
            $this->redirect('/customers');
        }

        $newStatus = ((int) $existing['is_active'] === 1) ? 0 : 1;
        $model->updateById($customerId, ['is_active' => $newStatus]);
        AuditLogger::log('toggle_status', 'customers', $customerId, ['is_active' => $existing['is_active']], ['is_active' => $newStatus]);

        Session::setFlash('success', $newStatus === 1 ? 'Đã kích hoạt lại khách hàng.' : 'Đã ngừng hoạt động khách hàng.');
        $this->redirect('/customers');
    }

    private function nullIfEmpty(string $key): ?string
    {
        $val = trim((string) $this->input($key, ''));
        return $val !== '' ? $val : null;
    }
}
