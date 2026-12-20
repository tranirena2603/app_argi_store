<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Read-only metadata, table browsing, and SQL execution for the admin explorer.
 */
class DatabaseExplorer
{
    private const MAX_QUERY_ROWS = 1000;
    private const MAX_PAGE_SIZE = 100;
    private const MAX_CELL_BYTES = 16384;
    private const MAX_RESULT_BYTES = 2097152;

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getExplorerPdo();
    }

    public function connectionInfo(): array
    {
        return [
            'database' => (string) $this->pdo->query('SELECT DATABASE()')->fetchColumn(),
            'server' => (string) $this->pdo->query('SELECT VERSION()')->fetchColumn(),
        ];
    }

    public function tables(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT TABLE_NAME AS name, TABLE_TYPE AS type, TABLE_ROWS AS approximate_rows
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
             ORDER BY TABLE_NAME'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function structure(string $table): array
    {
        $this->assertTableExists($table);

        $columns = $this->pdo->prepare(
            'SELECT COLUMN_NAME AS name, COLUMN_TYPE AS data_type, IS_NULLABLE AS nullable,
                    COLUMN_DEFAULT AS default_value, COLUMN_KEY AS column_key, EXTRA AS extra
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table
             ORDER BY ORDINAL_POSITION'
        );
        $columns->execute(['table' => $table]);

        $indexes = $this->pdo->prepare(
            'SELECT INDEX_NAME AS name, NON_UNIQUE AS non_unique, SEQ_IN_INDEX AS sequence,
                    COLUMN_NAME AS column_name, INDEX_TYPE AS index_type
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table
             ORDER BY INDEX_NAME, SEQ_IN_INDEX'
        );
        $indexes->execute(['table' => $table]);

        return [
            'columns' => $columns->fetchAll(),
            'indexes' => $indexes->fetchAll(),
        ];
    }

    public function browse(string $table, int $page, int $pageSize, string $search, string $sort, string $direction): array
    {
        $this->assertTableExists($table);
        $pageSize = max(10, min(self::MAX_PAGE_SIZE, $pageSize));
        $page = max(1, min(100000, $page));
        $offset = ($page - 1) * $pageSize;
        $structure = $this->structure($table);
        $columnNames = array_column($structure['columns'], 'name');
        $whereSql = '';
        $params = [];

        if ($search !== '') {
            $searchableColumns = array_filter(
                $structure['columns'],
                static fn(array $column): bool => !in_array(
                    strtolower((string) $column['data_type']),
                    ['binary', 'varbinary', 'tinyblob', 'blob', 'mediumblob', 'longblob', 'geometry', 'point', 'linestring', 'polygon'],
                    true
                )
            );

            if ($searchableColumns !== []) {
                $searchParts = [];
                foreach (array_values($searchableColumns) as $index => $column) {
                    $identifier = $this->quoteIdentifier((string) $column['name']);
                    $searchParts[] = 'CAST(' . $identifier . ' AS CHAR)';
                    $params['search_' . $index] = '%' . $search . '%';
                }

                $conditions = [];
                foreach (array_keys($searchParts) as $index) {
                    $conditions[] = $searchParts[$index] . ' LIKE :search_' . $index;
                }
                $whereSql = ' WHERE (' . implode(' OR ', $conditions) . ')';
            }
        }

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM ' . $this->quoteIdentifier($table) . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $orderSql = '';
        if ($sort !== '' && in_array($sort, $columnNames, true)) {
            $orderSql = ' ORDER BY ' . $this->quoteIdentifier($sort)
                . (strtolower($direction) === 'desc' ? ' DESC' : ' ASC');
        }

        $sql = 'SELECT * FROM ' . $this->quoteIdentifier($table) . $whereSql . $orderSql
            . ' LIMIT ' . $pageSize . ' OFFSET ' . $offset;
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $result = $this->fetchRows($statement, $pageSize);

        return [
            'columns' => $columnNames,
            'rows' => $result['rows'],
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'pages' => max(1, (int) ceil($total / $pageSize)),
            'truncated' => $result['truncated'],
        ];
    }

    public function runQuery(string $sql): array
    {
        if (trim($sql) === '' || strlen($sql) > 100000) {
            throw new \InvalidArgumentException('Nhập câu SQL và giới hạn độ dài tối đa 100 KB.');
        }

        $tokens = $this->tokenize($sql);
        if ($tokens === []) {
            throw new \InvalidArgumentException('Câu SQL không hợp lệ hoặc đang trống.');
        }

        $statementType = $tokens[0];
        if (!in_array($statementType, ['SELECT', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN'], true)) {
            throw new \InvalidArgumentException('Chỉ chấp nhận SELECT, SHOW, DESCRIBE, DESC hoặc EXPLAIN.');
        }

        if ($statementType === 'SELECT') {
            $this->assertSafeSelect($tokens);
            $sql = 'SELECT /*+ MAX_EXECUTION_TIME(5000) */ * FROM (' . "\n" . trim(rtrim(trim($sql), ';')) . "\n"
                . ') AS agri_explorer_result LIMIT ' . (self::MAX_QUERY_ROWS + 1);
        } elseif ($statementType === 'EXPLAIN') {
            if (!in_array('SELECT', $tokens, true) || in_array('ANALYZE', $tokens, true)) {
                throw new \InvalidArgumentException('EXPLAIN chỉ hỗ trợ kế hoạch SELECT; EXPLAIN ANALYZE không được phép.');
            }
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute();
        $columns = [];
        for ($index = 0; $index < $statement->columnCount(); $index++) {
            $metadata = $statement->getColumnMeta($index);
            $columns[] = is_array($metadata) && isset($metadata['name'])
                ? (string) $metadata['name']
                : 'Column ' . ($index + 1);
        }

        $result = $this->fetchRows($statement, self::MAX_QUERY_ROWS + 1, PDO::FETCH_NUM);
        $rows = array_slice($result['rows'], 0, self::MAX_QUERY_ROWS);

        return [
            'columns' => $columns,
            'rows' => $rows,
            'row_count' => count($rows),
            'truncated' => $result['truncated'] || count($result['rows']) > self::MAX_QUERY_ROWS,
            'statement' => $statementType,
        ];
    }

    private function assertSafeSelect(array $tokens): void
    {
        foreach (['INTO', 'OUTFILE', 'DUMPFILE'] as $forbidden) {
            if (in_array($forbidden, $tokens, true)) {
                throw new \InvalidArgumentException('SELECT INTO và truy vấn ghi tệp không được phép.');
            }
        }

        for ($index = 0; $index < count($tokens); $index++) {
            if (
                $tokens[$index] === 'FOR'
                && in_array($tokens[$index + 1] ?? '', ['UPDATE', 'SHARE'], true)
            ) {
                throw new \InvalidArgumentException('SELECT khóa dòng không được phép trong Explorer.');
            }
            if (
                $tokens[$index] === 'LOCK'
                && ($tokens[$index + 1] ?? '') === 'IN'
                && ($tokens[$index + 2] ?? '') === 'SHARE'
            ) {
                throw new \InvalidArgumentException('SELECT khóa dòng không được phép trong Explorer.');
            }
            if (
                in_array($tokens[$index], [
                    'SLEEP', 'BENCHMARK', 'LOAD_FILE', 'GET_LOCK', 'RELEASE_LOCK',
                    'IS_FREE_LOCK', 'MASTER_POS_WAIT', 'WAIT_FOR_EXECUTED_GTID_SET',
                ], true)
            ) {
                throw new \InvalidArgumentException('Hàm có thể gây chờ hoặc truy cập tệp không được phép.');
            }
        }
    }

    /**
     * Tokenizes statement words while ignoring quoted text and ordinary comments.
     * The MySQL read-only account remains the primary write-protection boundary.
     */
    private function tokenize(string $sql): array
    {
        $tokens = [];
        $length = strlen($sql);
        $terminated = false;
        $semicolonCount = 0;

        for ($index = 0; $index < $length;) {
            $char = $sql[$index];
            if (ctype_space($char)) {
                $index++;
                continue;
            }

            if ($char === '#' || ($char === '-' && ($sql[$index + 1] ?? '') === '-' && ctype_space($sql[$index + 2] ?? ' '))) {
                $newline = strpos($sql, "\n", $index);
                $index = $newline === false ? $length : $newline + 1;
                continue;
            }

            if ($char === '/' && ($sql[$index + 1] ?? '') === '*') {
                if (($sql[$index + 2] ?? '') === '!' || ($sql[$index + 2] ?? '') === '+') {
                    throw new \InvalidArgumentException('Optimizer và executable comments không được phép trong Explorer.');
                }
                $end = strpos($sql, '*/', $index + 2);
                $index = $end === false ? $length : $end + 2;
                continue;
            }

            if ($char === ';') {
                $semicolonCount++;
                if ($terminated || $semicolonCount > 1) {
                    throw new \InvalidArgumentException('Chỉ cho phép một câu SQL trong mỗi request.');
                }
                if (trim(substr($sql, $index + 1)) !== '') {
                    throw new \InvalidArgumentException('Dấu kết thúc câu lệnh chỉ được đặt ở cuối truy vấn.');
                }
                $terminated = true;
                $index++;
                continue;
            }

            if ($terminated) {
                throw new \InvalidArgumentException('Không được đặt nội dung SQL sau dấu kết thúc câu lệnh.');
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $index++;
                while ($index < $length) {
                    if ($sql[$index] === '\\' && $quote !== '`') {
                        $index += 2;
                        continue;
                    }
                    if ($sql[$index] === $quote) {
                        if (($sql[$index + 1] ?? '') === $quote) {
                            $index += 2;
                            continue;
                        }
                        $index++;
                        break;
                    }
                    $index++;
                }
                continue;
            }

            if ($char === '@' || ($char === ':' && ($sql[$index + 1] ?? '') === '=')) {
                throw new \InvalidArgumentException('SQL user variables không được phép.');
            }

            if (preg_match('/[A-Za-z_]/', $char) === 1) {
                $start = $index;
                while ($index < $length && preg_match('/[A-Za-z0-9_$]/', $sql[$index]) === 1) {
                    $index++;
                }
                $tokens[] = strtoupper(substr($sql, $start, $index - $start));
                continue;
            }

            $index++;
        }

        return $tokens;
    }

    private function fetchRows(PDOStatement $statement, int $rowLimit, int $fetchMode = PDO::FETCH_ASSOC): array
    {
        $rows = [];
        $resultBytes = 0;
        $truncated = false;

        while (($row = $statement->fetch($fetchMode)) !== false) {
            if (count($rows) >= $rowLimit) {
                $truncated = true;
                break;
            }

            $normalized = [];
            foreach ($row as $key => $value) {
                if (is_resource($value)) {
                    $value = stream_get_contents($value, self::MAX_CELL_BYTES + 1);
                }
                if (is_string($value)) {
                    if (function_exists('mb_check_encoding') && !mb_check_encoding($value, 'UTF-8')) {
                        $value = '[binary data omitted]';
                        $truncated = true;
                    } elseif (strlen($value) > self::MAX_CELL_BYTES) {
                        $value = mb_strcut($value, 0, self::MAX_CELL_BYTES, 'UTF-8') . '… [truncated]';
                        $truncated = true;
                    }
                }

                if (is_string($value)) {
                    $resultBytes += strlen($value);
                    if ($resultBytes > self::MAX_RESULT_BYTES) {
                        $truncated = true;
                        break 2;
                    }
                }
                $normalized[$key] = $value;
            }
            $rows[] = $normalized;
        }

        return ['rows' => $rows, 'truncated' => $truncated];
    }

    private function assertTableExists(string $table): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table'
        );
        $stmt->execute(['table' => $table]);

        if ((int) $stmt->fetchColumn() === 0) {
            throw new \InvalidArgumentException('Không tìm thấy bảng trong cơ sở dữ liệu đang kết nối.');
        }
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
