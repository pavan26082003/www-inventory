<?php

namespace App\Services\Dms\Processing;

use Config\DmsDatabase;
use Config\DmsProcessing;

/**
 * Shared DB / safety helpers for processing services.
 * PHP 7.4.33 compatible.
 */
class DmsProcessingDb
{
    /** @var \CodeIgniter\Database\BaseConnection|null */
    protected $db;

    /** @var array */
    protected $tableCache = array();

    /** @var array */
    protected $columnCache = array();

    /**
     * @return \CodeIgniter\Database\BaseConnection
     */
    public function db()
    {
        if ($this->db === null) {
            // Must use CodeIgniter connection (query builder), not raw mysqli.
            $this->db = DmsDatabase::ci();
        }
        return $this->db;
    }

    /**
     * @return array
     */
    public function config()
    {
        return DmsProcessing::all();
    }

    /**
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public function cfg($key, $default = null)
    {
        return DmsProcessing::get($key, $default);
    }

    /**
     * @return string
     */
    public function now()
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * @param string $table
     * @return bool
     */
    public function tableExists($table)
    {
        $table = (string) $table;
        if (array_key_exists($table, $this->tableCache)) {
            return $this->tableCache[$table];
        }
        try {
            $this->tableCache[$table] = $this->db()->tableExists($table);
        } catch (\Throwable $e) {
            log_message('error', 'DmsProcessingDb::tableExists CI check failed: ' . $e->getMessage());
            $this->tableCache[$table] = $this->tableExistsMysqli($table);
        }
        return $this->tableCache[$table];
    }

    /**
     * Mysqli fallback when CI DB is not fully bootstrapped (CLI smoke scripts).
     *
     * @param string $table
     * @return bool
     */
    protected function tableExistsMysqli($table)
    {
        try {
            $mysqli = DmsDatabase::connect();
            $safe = $mysqli->real_escape_string((string) $table);
            $r = $mysqli->query("SHOW TABLES LIKE '{$safe}'");
            return $r && $r->num_rows > 0;
        } catch (\Throwable $e) {
            log_message('error', 'DmsProcessingDb::tableExistsMysqli failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param string $table
     * @param string $column
     * @return bool
     */
    public function columnExists($table, $column)
    {
        $key = $table . '.' . $column;
        if (array_key_exists($key, $this->columnCache)) {
            return $this->columnCache[$key];
        }
        try {
            $fields = $this->db()->getFieldNames($table);
            $this->columnCache[$key] = in_array($column, $fields, true);
        } catch (\Throwable $e) {
            $this->columnCache[$key] = false;
        }
        return $this->columnCache[$key];
    }

    /**
     * @param string $table
     * @param array  $data
     * @return array
     */
    public function filterColumns($table, array $data)
    {
        if (!$this->tableExists($table)) {
            return array();
        }
        $out = array();
        foreach ($data as $k => $v) {
            if ($this->columnExists($table, $k)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    /**
     * @param mixed $data
     * @return string
     */
    public function jsonEncode($data)
    {
        $json = json_encode($data);
        return $json === false ? '{}' : $json;
    }

    /**
     * @param string $json
     * @param mixed  $default
     * @return mixed
     */
    public function jsonDecode($json, $default = array())
    {
        if ($json === null || $json === '') {
            return $default;
        }
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * Strip paths / stack traces from user-facing messages.
     *
     * @param string $message
     * @param string $fallback
     * @return string
     */
    public function safeError($message, $fallback = 'Processing failed.')
    {
        $message = trim((string) $message);
        if ($message === '') {
            return $fallback;
        }
        $message = preg_replace('/[A-Za-z]:\\\\[^\\s]+/', '[path]', $message);
        $message = preg_replace('/\\/(?:var|home|usr|opt|tmp|mnt|app|writable|Program Files)[^\\s]*/i', '[path]', $message);
        $message = preg_replace('/\\b(Stack trace|SQLSTATE|PDOException|#\\d+)\\b.*/is', '', $message);
        $message = trim(preg_replace('/\\s+/', ' ', (string) $message));
        if ($message === '' || strlen($message) > 480) {
            return $fallback;
        }
        return $message;
    }

    /**
     * Resolve relative DMS storage path to absolute (internal use only).
     *
     * @param string $relative
     * @return string
     */
    public function resolveAbsolutePath($relative)
    {
        $relative = str_replace('\\', '/', trim((string) $relative));
        if ($relative === '' || strpos($relative, '..') !== false) {
            return '';
        }
        if (preg_match('#^(?:[A-Za-z]:)?/#', $relative) || (strlen($relative) > 2 && $relative[1] === ':')) {
            // Reject absolute input from untrusted callers — only relative storage keys.
            if (strpos($relative, 'file/dms/') === 0 || strpos($relative, 'writable/') === 0) {
                // continue after strip? prefer FCPATH join below for relative only
            } else {
                return '';
            }
        }
        $relative = ltrim($relative, '/');
        $base = defined('FCPATH') ? FCPATH : (ROOTPATH ?? '');
        if ($base === '') {
            return '';
        }
        $full = rtrim(str_replace('\\', '/', $base), '/') . '/' . $relative;
        $real = realpath($full);
        if ($real === false) {
            return is_file($full) ? $full : '';
        }
        $baseReal = realpath($base);
        if ($baseReal === false) {
            return '';
        }
        $baseNorm = strtolower(str_replace('\\', '/', $baseReal));
        $fullNorm = strtolower(str_replace('\\', '/', $real));
        if (strpos($fullNorm, $baseNorm) !== 0) {
            return '';
        }
        return $real;
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function loadDocument($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return array();
        }
        try {
            $row = $this->db()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            log_message('error', 'DmsProcessingDb::loadDocument failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param int $versionId
     * @return array
     */
    public function loadVersion($versionId)
    {
        $versionId = (int) $versionId;
        if ($versionId <= 0 || !$this->tableExists('dms_document_versions')) {
            return array();
        }
        try {
            $row = $this->db()->table('dms_document_versions')->where('id', $versionId)->get()->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @param int    $documentId
     * @param string $status
     * @param array  $extra
     * @return void
     */
    public function setDocumentProcessingStatus($documentId, $status, array $extra = array())
    {
        if (!$this->tableExists('dms_documents')) {
            return;
        }
        $payload = array_merge(array(
            'processing_status' => (string) $status,
            'updated_at' => $this->now(),
        ), $extra);
        $filtered = $this->filterColumns('dms_documents', $payload);
        if (empty($filtered)) {
            return;
        }
        try {
            $this->db()->table('dms_documents')->where('id', (int) $documentId)->update($filtered);
        } catch (\Throwable $e) {
            log_message('error', 'DmsProcessingDb::setDocumentProcessingStatus failed: ' . $e->getMessage());
        }
    }

    /**
     * Best-effort audit insert without exposing technical details.
     *
     * @param array $data
     * @return void
     */
    public function writeAudit(array $data)
    {
        if (!$this->tableExists('dms_audit_logs')) {
            return;
        }
        try {
            $row = $this->filterColumns('dms_audit_logs', array(
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'action' => (string) ($data['action'] ?? 'processing'),
                'event_type' => (string) ($data['event_type'] ?? $data['action'] ?? 'processing'),
                'event_title' => (string) ($data['event_title'] ?? $data['action'] ?? 'Processing'),
                'description' => $this->safeError((string) ($data['description'] ?? ''), 'Processing event'),
                'severity' => (string) ($data['severity'] ?? 'info'),
                'status' => (string) ($data['status'] ?? 'recorded'),
                'created_by' => isset($data['created_by']) ? (int) $data['created_by'] : null,
                'created_at' => $this->now(),
            ));
            if (!empty($row)) {
                $this->db()->table('dms_audit_logs')->insert($row);
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsProcessingDb::writeAudit failed: ' . $e->getMessage());
        }
    }

    /**
     * @param array $data
     * @return void
     */
    public function notify(array $data)
    {
        if (!$this->tableExists('dms_notifications')) {
            return;
        }
        try {
            $row = $this->filterColumns('dms_notifications', array(
                'target_user_id' => isset($data['target_user_id']) ? (int) $data['target_user_id'] : null,
                'target_role_key' => (string) ($data['target_role_key'] ?? 'dms_admin'),
                'module_name' => (string) ($data['module_name'] ?? 'processing'),
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'notification_type' => (string) ($data['notification_type'] ?? 'warning'),
                'title' => (string) ($data['title'] ?? 'DMS Processing'),
                'message' => $this->safeError((string) ($data['message'] ?? ''), 'Processing update'),
                'action_url' => (string) ($data['action_url'] ?? ''),
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'is_read' => 0,
                'created_at' => $this->now(),
            ));
            if (!empty($row)) {
                $this->db()->table('dms_notifications')->insert($row);
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsProcessingDb::notify failed: ' . $e->getMessage());
        }
    }

    /**
     * Run an external binary safely. Captures exit code; logs technical output server-side only.
     *
     * @param string $binary
     * @param array  $args
     * @param int    $timeoutSeconds
     * @return array{ok:bool,exit_code:int,stdout:string,stderr:string,disabled?:bool}
     */
    public function runProcess($binary, array $args, $timeoutSeconds = 60)
    {
        $binary = trim((string) $binary);
        if ($binary === '' || !is_file($binary)) {
            return array('ok' => false, 'exit_code' => -1, 'stdout' => '', 'stderr' => '', 'disabled' => true);
        }
        $timeoutSeconds = max(5, (int) $timeoutSeconds);
        $cmd = escapeshellarg($binary);
        foreach ($args as $arg) {
            $cmd .= ' ' . escapeshellarg((string) $arg);
        }
        $descriptor = array(
            0 => array('pipe', 'r'),
            1 => array('pipe', 'w'),
            2 => array('pipe', 'w'),
        );
        $pipes = array();
        $proc = @proc_open($cmd, $descriptor, $pipes, null, null, array('bypass_shell' => true));
        if (!is_resource($proc)) {
            log_message('error', 'DmsProcessingDb::runProcess failed to start provider process');
            return array('ok' => false, 'exit_code' => -1, 'stdout' => '', 'stderr' => '');
        }
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $stdout = '';
        $stderr = '';
        $start = time();
        $status = proc_get_status($proc);
        while (!empty($status['running'])) {
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            if ((time() - $start) >= $timeoutSeconds) {
                proc_terminate($proc);
                log_message('error', 'DmsProcessingDb::runProcess timed out');
                break;
            }
            usleep(100000);
            $status = proc_get_status($proc);
        }
        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($proc);
        if ($stdout !== '' || $stderr !== '') {
            log_message('debug', 'DmsProcessingDb::runProcess completed exit=' . (int) $exit);
        }
        return array(
            'ok' => ((int) $exit === 0),
            'exit_code' => (int) $exit,
            'stdout' => $stdout,
            'stderr' => $stderr,
        );
    }
}
