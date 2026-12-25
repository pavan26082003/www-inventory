<?php

namespace App\Models\Erp;

/**
 * Generic module ↔ DMS document reference map (erp_db).
 * PHP 7.4 compatible.
 */
class ModuleDocumentRefModel
{
    /** @var \mysqli|null */
    protected $db = null;

    /** @var bool|null */
    protected $tableReady = null;

    public function ensureTable()
    {
        if ($this->tableReady === true) {
            return true;
        }
        $db = $this->db();
        if (!$db) {
            $this->tableReady = false;
            return false;
        }
        try {
            $sql = "CREATE TABLE IF NOT EXISTS `erp_module_document_refs` (
                `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
                `brand_id` bigint UNSIGNED NOT NULL,
                `source_module` varchar(40) NOT NULL,
                `source_record_type` varchar(80) NOT NULL DEFAULT '',
                `source_record_id` varchar(80) NOT NULL DEFAULT '',
                `document_type` varchar(120) NOT NULL DEFAULT '',
                `idempotency_key` varchar(190) NOT NULL,
                `dms_document_id` bigint UNSIGNED DEFAULT NULL,
                `dms_document_no` varchar(80) DEFAULT NULL,
                `dms_version` varchar(40) DEFAULT NULL,
                `sync_status` varchar(40) NOT NULL DEFAULT 'pending',
                `last_sync_at` datetime DEFAULT NULL,
                `last_sync_error` text,
                `local_file_path` varchar(500) DEFAULT NULL,
                `meta_json` longtext,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_erp_mod_doc_idem` (`brand_id`,`idempotency_key`),
                KEY `idx_erp_mod_doc_lookup` (`brand_id`,`source_module`,`source_record_type`,`source_record_id`,`document_type`),
                KEY `idx_erp_mod_doc_dms` (`dms_document_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            $db->query($sql);
            $this->tableReady = true;
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'ModuleDocumentRefModel ensureTable failed: ' . $e->getMessage());
            $this->tableReady = false;
            return false;
        }
    }

    /**
     * @param array $data
     * @return array|null
     */
    public function upsert(array $data)
    {
        if (!$this->ensureTable()) {
            return null;
        }
        $db = $this->db();
        $brandId = (int) ($data['brand_id'] ?? 0);
        $idem = trim((string) ($data['idempotency_key'] ?? ''));
        if ($brandId <= 0 || $idem === '' || !$db) {
            return null;
        }

        $existing = $this->findByIdempotency($brandId, $idem);
        $now = date('Y-m-d H:i:s');
        $row = array(
            'brand_id' => $brandId,
            'source_module' => strtoupper(trim((string) ($data['source_module'] ?? ''))),
            'source_record_type' => trim((string) ($data['source_record_type'] ?? '')),
            'source_record_id' => (string) ($data['source_record_id'] ?? ''),
            'document_type' => trim((string) ($data['document_type'] ?? '')),
            'idempotency_key' => $idem,
            'dms_document_id' => array_key_exists('dms_document_id', $data) && $data['dms_document_id'] !== null && $data['dms_document_id'] !== ''
                ? (int) $data['dms_document_id'] : null,
            'dms_document_no' => array_key_exists('dms_document_no', $data) ? $data['dms_document_no'] : null,
            'dms_version' => array_key_exists('dms_version', $data) ? $data['dms_version'] : null,
            'sync_status' => (string) ($data['sync_status'] ?? 'pending'),
            'last_sync_at' => $data['last_sync_at'] ?? $now,
            'last_sync_error' => array_key_exists('last_sync_error', $data) ? $data['last_sync_error'] : null,
            'local_file_path' => array_key_exists('local_file_path', $data) ? $data['local_file_path'] : null,
            'meta_json' => isset($data['meta_json'])
                ? (is_string($data['meta_json']) ? $data['meta_json'] : json_encode($data['meta_json']))
                : null,
            'updated_at' => $now,
        );

        if ($existing) {
            $sets = array();
            foreach ($row as $k => $v) {
                if ($k === 'brand_id' || $k === 'idempotency_key') {
                    continue;
                }
                $sets[] = '`' . $k . '` = ' . $this->sqlValue($db, $v);
            }
            $sql = 'UPDATE erp_module_document_refs SET ' . implode(', ', $sets)
                . ' WHERE id = ' . (int) $existing['id'];
            $db->query($sql);
            return $this->findById((int) $existing['id']);
        }

        $row['created_at'] = $now;
        $cols = array();
        $vals = array();
        foreach ($row as $k => $v) {
            $cols[] = '`' . $k . '`';
            $vals[] = $this->sqlValue($db, $v);
        }
        $sql = 'INSERT INTO erp_module_document_refs (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ')';
        $db->query($sql);
        return $this->findById((int) $db->insert_id);
    }

    /**
     * @return array|null
     */
    public function findByIdempotency($brandId, $idempotencyKey)
    {
        if (!$this->ensureTable()) {
            return null;
        }
        $db = $this->db();
        $brandId = (int) $brandId;
        $idem = $db->real_escape_string((string) $idempotencyKey);
        $res = $db->query("SELECT * FROM erp_module_document_refs WHERE brand_id = {$brandId} AND idempotency_key = '{$idem}' LIMIT 1");
        if (!$res) {
            return null;
        }
        $row = $res->fetch_assoc();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array|null
     */
    public function findBySource($brandId, $module, $recordType, $recordId, $documentType)
    {
        if (!$this->ensureTable()) {
            return null;
        }
        $db = $this->db();
        $brandId = (int) $brandId;
        $module = $db->real_escape_string(strtoupper(trim((string) $module)));
        $recordType = $db->real_escape_string(trim((string) $recordType));
        $recordId = $db->real_escape_string((string) $recordId);
        $documentType = $db->real_escape_string(trim((string) $documentType));
        $res = $db->query(
            "SELECT * FROM erp_module_document_refs
             WHERE brand_id = {$brandId} AND source_module = '{$module}' AND source_record_type = '{$recordType}'
               AND source_record_id = '{$recordId}' AND document_type = '{$documentType}'
             ORDER BY id DESC LIMIT 1"
        );
        if (!$res) {
            return null;
        }
        $row = $res->fetch_assoc();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array|null
     */
    public function findById($id)
    {
        if (!$this->ensureTable()) {
            return null;
        }
        $id = (int) $id;
        $db = $this->db();
        $res = $db->query("SELECT * FROM erp_module_document_refs WHERE id = {$id} LIMIT 1");
        if (!$res) {
            return null;
        }
        $row = $res->fetch_assoc();
        return is_array($row) ? $row : null;
    }

    /**
     * @return string
     */
    public static function buildIdempotencyKey($companyId, $module, $recordType, $recordId, $documentType)
    {
        $parts = array(
            (int) $companyId,
            strtoupper(trim((string) $module)),
            trim((string) $recordType),
            (string) $recordId,
            trim((string) $documentType),
        );
        return substr(implode('|', $parts), 0, 190);
    }

    /**
     * @param \mysqli $db
     * @param mixed $v
     * @return string
     */
    protected function sqlValue($db, $v)
    {
        if ($v === null) {
            return 'NULL';
        }
        if (is_int($v)) {
            return (string) $v;
        }
        return "'" . $db->real_escape_string((string) $v) . "'";
    }

    /**
     * @return \mysqli|null
     */
    protected function db()
    {
        if ($this->db instanceof \mysqli) {
            return $this->db;
        }
        try {
            if (class_exists('\\Config\\ERP_Database') && method_exists('\\Config\\ERP_Database', 'connect')) {
                $this->db = \Config\ERP_Database::connect();
                return $this->db;
            }
        } catch (\Throwable $e) {
            log_message('error', 'ModuleDocumentRefModel DB connect failed: ' . $e->getMessage());
        }
        return null;
    }
}
