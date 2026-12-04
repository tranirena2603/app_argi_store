<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use RuntimeException;

/**
 * Bo dinh tuyen HTTP & Middleware Dispatcher
 */
class Router
{
    /** @var array<int, array<string, mixed>> */
    private array $routes = [];

    public function get(string $path, $handler, array $middlewares = []): self
    {
        return $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, $handler, array $middlewares = []): self
    {
        return $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function put(string $path, $handler, array $middlewares = []): self
    {
        return $this->addRoute('PUT', $path, $handler, $middlewares);
    }

    public function delete(string $path, $handler, array $middlewares = []): self
    {
        return $this->addRoute('DELETE', $path, $handler, $middlewares);
    }

    public function addRoute(string $method, string $path, $handler, array $middlewares = []): self
    {
        $normalizedPath = $this->normalizePath($path);
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalizedPath);
        $regex = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $normalizedPath,
            'regex' => $regex,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];

        return $this;
    }

    public function dispatch(): void
    {
        $requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($requestMethod === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $requestMethod = $override;
            }
        }

        $requestPath = $this->resolveCurrentPath();

        // Bao ve CSRF mac dinh cho moi request thay doi du lieu
        if (in_array($requestMethod, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            (new CsrfMiddleware())->handle();
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }

            if (preg_match($route['regex'], $requestPath, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }

                $this->runMiddlewares($route['middlewares']);
                $this->invokeHandler($route['handler'], $params);
                return;
            }
        }

        $this->handleNotFound($requestPath);
    }

    private function runMiddlewares(array $middlewares): void
    {
        foreach ($middlewares as $middleware) {
            if ($middleware === 'auth') {
                (new AuthMiddleware())->handle();
            } elseif ($middleware === 'guest') {
                (new AuthMiddleware())->handleGuestOnly();
            } elseif ($middleware === 'csrf') {
                (new CsrfMiddleware())->handle();
            } elseif (strpos($middleware, 'permission:') === 0) {
                $permission = substr($middleware, strlen('permission:'));
                (new RoleMiddleware())->handle($permission);
            } elseif (strpos($middleware, 'role:') === 0) {
                $role = substr($middleware, strlen('role:'));
                (new RoleMiddleware())->handleRole($role);
            }
        }
    }

    private function invokeHandler($handler, array $params): void
    {
        if (is_callable($handler)) {
            call_user_func_array($handler, array_values($params));
            return;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$controllerClass, $method] = $handler;
        } elseif (is_string($handler) && strpos($handler, '@') !== false) {
            [$controllerClass, $method] = explode('@', $handler, 2);
            if (strpos($controllerClass, '\\') === false) {
                $controllerClass = 'App\\Controllers\\' . $controllerClass;
            }
        } else {
            throw new RuntimeException('Route handler khong hop le.');
        }

        if (!class_exists($controllerClass)) {
            throw new RuntimeException("Khong tim thay Controller: {$controllerClass}");
        }

        $controller = new $controllerClass();
        if (!method_exists($controller, $method)) {
            throw new RuntimeException("Khong tim thay phuong thuc {$controllerClass}::{$method}()");
        }

        call_user_func_array([$controller, $method], array_values($params));
    }

    private function resolveCurrentPath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? rawurldecode($path) : '/';

        // Loai bo base path khi chay trong thu muc con (vd: /app_agri_store/public hoac /app_agri_store)
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $scriptDir = rtrim(dirname($scriptName), '/');
        $rootDir = preg_replace('#/public$#', '', $scriptDir);

        if ($scriptDir !== '' && $scriptDir !== '/' && strpos($path, $scriptDir) === 0) {
            $path = substr($path, strlen($scriptDir));
        } elseif ($rootDir !== '' && $rootDir !== '/' && strpos($path, $rootDir) === 0) {
            $path = substr($path, strlen($rootDir));
        }

        if (strpos($path, '/index.php') === 0) {
            $path = substr($path, strlen('/index.php'));
        }

        return $this->normalizePath($path === '' ? '/' : $path);
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }

    private function handleNotFound(string $requestPath): void
    {
        http_response_code(404);

        if ($this->isAjaxRequest($requestPath)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Không tìm thấy đường dẫn hoặc tài nguyên yêu cầu.',
                'data' => null,
                'errors' => [],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $viewFile = VIEW_PATH . '/errors/404.php';
        if (is_file($viewFile)) {
            $pageTitle = '404 - Không tìm thấy trang';
            require $viewFile;
            return;
        }

        echo '404 - Khong tim thay trang';
    }

    private function isAjaxRequest(string $requestPath): bool
    {
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        return $requestedWith === 'xmlhttprequest'
            || strpos($accept, 'application/json') !== false
            || strpos($requestPath, '/api/') === 0;
    }
}
