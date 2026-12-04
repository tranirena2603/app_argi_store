<?php

declare(strict_types=1);

use App\Core\Logger;
use App\Core\Router;
use App\Core\Session;

$rootPath = dirname(__DIR__);

// 1. Nap cau hinh ung dung va hang so he thong
$appConfig = require $rootPath . '/config/app.php';
require $rootPath . '/config/constants.php';

date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Ho_Chi_Minh');

// 2. Nap Composer PSR-4 autoload (hoac fallback PSR-4 noi bo khi chua chay composer install)
$composerAutoload = $rootPath . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require $composerAutoload;
} else {
    spl_autoload_register(static function (string $class) use ($rootPath): void {
        $prefix = 'App\\';
        if (strpos($class, $prefix) !== 0) {
            return;
        }
        $relativeClass = substr($class, strlen($prefix));
        $file = $rootPath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
            . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

// 3. Nap cac ham helper toan cuc
require APP_PATH . '/Helpers/functions.php';

// 4. Cau hinh xu ly loi & ngoai le toan cuc
$isDebug = (bool) ($appConfig['debug'] ?? false);
ini_set('display_errors', $isDebug ? '1' : '0');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e) use ($isDebug): void {
    Logger::error($e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    http_response_code(500);

    $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $isAjax = $requestedWith === 'xmlhttprequest'
        || strpos($accept, 'application/json') !== false
        || strpos($uri, '/api/') !== false;

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $isDebug ? $e->getMessage() : 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.',
            'data' => null,
            'errors' => [],
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    if ($isDebug) {
        echo '<pre style="padding:16px;background:#111827;color:#f9fafb;font-family:monospace;">';
        echo e($e->getMessage() . "\n\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString());
        echo '</pre>';
        return;
    }

    $view500 = VIEW_PATH . '/errors/500.php';
    if (is_file($view500)) {
        require $view500;
        return;
    }

    echo '500 - Da xay ra loi he thong.';
});

// 5. Khoi tao Session bao mat
Session::start($appConfig['session'] ?? []);

// 6. Khoi tao Router va dieu phoi Request
$router = new Router();
require $rootPath . '/routes/web.php';
$router->dispatch();
