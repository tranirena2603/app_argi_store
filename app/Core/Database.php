<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

/**
 * Lop ket noi PDO MySQL Singleton va ho tro Transaction an toan
 */
class Database
{
    private static ?self $instance = null;
    private static ?PDO $explorerPdo = null;
    private PDO $pdo;

    private function __construct(array $config)
    {
        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $config['connection'] ?? 'mysql',
            $config['host'] ?? '127.0.0.1',
            (int) ($config['port'] ?? 3306),
            $config['database'] ?? 'agri_store',
            $config['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];

        try {
            $this->pdo = new PDO(
                $dsn,
                (string) ($config['username'] ?? 'root'),
                (string) ($config['password'] ?? ''),
                $options
            );
            $this->pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            Logger::error('Ket noi co so du lieu that bai: ' . $e->getMessage());
            throw $e;
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            $config = require ROOT_PATH . '/config/database.php';
            self::$instance = new self($config);
        }

        return self::$instance;
    }

    public static function getExplorerPdo(): PDO
    {
        if (self::$explorerPdo !== null) {
            return self::$explorerPdo;
        }

        $config = require ROOT_PATH . '/config/database.php';
        $username = trim((string) env_val('DB_EXPLORER_USERNAME', ''));
        $password = (string) env_val('DB_EXPLORER_PASSWORD', '');
        $database = (string) ($config['database'] ?? 'agri_store');

        if ($username === '' || $password === '' || strcasecmp($username, 'root') === 0) {
            throw new \RuntimeException('Tài khoản MySQL chỉ đọc cho Database Explorer chưa được cấu hình.');
        }

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $config['connection'] ?? 'mysql',
            $config['host'] ?? '127.0.0.1',
            (int) ($config['port'] ?? 3306),
            $database,
            $config['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => 5,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ];

        try {
            $pdo = new PDO($dsn, $username, $password, $options);
            self::assertExplorerReadOnly($pdo, $username, $database);
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("SET time_zone = '+07:00'");
            $serverVersion = strtolower((string) $pdo->query('SELECT VERSION()')->fetchColumn());
            if (strpos($serverVersion, 'mariadb') !== false) {
                $pdo->exec('SET SESSION max_statement_time = 5');
            } else {
                $pdo->exec('SET SESSION max_execution_time = 5000');
            }
        } catch (Throwable $e) {
            throw new \RuntimeException(
                'Không thể khởi tạo kết nối Database Explorer chỉ đọc. Hãy kiểm tra tài khoản và quyền MySQL.',
                0,
                $e
            );
        }

        self::$explorerPdo = $pdo;
        return self::$explorerPdo;
    }

    private static function assertExplorerReadOnly(PDO $pdo, string $username, string $database): void
    {
        $currentDatabase = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $currentUser = (string) $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
        $currentUsername = explode('@', $currentUser, 2)[0];

        if (
            $currentDatabase !== $database
            || strcasecmp($currentUsername, $username) !== 0
            || strcasecmp($currentUsername, 'root') === 0
        ) {
            throw new \RuntimeException('Tài khoản Explorer không khớp với cơ sở dữ liệu hoặc username đã cấu hình.');
        }

        $hasDatabaseSelect = false;
        $grants = $pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($grants as $grant) {
            if (
                stripos((string) $grant, 'WITH GRANT OPTION') !== false
                || !preg_match('/^GRANT\s+(.+?)\s+ON\s+(.+?)\s+TO\s+.+$/i', (string) $grant, $matches)
            ) {
                throw new \RuntimeException('Chỉ chấp nhận quyền chỉ đọc được cấp trực tiếp cho tài khoản Explorer.');
            }

            $privileges = array_map(
                static fn(string $privilege): string => strtoupper(trim($privilege)),
                explode(',', $matches[1])
            );
            $scope = str_replace('`', '', trim($matches[2]));

            if ($scope === '*.*' && $privileges === ['USAGE']) {
                continue;
            }

            if ($scope === $database . '.*' && !array_diff($privileges, ['SELECT', 'SHOW VIEW'])) {
                $hasDatabaseSelect = $hasDatabaseSelect || in_array('SELECT', $privileges, true);
                continue;
            }

            throw new \RuntimeException('Tài khoản Explorer có quyền MySQL vượt quá phạm vi chỉ đọc.');
        }

        if (!$hasDatabaseSelect) {
            throw new \RuntimeException('Tài khoản Explorer cần quyền SELECT chỉ trên cơ sở dữ liệu ứng dụng.');
        }
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchColumn(string $sql, array $params = [], int $column = 0)
    {
        return $this->query($sql, $params)->fetchColumn($column);
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        if ($this->pdo->inTransaction()) {
            return true;
        }
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        if (!$this->pdo->inTransaction()) {
            return false;
        }
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        if (!$this->pdo->inTransaction()) {
            return false;
        }
        return $this->pdo->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    /**
     * Thuc thi callback trong mot DB Transaction tu dong commit/rollback
     *
     * @return mixed
     */
    public function transaction(callable $callback)
    {
        $startedHere = !$this->pdo->inTransaction();
        if ($startedHere) {
            $this->pdo->beginTransaction();
        }

        try {
            $result = $callback($this);
            if ($startedHere) {
                $this->pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($startedHere && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
