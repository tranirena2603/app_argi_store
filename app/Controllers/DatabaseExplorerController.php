<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Core\Session;
use App\Models\DatabaseExplorer;
use InvalidArgumentException;
use PDOException;
use RuntimeException;
use Throwable;

class DatabaseExplorerController extends Controller
{
    private const HISTORY_KEY = '_database_explorer_history';
    private const MAX_HISTORY = 30;

    public function index(): void
    {
        $connection = null;
        $tables = [];
        $connectionError = null;

        try {
            $explorer = new DatabaseExplorer();
            $loadedConnection = $explorer->connectionInfo();
            $loadedTables = $explorer->tables();
            $connection = $loadedConnection;
            $tables = $loadedTables;
        } catch (Throwable $e) {
            $connectionError = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Không thể khởi tạo kết nối Database Explorer chỉ đọc.';
            Logger::warning('Database Explorer connection unavailable.');
        }

        $this->view('database/index', [
            'pageTitle' => 'Database Explorer',
            'connection' => $connection,
            'tables' => $tables,
            'connectionError' => $connectionError,
            'pageStyles' => $this->pageStyles(),
            'pageScripts' => $this->pageScripts(),
        ]);
    }

    public function tables(): void
    {
        try {
            $explorer = new DatabaseExplorer();
            $this->jsonSuccess('Đã tải danh sách bảng.', [
                'connection' => $explorer->connectionInfo(),
                'tables' => $explorer->tables(),
            ]);
        } catch (Throwable $e) {
            $this->handleApiError($e, 'tables');
        }
    }

    public function structure(string $table): void
    {
        try {
            $this->jsonSuccess('Đã tải cấu trúc bảng.', (new DatabaseExplorer())->structure($table));
        } catch (Throwable $e) {
            $this->handleApiError($e, 'structure');
        }
    }

    public function browse(string $table): void
    {
        $page = max(1, (int) $this->input('page', 1));
        $pageSize = max(10, min(100, (int) $this->input('page_size', 50)));
        $searchInput = $this->input('search', '');
        $sortInput = $this->input('sort', '');
        $directionInput = $this->input('direction', 'asc');
        if (!is_string($searchInput) || !is_string($sortInput) || !is_string($directionInput)) {
            $this->jsonError('Bộ lọc truy vấn không hợp lệ.', [], 422);
            return;
        }
        $search = mb_substr(trim($searchInput), 0, 200, 'UTF-8');
        $sort = mb_substr($sortInput, 0, 128, 'UTF-8');
        $direction = strtolower($directionInput);

        try {
            $data = (new DatabaseExplorer())->browse($table, $page, $pageSize, $search, $sort, $direction);
            $this->jsonSuccess('Đã tải dữ liệu bảng.', $data);
        } catch (Throwable $e) {
            $this->handleApiError($e, 'browse');
        }
    }

    public function query(): void
    {
        $sqlInput = $this->input('sql', '');
        if (!is_string($sqlInput)) {
            $this->jsonError('Câu SQL phải là chuỗi văn bản.', [], 422);
            return;
        }
        $sql = $sqlInput;
        $user = auth_user();
        $userId = (int) ($user['id'] ?? 0);
        $startedAt = microtime(true);

        try {
            $result = (new DatabaseExplorer())->runQuery($sql);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $this->recordHistory($sql, $user, $durationMs, $result['row_count'], true, null);
            Logger::info('Database Explorer query executed.', [
                'user_id' => $userId,
                'username' => (string) ($user['username'] ?? ''),
                'sql_sha256' => hash('sha256', trim($sql)),
                'statement' => $result['statement'],
                'row_count' => $result['row_count'],
                'duration_ms' => $durationMs,
            ]);

            $result['duration_ms'] = $durationMs;
            $this->jsonSuccess('Truy vấn đã thực thi.', $result);
        } catch (InvalidArgumentException $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $this->recordHistory($sql, $user, $durationMs, 0, false, $e->getMessage());
            Logger::warning('Database Explorer query rejected by policy.', [
                'user_id' => $userId,
                'username' => (string) ($user['username'] ?? ''),
                'sql_sha256' => hash('sha256', trim($sql)),
                'duration_ms' => $durationMs,
            ]);
            $this->jsonError($e->getMessage(), [], 422);
        } catch (PDOException $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $this->recordHistory($sql, $user, $durationMs, 0, false, $e->getMessage());
            Logger::warning('Database Explorer SQL execution failed.', [
                'user_id' => $userId,
                'username' => (string) ($user['username'] ?? ''),
                'sql_sha256' => hash('sha256', trim($sql)),
                'sqlstate' => (string) $e->getCode(),
                'duration_ms' => $durationMs,
            ]);
            $this->jsonError('Lỗi SQL: ' . $e->getMessage(), [], 422);
        } catch (RuntimeException $e) {
            Logger::warning('Database Explorer read-only connection unavailable.', ['user_id' => $userId]);
            $this->jsonError($e->getMessage(), [], 503);
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $this->recordHistory($sql, $user, $durationMs, 0, false, 'Lỗi hệ thống khi chạy truy vấn.');
            Logger::error('Unexpected Database Explorer query failure.', [
                'user_id' => $userId,
                'sql_sha256' => hash('sha256', trim($sql)),
            ]);
            $this->jsonError('Không thể thực thi truy vấn do lỗi hệ thống.', [], 500);
        }
    }

    public function history(): void
    {
        $history = Session::get(self::HISTORY_KEY, []);
        $this->jsonSuccess('Đã tải lịch sử truy vấn.', is_array($history) ? $history : []);
    }

    private function recordHistory(
        string $sql,
        ?array $user,
        int $durationMs,
        int $rowCount,
        bool $success,
        ?string $error
    ): void {
        $history = Session::get(self::HISTORY_KEY, []);
        if (!is_array($history)) {
            $history = [];
        }

        array_unshift($history, [
            'sql' => $sql,
            'user' => (string) ($user['full_name'] ?? $user['username'] ?? 'Admin'),
            'executed_at' => date(DATE_ATOM),
            'duration_ms' => $durationMs,
            'row_count' => $rowCount,
            'success' => $success,
            'error' => $error,
        ]);
        Session::set(self::HISTORY_KEY, array_slice($history, 0, self::MAX_HISTORY));
    }

    private function handleApiError(Throwable $e, string $operation): void
    {
        if ($e instanceof InvalidArgumentException) {
            $this->jsonError($e->getMessage(), [], 404);
            return;
        }
        if ($e instanceof RuntimeException) {
            $this->jsonError($e->getMessage(), [], 503);
            return;
        }

        Logger::warning('Database Explorer API operation failed.', ['operation' => $operation]);
        $this->jsonError('Không thể tải dữ liệu Database Explorer.', [], 500);
    }

    private function pageStyles(): string
    {
        return '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">'
            . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/material-darker.min.css">'
            . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/show-hint.min.css">'
            . '<link rel="stylesheet" href="' . e(asset('assets/css/database-explorer.css')) . '">';
    }

    private function pageScripts(): string
    {
        return '<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>'
            . '<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/sql/sql.min.js"></script>'
            . '<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/closebrackets.min.js"></script>'
            . '<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/show-hint.min.js"></script>'
            . '<script src="' . e(asset('assets/js/database-explorer.js')) . '"></script>';
    }
}
