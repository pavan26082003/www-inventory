<?php
declare(strict_types=1);

namespace App\Models;

use Config\RestDatabase;
use mysqli;
use mysqli_result;
use mysqli_stmt;
use RuntimeException;

abstract class RestBaseModel
{
    protected mysqli $db;

    /** @var array<string, bool> */
    private array $tableExistsCache = [];

    /** @var array<string, bool> */
    private array $columnExistsCache = [];

    public function __construct()
    {
        $this->db = RestDatabase::connect();
    }

    protected function db(): mysqli
    {
        if (!($this->db instanceof mysqli) || !$this->db->ping()) {
            $this->db = RestDatabase::reconnect();
        }

        return $this->db;
    }

    protected function prepare(string $sql): mysqli_stmt
    {
        $stmt = $this->db()->prepare($sql);

        if (!$stmt instanceof mysqli_stmt) {
            throw new RuntimeException(
                'Failed to prepare SQL statement: ' . $this->db()->error
            );
        }

        return $stmt;
    }

    /**
     * @param array<int, mixed> $params
     */
    protected function bindAndExecute(mysqli_stmt $stmt, array $params = []): void
    {
        if ($params !== []) {
            $types = $this->detectParamTypes($params);
            $refs  = $this->makeReferences(array_values($params));

            array_unshift($refs, $types);

            if (!call_user_func_array([$stmt, 'bind_param'], $refs)) {
                $error = $stmt->error !== '' ? $stmt->error : 'Unknown bind_param error.';
                $stmt->close();
                throw new RuntimeException('Failed to bind SQL parameters: ' . $error);
            }
        }

        if (!$stmt->execute()) {
            $error = $stmt->error !== '' ? $stmt->error : 'Unknown execute error.';
            $stmt->close();
            throw new RuntimeException('Failed to execute SQL statement: ' . $error);
        }
    }

    /**
     * @param array<int, mixed> $params
     */
    protected function query(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->prepare($sql);
        $this->bindAndExecute($stmt, $params);
        return $stmt;
    }

    /**
     * @param array<int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function all(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();

        if (!$result instanceof mysqli_result) {
            $stmt->close();
            return [];
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        $stmt->close();

        return is_array($rows) ? $rows : [];
    }

    /**
     * @param array<int, mixed> $params
     * @return array<string, mixed>|null
     */
    public function one(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();

        if (!$result instanceof mysqli_result) {
            $stmt->close();
            return null;
        }

        $row = $result->fetch_assoc();
        $result->free();
        $stmt->close();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int, mixed> $params
     * @param mixed $default
     * @return mixed
     */
    public function scalar(string $sql, array $params = [], $default = null)
    {
        $row = $this->one($sql, $params);

        if ($row === null) {
            return $default;
        }

        $values = array_values($row);

        return array_key_exists(0, $values) ? $values[0] : $default;
    }

    /**
     * @param array<int, mixed> $params
     */
    public function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->query($sql, $params);
        $ok = $stmt->affected_rows >= 0;
        $stmt->close();

        return $ok;
    }

    /**
     * @param array<int, mixed> $params
     */
    public function insert(string $sql, array $params = []): string
    {
        $stmt = $this->query($sql, $params);
        $insertId = (string) $this->db()->insert_id;
        $stmt->close();

        return $insertId;
    }

    public function tableExists(string $table): bool
    {
        $table = trim($table);
        if ($table === '') {
            return false;
        }

        $cacheKey = strtolower($table);
        if (array_key_exists($cacheKey, $this->tableExistsCache)) {
            return $this->tableExistsCache[$cacheKey];
        }

        $sql = "
            SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
              AND table_name = ?
        ";

        $exists = (int) $this->scalar($sql, [$table], 0) > 0;
        $this->tableExistsCache[$cacheKey] = $exists;

        return $exists;
    }

    public function columnExists(string $table, string $column): bool
    {
        $table = trim($table);
        $column = trim($column);

        if ($table === '' || $column === '') {
            return false;
        }

        $cacheKey = strtolower($table . '.' . $column);
        if (array_key_exists($cacheKey, $this->columnExistsCache)) {
            return $this->columnExistsCache[$cacheKey];
        }

        $sql = "
            SELECT COUNT(*)
            FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = ?
              AND column_name = ?
        ";

        $exists = (int) $this->scalar($sql, [$table, $column], 0) > 0;
        $this->columnExistsCache[$cacheKey] = $exists;

        return $exists;
    }

    public function uuidOrNull(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[1-5][a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/i',
            $value
        ) === 1) {
            return strtolower($value);
        }

        return null;
    }

    public function normalizeUuid(string $value, string $label = 'ID'): string
    {
        $uuid = $this->uuidOrNull($value);

        if ($uuid === null) {
            throw new RuntimeException($label . ' is invalid.');
        }

        return $uuid;
    }

    public function brandIdOrNull(?string $value): ?string
    {
        return $this->uuidOrNull($value);
    }

    public function branchIdOrNull(?string $value): ?string
    {
        return $this->uuidOrNull($value);
    }

    public function tableIdOrNull(?string $value): ?string
    {
        return $this->uuidOrNull($value);
    }

    public function userIdOrNull(?string $value): ?string
    {
        return $this->uuidOrNull($value);
    }

    public function requireBrandId(string $value): string
    {
        return $this->normalizeUuid($value, 'Brand ID');
    }

    public function requireBranchId(string $value): string
    {
        return $this->normalizeUuid($value, 'Branch ID');
    }

    public function requireTableId(string $value): string
    {
        return $this->normalizeUuid($value, 'Table ID');
    }

    public function requireUserId(string $value): string
    {
        return $this->normalizeUuid($value, 'User ID');
    }

    /**
     * @param array<int, mixed> $params
     */
    private function detectParamTypes(array $params): string
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
                continue;
            }

            if (is_float($param)) {
                $types .= 'd';
                continue;
            }

            if (is_null($param)) {
                $types .= 's';
                continue;
            }

            if (is_bool($param)) {
                $types .= 'i';
                continue;
            }

            $types .= 's';
        }

        return $types;
    }

    /**
     * @param array<int, mixed> $values
     * @return array<int, mixed>
     */
    private function makeReferences(array $values): array
    {
        foreach ($values as $index => $value) {
            if (is_bool($value)) {
                $values[$index] = $value ? 1 : 0;
            } elseif ($value === null) {
                $values[$index] = null;
            }
        }

        $refs = [];
        foreach ($values as $index => &$value) {
            $refs[$index] = &$value;
        }

        return $refs;
    }
}