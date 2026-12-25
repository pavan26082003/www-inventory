<?php

namespace App\Models\Erp;

use Config\ERP_Database;
use mysqli;

/**
 * erp_users — id === Factor user id.
 * PHP 7.4.33 compatible.
 */
class ErpUserModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: ERP_Database::connect();
    }

    public function findById($id)
    {
        $id = (int) $id;
        $stmt = $this->db->prepare('SELECT id, external_email, display_name, first_name, last_name, email, phone, user_type, status, last_synced_at, created_at, updated_at FROM erp_users WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    public function upsertFromFactor($factorUserId, array $profile)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid Factor user id.', 'erp_user_id' => 0, 'already_existed' => false);
        }
        $now = date('Y-m-d H:i:s');
        $email = trim((string) ($profile['email'] ?? ''));
        $phone = trim((string) ($profile['phone'] ?? ''));
        $first = trim((string) ($profile['first_name'] ?? ''));
        $last = trim((string) ($profile['last_name'] ?? ''));
        $display = trim((string) ($profile['display_name'] ?? ''));
        if ($display === '') {
            $display = trim($first . ' ' . $last);
        }
        if ($display === '') {
            $display = $email !== '' ? $email : ('User #' . $factorUserId);
        }

        $existing = $this->findById($factorUserId);
        if (!empty($existing['id'])) {
            $upd = $this->db->prepare("UPDATE erp_users SET external_email = ?, display_name = ?, first_name = ?, last_name = ?, email = ?, phone = ?, status = 'active', last_synced_at = ?, updated_at = ? WHERE id = ?");
            if (!$upd) {
                return array('success' => false, 'message' => $this->db->error, 'erp_user_id' => $factorUserId, 'already_existed' => true);
            }
            $upd->bind_param('ssssssssi', $email, $display, $first, $last, $email, $phone, $now, $now, $factorUserId);
            $ok = $upd->execute();
            $err = $upd->error;
            $upd->close();
            return array('success' => $ok, 'message' => $ok ? 'ERP user updated.' : $err, 'erp_user_id' => $factorUserId, 'already_existed' => true);
        }

        $ins = $this->db->prepare("INSERT INTO erp_users (id, external_email, display_name, first_name, last_name, email, phone, user_type, status, last_synced_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'employee', 'active', ?, ?, ?)");
        if (!$ins) {
            return array('success' => false, 'message' => $this->db->error, 'erp_user_id' => 0, 'already_existed' => false);
        }
        $ins->bind_param('isssssssss', $factorUserId, $email, $display, $first, $last, $email, $phone, $now, $now, $now);
        if (!$ins->execute()) {
            $err = $ins->error;
            $ins->close();
            if ($this->findById($factorUserId)) {
                return array('success' => true, 'message' => 'ERP user already present.', 'erp_user_id' => $factorUserId, 'already_existed' => true);
            }
            return array('success' => false, 'message' => $err, 'erp_user_id' => 0, 'already_existed' => false);
        }
        $ins->close();
        return array('success' => true, 'message' => 'ERP user created.', 'erp_user_id' => $factorUserId, 'already_existed' => false);
    }

    public function setStatus($userId, $status)
    {
        $userId = (int) $userId;
        $status = strtolower(trim((string) $status));
        if (!in_array($status, array('active', 'inactive', 'suspended', 'archived'), true)) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare('UPDATE erp_users SET status = ?, updated_at = ? WHERE id = ?');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ssi', $status, $now, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
