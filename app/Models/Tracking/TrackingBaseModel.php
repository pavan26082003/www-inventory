<?php

declare(strict_types=1);

namespace App\Models\Tracking;

use Config\Tracking_Database;
use mysqli;
use RuntimeException;

class TrackingBaseModel
{
    protected mysqli $db;

    public function __construct()
    {
        $this->db = Tracking_Database::connect();
    }

    protected function fetchAll(string $sql, array $params = array()): array
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return array();
        }

        $result = $stmt->get_result();
        if (!$result) {
            $stmt->close();
            return array();
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    protected function fetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? array();
    }

    protected function executeStatement(string $sql, array $params = array()): bool
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return false;
        }
        $ok = $stmt->affected_rows >= 0;
        $stmt->close();
        return $ok;
    }

    protected function insertRow(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }

        $data = \App\Services\Grid\GridCompanion::prepare($this->db, $table, $data);
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $sql = "INSERT INTO {$table} (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";

        $stmt = $this->prepareAndExecute($sql, array_values($data));
        if (!$stmt) {
            return 0;
        }

        $insertId = (int) $this->db->insert_id;
        $stmt->close();

        return $insertId;
    }

    protected function updateRows(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $data = \App\Services\Grid\GridCompanion::prepare($this->db, $table, $data, $where, true);
        if (empty($data)) {
            return false;
        }

        $setParts = array();
        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = ?";
        }

        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = "`{$column}` = ?";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);
        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    private function prepareAndExecute(string $sql, array $params = array())
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            log_message('error', 'Tracking SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
            return null;
        }

        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            log_message('error', 'Tracking SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    private function getParamTypes(array $params): string
    {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }
        return $types;
    }

    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    protected function jsonOrNull($value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function safeLimit($limit, int $default = 100, int $max = 1000): int
    {
        $limit = (int) $limit;
        if ($limit <= 0) {
            return $default;
        }
        return min($limit, $max);
    }
}
