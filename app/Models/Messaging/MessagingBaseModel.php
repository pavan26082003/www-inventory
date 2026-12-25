<?php

namespace App\Models\Messaging;

use Config\Messaging\Database;
use mysqli;
use RuntimeException;

/**
 * Minimal shared data-access base for messaging_db.
 * PHP 7.4 compatible; does not depend on HRMS models.
 */
class MessagingBaseModel
{
    /** @var mysqli */
    protected $db;

    /** @var string */
    private $lastSqlError = '';

    /** @var array<string,string> */
    protected $messagingTables = array(
        'directory' => 'msg_directory_profiles',
        'message_threads' => 'msg_conversations',
        'message_members' => 'msg_conversation_members',
        'messages' => 'msg_messages',
        'message_attachments' => 'msg_message_attachments',
        'message_reactions' => 'msg_message_reactions',
    );

    public function __construct()
    {
        $this->db = Database::connect();
    }

    protected function tableName(string $key): string
    {
        if (!isset($this->messagingTables[$key])) {
            throw new RuntimeException('Unknown Messaging table key: ' . $key);
        }
        return $this->messagingTables[$key];
    }

    protected function fetchAll(string $sql, array $params = array()): array
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            throw new RuntimeException($this->lastSqlError !== '' ? $this->lastSqlError : 'Messaging query failed.');
        }
        $rows = $this->fetchStatementRows($stmt);
        $stmt->close();
        return $rows;
    }

    protected function fetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->fetchAll($sql, $params);
        return isset($rows[0]) ? $rows[0] : array();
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
        $sql = 'INSERT INTO ' . $table . ' (`' . implode('`, `', $columns) . '`) VALUES ('
            . implode(', ', $placeholders) . ')';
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
        $set = array();
        foreach (array_keys($data) as $column) {
            $set[] = '`' . $column . '` = ?';
        }
        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = '`' . $column . '` = ?';
        }
        $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $set)
            . ' WHERE ' . implode(' AND ', $whereParts);
        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    private function prepareAndExecute(string $sql, array $params = array())
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $this->lastSqlError = 'Messaging query failed: ' . $this->shortDbError($this->db->error);
            log_message('error', 'Messaging SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
            return null;
        }
        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $bind = array($types);
            foreach ($params as $index => $value) {
                $params[$index] = $value;
                $bind[] = &$params[$index];
            }
            if (!call_user_func_array(array($stmt, 'bind_param'), $bind)) {
                $this->lastSqlError = 'Messaging query failed: ' . $this->shortDbError($stmt->error);
                log_message('error', 'Messaging SQL bind failed: ' . $stmt->error . ' SQL: ' . $sql);
                $stmt->close();
                return null;
            }
        }
        if (!$stmt->execute()) {
            $this->lastSqlError = 'Messaging query failed: ' . $this->shortDbError($stmt->error);
            log_message('error', 'Messaging SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }
        return $stmt;
    }

    private function shortDbError($error): string
    {
        $error = trim((string) $error);
        if ($error === '') {
            return 'unknown database error';
        }
        if (strlen($error) > 240) {
            return substr($error, 0, 240);
        }
        return $error;
    }

    private function fetchStatementRows(\mysqli_stmt $stmt): array
    {
        if (method_exists($stmt, 'get_result')) {
            $result = @$stmt->get_result();
            if ($result instanceof \mysqli_result) {
                $rows = $result->fetch_all(MYSQLI_ASSOC);
                return is_array($rows) ? $rows : array();
            }
        }

        if (!$stmt->store_result()) {
            return array();
        }
        $meta = $stmt->result_metadata();
        if (!$meta) {
            return array();
        }
        $fields = array();
        $row = array();
        $bind = array();
        while ($field = $meta->fetch_field()) {
            $fields[] = $field->name;
            $row[$field->name] = null;
            $bind[] = &$row[$field->name];
        }
        $meta->free();
        if (empty($fields)) {
            return array();
        }
        call_user_func_array(array($stmt, 'bind_result'), $bind);
        $rows = array();
        while ($stmt->fetch()) {
            $copy = array();
            foreach ($fields as $field) {
                $copy[$field] = $row[$field];
            }
            $rows[] = $copy;
        }
        return $rows;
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

    protected function safeLimit($limit, int $default = 20, int $max = 100): int
    {
        $limit = (int) $limit;
        if ($limit <= 0) {
            return $default;
        }
        return min($limit, $max);
    }
}
