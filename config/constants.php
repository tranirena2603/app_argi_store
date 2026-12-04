<?php

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}
if (!defined('APP_PATH')) {
    define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');
}
if (!defined('VIEW_PATH')) {
    define('VIEW_PATH', APP_PATH . DIRECTORY_SEPARATOR . 'Views');
}
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');
}
if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
}
if (!defined('LOG_PATH')) {
    define('LOG_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs');
}
if (!defined('UPLOAD_PATH')) {
    define('UPLOAD_PATH', PUBLIC_PATH . DIRECTORY_SEPARATOR . 'uploads');
}
if (!defined('BACKUP_PATH')) {
    define('BACKUP_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'backups');
}
if (!defined('EXPORT_PATH')) {
    define('EXPORT_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'exports');
}

return [
    'roles' => [
        'admin' => 'Admin',
        'manager' => 'Quản lý cửa hàng',
        'cashier' => 'Nhân viên bán hàng',
        'warehouse' => 'Nhân viên kho',
        'accountant' => 'Nhân viên kế toán',
    ],
    'user_statuses' => [
        'active' => 'Đang hoạt động',
        'inactive' => 'Ngừng hoạt động',
        'locked' => 'Đã khóa',
    ],
    'customer_types' => [
        'retail' => 'Khách lẻ',
        'farmer' => 'Nông dân',
        'agent' => 'Đại lý',
        'cooperative' => 'Hợp tác xã',
    ],
];
