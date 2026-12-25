<?php

namespace App\Models\Erp;

use Config\ERP_Database;
use mysqli;

/**
 * erp_user_module_access — single source for user module grants.
 * PHP 7.4.33 compatible.
 */
class ErpUserModuleAccessModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: ERP_Database::connect();
    }

    public function findGrant($userId, $brandId, $moduleKey)
    {
        $userId = (int) $userId;
        $brandId = trim((string) $brandId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $stmt = $this->db->prepare('SELECT * FROM erp_user_module_access WHERE user_id = ? AND brand_id = ? AND module_key = ? LIMIT 1');
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('iss', $userId, $brandId, $moduleKey);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    public function listForUser($userId, $brandId = '')
    {
        $userId = (int) $userId;
        $brandId = trim((string) $brandId);
        if ($brandId !== '') {
            $stmt = $this->db->prepare('SELECT * FROM erp_user_module_access WHERE user_id = ? AND brand_id = ? ORDER BY module_key ASC');
            $stmt->bind_param('is', $userId, $brandId);
        } else {
            $stmt = $this->db->prepare('SELECT * FROM erp_user_module_access WHERE user_id = ? ORDER BY brand_id ASC, module_key ASC');
            $stmt->bind_param('i', $userId);
        }
        $rows = array();
        if (!$stmt) {
            return $rows;
        }
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    public function listByBrandModule($brandId, $moduleKey = '', $accessStatus = '')
    {
        $brandId = trim((string) $brandId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $accessStatus = strtolower(trim((string) $accessStatus));
        $sql = 'SELECT * FROM erp_user_module_access WHERE brand_id = ?';
        $types = 's';
        $params = array($brandId);
        if ($moduleKey !== '') {
            $sql .= ' AND module_key = ?';
            $types .= 's';
            $params[] = $moduleKey;
        }
        if ($accessStatus !== '') {
            $sql .= ' AND access_status = ?';
            $types .= 's';
            $params[] = $accessStatus;
        }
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

    public function upsertGrant($userId, $brandId, $branchId, $moduleKey, $accessLevel, $actorUserId, $accessStatus = 'active')
    {
        $userId = (int) $userId;
        $brandId = trim((string) $brandId);
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $accessLevel = strtolower(trim((string) $accessLevel));
        $accessStatus = strtolower(trim((string) $accessStatus));
        $actorUserId = (int) $actorUserId;
        $now = date('Y-m-d H:i:s');
        $existing = $this->findGrant($userId, $brandId, $moduleKey);

        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            if ($branchId === '') {
                $upd = $this->db->prepare("UPDATE erp_user_module_access SET branch_id = NULL, access_status = ?, access_level = ?, updated_by_user_id = ?, updated_at = ? WHERE id = ?");
                $upd->bind_param('ssisi', $accessStatus, $accessLevel, $actorUserId, $now, $id);
            } else {
                $upd = $this->db->prepare("UPDATE erp_user_module_access SET branch_id = ?, access_status = ?, access_level = ?, updated_by_user_id = ?, updated_at = ? WHERE id = ?");
                $upd->bind_param('sssisi', $branchId, $accessStatus, $accessLevel, $actorUserId, $now, $id);
            }
            $ok = $upd->execute();
            $err = $upd->error;
            $upd->close();
            return $ok ? '' : $err;
        }

        if ($branchId === '') {
            $ins = $this->db->prepare("INSERT INTO erp_user_module_access (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param('issssiss', $userId, $brandId, $moduleKey, $accessStatus, $accessLevel, $actorUserId, $now, $now);
        } else {
            $ins = $this->db->prepare("INSERT INTO erp_user_module_access (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param('isssssiss', $userId, $brandId, $branchId, $moduleKey, $accessStatus, $accessLevel, $actorUserId, $now, $now);
        }
        $ok = $ins->execute();
        $err = $ins->error;
        $ins->close();
        return $ok ? '' : $err;
    }

    /**
     * Suspend grants without deleting rows.
     */
    public function suspendScope($brandId, $moduleKey = '', $userId = 0, $actorUserId = 0)
    {
        $brandId = trim((string) $brandId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $userId = (int) $userId;
        $actorUserId = (int) $actorUserId;
        $now = date('Y-m-d H:i:s');
        $sql = "UPDATE erp_user_module_access SET access_status = 'suspended', updated_by_user_id = ?, updated_at = ? WHERE brand_id = ? AND access_status = 'active'";
        $types = 'iss';
        $params = array($actorUserId, $now, $brandId);
        if ($moduleKey !== '') {
            $sql .= ' AND module_key = ?';
            $types .= 's';
            $params[] = $moduleKey;
        }
        if ($userId > 0) {
            $sql .= ' AND user_id = ?';
            $types .= 'i';
            $params[] = $userId;
        }
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0;
        }
        $bind = array($types);
        foreach ($params as $k => $v) {
            $bind[] = &$params[$k];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
        $stmt->execute();
        $affected = (int) $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }
}
