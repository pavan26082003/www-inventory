<?php

namespace App\Models\Factor;

use App\Services\Factor\FactorConnection;
use mysqli;

/** factor_db2.user_documents — PHP 7.4.33 */
class FactorDocumentModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: FactorConnection::mysqli();
    }

    public function listByUser($userId, $category = '')
    {
        $userId = (int) $userId;
        $category = strtolower(trim((string) $category));
        $sql = "SELECT id, document_uuid, user_id, document_type_code, document_type_name, custom_document_name, document_category, document_number_last4, issue_date, expiry_date, issue_country, issue_state, verification_status, is_primary, status, source_module, created_at, updated_at FROM user_documents WHERE user_id = ? AND deleted = 0 AND status <> 'deleted'";
        $types = 'i';
        $params = array($userId);
        if ($category !== '') {
            $sql .= ' AND document_category = ?';
            $types .= 's';
            $params[] = $category;
        }
        $sql .= ' ORDER BY is_primary DESC, id DESC';
        $stmt = $this->db->prepare($sql);
        $rows = array();
        if (!$stmt) {
            return $rows;
        }
        $bind = array($types);
        foreach ($params as $k => $v) {
            $bind[] = &$params[$k];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    public function findById($documentId)
    {
        $documentId = (int) $documentId;
        $stmt = $this->db->prepare("SELECT id, document_uuid, user_id, brand_id, visibility_scope, hrms_user_id, document_type_code, document_type_name, custom_document_name, document_category, document_number_last4, issue_date, expiry_date, issue_country, issue_state, verification_status, is_primary, status, source_module, created_at, updated_at FROM user_documents WHERE id = ? AND deleted = 0 LIMIT 1");
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('i', $documentId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    public function listAuthorized($userId, $brandId, $includePersonal)
    {
        $userId = (int) $userId;
        $brandId = (string) $brandId;
        $includePersonal = $includePersonal ? 1 : 0;
        $sql = "SELECT id, document_uuid, user_id, brand_id, visibility_scope, hrms_user_id, document_type_code, document_type_name, custom_document_name, document_category, document_number_last4, issue_date, expiry_date, verification_status, is_primary, status, source_module, source_reference_type, source_reference_id, created_at, updated_at
                FROM user_documents
                WHERE user_id = ? AND deleted = 0 AND status <> 'deleted'
                  AND ((visibility_scope = 'company' AND brand_id = ?) OR (visibility_scope = 'personal' AND ? = 1))
                ORDER BY updated_at DESC, id DESC";
        $stmt = $this->db->prepare($sql);
        $rows = array();
        if (!$stmt) {
            return $rows;
        }
        $stmt->bind_param('isi', $userId, $brandId, $includePersonal);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    public function filesForDocument($documentId)
    {
        $documentId = (int) $documentId;
        $stmt = $this->db->prepare("SELECT id, document_id, file_uuid, file_label, original_name, mime_type, extension, size_bytes, version_no, is_current, status FROM user_document_files WHERE document_id = ? AND deleted = 0 ORDER BY version_no DESC, id DESC");
        $rows = array();
        if (!$stmt) {
            return $rows;
        }
        $stmt->bind_param('i', $documentId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    public function findFile($documentId, $fileId)
    {
        $documentId = (int) $documentId;
        $fileId = (int) $fileId;
        $stmt = $this->db->prepare("SELECT * FROM user_document_files WHERE id = ? AND document_id = ? AND deleted = 0 LIMIT 1");
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('ii', $fileId, $documentId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    public function listTypes()
    {
        $rows = array();
        $res = $this->db->query("SELECT id, document_type_code, document_type_name, document_category, description, requires_number, requires_issue_date, requires_expiry_date, status, sort_order FROM user_document_types WHERE status = 'active' ORDER BY sort_order ASC, document_type_name ASC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    public function insertDocument(array $row)
    {
        $sql = "INSERT INTO user_documents
            (document_uuid, user_id, brand_id, visibility_scope, hrms_user_id, document_type_code, document_type_name, document_category, document_number_encrypted, document_number_hash, document_number_last4, issue_date, expiry_date, issue_country, issue_state, verification_status, source_module, source_reference_type, source_reference_id, is_primary, status, created_by_user_id, updated_by_user_id, created_at, updated_at, deleted)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',?,?,?,0,'active',?,?,?,?,0)";
        try {
            $stmt = $this->db->prepare($sql);
        } catch (\Throwable $e) {
            return 0;
        }
        if (!$stmt) {
            return 0;
        }
        $uuid = (string) $row['document_uuid'];
        $userId = (int) $row['user_id'];
        $brand = (string) ($row['brand_id'] ?? '');
        $scope = (string) $row['visibility_scope'];
        $hrmsUser = (int) $row['hrms_user_id'];
        $code = (string) $row['document_type_code'];
        $name = (string) $row['document_type_name'];
        $category = (string) $row['document_category'];
        // mysqli string binds need variables; keep SQL NULL via empty → null after bind is not available,
        // so store empty binary/string when absent (columns are nullable; empty is acceptable for unset).
        $encrypted = isset($row['document_number_encrypted']) && $row['document_number_encrypted'] !== null && $row['document_number_encrypted'] !== ''
            ? (string) $row['document_number_encrypted']
            : null;
        $hash = isset($row['document_number_hash']) && $row['document_number_hash'] !== null && $row['document_number_hash'] !== ''
            ? (string) $row['document_number_hash']
            : null;
        $last4 = isset($row['document_number_last4']) && $row['document_number_last4'] !== null && $row['document_number_last4'] !== ''
            ? (string) $row['document_number_last4']
            : null;
        $issue = isset($row['issue_date']) && $row['issue_date'] !== null && $row['issue_date'] !== ''
            ? (string) $row['issue_date']
            : null;
        $expiry = isset($row['expiry_date']) && $row['expiry_date'] !== null && $row['expiry_date'] !== ''
            ? (string) $row['expiry_date']
            : null;
        $issueCountry = isset($row['issue_country']) && $row['issue_country'] !== null && $row['issue_country'] !== ''
            ? (string) $row['issue_country']
            : null;
        $issueState = isset($row['issue_state']) && $row['issue_state'] !== null && $row['issue_state'] !== ''
            ? (string) $row['issue_state']
            : null;
        $source = (string) $row['source_module'];
        $refType = isset($row['source_reference_type']) && $row['source_reference_type'] !== null && $row['source_reference_type'] !== ''
            ? (string) $row['source_reference_type']
            : null;
        $refId = isset($row['source_reference_id']) && $row['source_reference_id'] !== null && $row['source_reference_id'] !== ''
            ? (string) $row['source_reference_id']
            : null;
        $actor = (int) $row['actor_user_id'];
        $now = (string) $row['now'];
        // 15 bound fields before verification_status literal, then source/refs (3) + actors (2) + timestamps (2) = 22.
        $stmt->bind_param(
            'sississsssssssssssiiss',
            $uuid,
            $userId,
            $brand,
            $scope,
            $hrmsUser,
            $code,
            $name,
            $category,
            $encrypted,
            $hash,
            $last4,
            $issue,
            $expiry,
            $issueCountry,
            $issueState,
            $source,
            $refType,
            $refId,
            $actor,
            $actor,
            $now,
            $now
        );
        $ok = false;
        try {
            $ok = $stmt->execute();
        } catch (\Throwable $e) {
            $ok = false;
        }
        $id = $ok ? (int) $stmt->insert_id : 0;
        $stmt->close();
        return $id;
    }

    public function updateDocument($documentId, $userId, array $sets)
    {
        $allowed = array('document_type_name', 'document_category', 'document_number_encrypted', 'document_number_hash', 'document_number_last4', 'issue_date', 'expiry_date', 'issue_country', 'issue_state', 'verification_status', 'verified_by_user_id', 'verified_at', 'rejection_reason', 'status', 'deleted', 'updated_by_user_id', 'updated_at');
        $parts = array();
        $types = '';
        $values = array();
        foreach ($allowed as $column) {
            if (!array_key_exists($column, $sets)) {
                continue;
            }
            $parts[] = $column . ' = ?';
            $value = $sets[$column];
            if (is_int($value)) {
                $types .= 'i';
            } else {
                $types .= 's';
            }
            $values[] = $value;
        }
        if (!$parts) {
            return false;
        }
        $types .= 'ii';
        $values[] = (int) $documentId;
        $values[] = (int) $userId;
        $stmt = $this->db->prepare('UPDATE user_documents SET ' . implode(', ', $parts) . ' WHERE id = ? AND user_id = ?');
        if (!$stmt) {
            return false;
        }
        $bind = array($types);
        foreach ($values as $i => $value) {
            $bind[] = &$values[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
    }

    public function insertFile(array $row)
    {
        $documentId = (int) $row['document_id'];
        $this->db->query('UPDATE user_document_files SET is_current = 0 WHERE document_id = ' . $documentId . " AND file_label = '" . $this->db->real_escape_string((string) $row['file_label']) . "'");
        $sql = "INSERT INTO user_document_files
            (document_id, file_uuid, file_label, original_name, stored_name, file_path, file_url, mime_type, extension, size_bytes, file_hash, storage_driver, version_no, is_current, uploaded_by_user_id, uploaded_at, status, deleted)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,'local',?,1,?,?,'active',0)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0;
        }
        $fileUuid = (string) $row['file_uuid'];
        $label = (string) $row['file_label'];
        $original = (string) $row['original_name'];
        $stored = (string) $row['stored_name'];
        $path = (string) $row['file_path'];
        $mime = (string) $row['mime_type'];
        $ext = (string) $row['extension'];
        $size = (int) $row['size_bytes'];
        $hash = (string) $row['file_hash'];
        $version = (int) $row['version_no'];
        $actor = (int) $row['uploaded_by_user_id'];
        $now = (string) $row['uploaded_at'];
        $fileUrl = '';
        $stmt->bind_param('issssssssisiis', $documentId, $fileUuid, $label, $original, $stored, $path, $fileUrl, $mime, $ext, $size, $hash, $version, $actor, $now);
        $ok = $stmt->execute();
        $id = $ok ? (int) $stmt->insert_id : 0;
        $stmt->close();
        return $id;
    }

    public function nextVersion($documentId, $label)
    {
        $documentId = (int) $documentId;
        $label = (string) $label;
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(version_no), 0) AS version_no FROM user_document_files WHERE document_id = ? AND file_label = ?');
        if (!$stmt) {
            return 1;
        }
        $stmt->bind_param('is', $documentId, $label);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return ((int) ($row['version_no'] ?? 0)) + 1;
    }
}
