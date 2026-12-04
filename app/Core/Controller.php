<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Base Controller cung cap render View, JSON Response va doc du lieu Request
 */
abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'main'): void
    {
        $viewPath = VIEW_PATH . '/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($viewPath)) {
            throw new RuntimeException("Khong tim thay file view: {$viewPath}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutPath = VIEW_PATH . '/layouts/' . $layout . '.php';
        if (!is_file($layoutPath)) {
            throw new RuntimeException("Khong tim thay layout: {$layoutPath}");
        }

        require $layoutPath;
    }

    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function jsonSuccess(string $message = 'Thành công', $data = null, int $statusCode = 200): void
    {
        $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => [],
        ], $statusCode);
    }

    protected function jsonError(string $message = 'Có lỗi xảy ra', array $errors = [], int $statusCode = 400): void
    {
        $this->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $statusCode);
    }

    protected function redirect(string $path): void
    {
        $target = strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0
            ? $path
            : url($path);

        header('Location: ' . $target);
        exit;
    }

    protected function isAjax(): bool
    {
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        return $requestedWith === 'xmlhttprequest'
            || strpos($accept, 'application/json') !== false
            || strpos($uri, '/api/') !== false;
    }

    protected function input(string $key, $default = null)
    {
        $body = $this->allInput();
        return $body[$key] ?? $default;
    }

    protected function allInput(): array
    {
        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        if (strpos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            if ($raw !== false && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return array_merge($_GET, $_POST);
    }
}
