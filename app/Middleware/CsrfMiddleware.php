<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;
use App\Helpers\Security;

/**
 * Bao ve CSRF cho toan bo request POST / PUT / PATCH / DELETE va AJAX
 */
class CsrfMiddleware
{
    public function handle(): void
    {
        $tokenName = Security::csrfTokenName();
        $token = $_POST[$tokenName] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

        if ($token === null) {
            $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
            if (strpos($contentType, 'application/json') !== false) {
                $raw = file_get_contents('php://input');
                if ($raw !== false && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && isset($decoded[$tokenName])) {
                        $token = (string) $decoded[$tokenName];
                    }
                }
            }
        }

        if (Security::verifyCsrfToken(is_string($token) ? $token : null)) {
            return;
        }

        http_response_code(419);

        if ($this->isAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Phiên làm việc đã hết hạn hoặc CSRF token không hợp lệ. Vui lòng tải lại trang.',
                'data' => null,
                'errors' => [],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        Session::setFlash('danger', 'Phiên làm việc đã hết hạn hoặc biểu mẫu không hợp lệ. Vui lòng thử lại.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url('/login');
        header('Location: ' . $referer);
        exit;
    }

    private function isAjaxRequest(): bool
    {
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        return $requestedWith === 'xmlhttprequest'
            || strpos($accept, 'application/json') !== false
            || strpos($uri, '/api/') !== false;
    }
}
