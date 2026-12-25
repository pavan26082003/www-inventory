<?php

namespace App\Models\Factor;

use App\Services\Factor\FactorConnection;
use mysqli;

/** factor_db*.user_statutory_identifiers — PHP 7.4.33 */
class FactorStatutoryIdentifierModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: FactorConnection::mysqli();
    }

    public function tableReady()
    {
        $res = @$this->db->query("SHOW TABLES LIKE 'user_statutory_identifiers'");
        return $res && $res->num_rows > 0;
    }

    public function findByUserId($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !$this->tableReady()) {
            return array();
        }
        $stmt = $this->db->prepare(
            "SELECT id, user_id, pan_encrypted, pan_hash, pan_last4, uan_encrypted, uan_hash, uan_last4,
                    esi_encrypted, esi_hash, esi_last4, status, created_at, updated_at
             FROM user_statutory_identifiers
             WHERE user_id = ? AND status = 'active' LIMIT 1"
        );
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    public function upsert($userId, array $sets)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !$this->tableReady()) {
            return 0;
        }
        $existing = $this->findByUserId($userId);
        $now = (string) ($sets['updated_at'] ?? date('Y-m-d H:i:s'));
        if (!empty($existing['id'])) {
            return $this->updateRow((int) $existing['id'], $sets, $now) ? (int) $existing['id'] : 0;
        }
        return $this->insertRow($userId, $sets, $now);
    }

    private function updateRow($id, array $sets, $now)
    {
        $cols = array(
            'pan_encrypted', 'pan_hash', 'pan_last4',
            'uan_encrypted', 'uan_hash', 'uan_last4',
            'esi_encrypted', 'esi_hash', 'esi_last4',
            'updated_by_user_id', 'status',
        );
        $parts = array();
        $types = '';
        $params = array();
        foreach ($cols as $col) {
            if (!array_key_exists($col, $sets)) {
                continue;
            }
            $parts[] = '`' . $col . '` = ?';
            $val = $sets[$col];
            if ($col === 'updated_by_user_id') {
                $types .= 'i';
                $params[] = (int) $val;
            } else {
                $types .= 's';
                $params[] = $val;
            }
        }
        $parts[] = '`updated_at` = ?';
        $types .= 'si';
        $params[] = $now;
        $params[] = (int) $id;
        if (!$parts) {
            return false;
        }
        $sql = 'UPDATE user_statutory_identifiers SET ' . implode(', ', $parts) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $this->bind($stmt, $types, $params);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
    }

    private function insertRow($userId, array $sets, $now)
    {
        $actor = isset($sets['created_by_user_id']) ? (int) $sets['created_by_user_id'] : 0;
        $fields = array(
            'user_id' => $userId,
            'pan_encrypted' => array_key_exists('pan_encrypted', $sets) ? $sets['pan_encrypted'] : null,
            'pan_hash' => array_key_exists('pan_hash', $sets) ? $sets['pan_hash'] : null,
            'pan_last4' => array_key_exists('pan_last4', $sets) ? $sets['pan_last4'] : null,
            'uan_encrypted' => array_key_exists('uan_encrypted', $sets) ? $sets['uan_encrypted'] : null,
            'uan_hash' => array_key_exists('uan_hash', $sets) ? $sets['uan_hash'] : null,
            'uan_last4' => array_key_exists('uan_last4', $sets) ? $sets['uan_last4'] : null,
            'esi_encrypted' => array_key_exists('esi_encrypted', $sets) ? $sets['esi_encrypted'] : null,
            'esi_hash' => array_key_exists('esi_hash', $sets) ? $sets['esi_hash'] : null,
            'esi_last4' => array_key_exists('esi_last4', $sets) ? $sets['esi_last4'] : null,
            'status' => 'active',
            'created_by_user_id' => $actor > 0 ? $actor : null,
            'updated_by_user_id' => $actor > 0 ? $actor : null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $cols = array_keys($fields);
        $placeholders = array_fill(0, count($cols), '?');
        $sql = 'INSERT INTO user_statutory_identifiers (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', $placeholders) . ')';
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0;
        }
        $types = '';
        $params = array();
        foreach ($fields as $key => $val) {
            if ($key === 'user_id' || $key === 'created_by_user_id' || $key === 'updated_by_user_id') {
                $types .= 'i';
                $params[] = $val === null ? 0 : (int) $val;
            } else {
                $types .= 's';
                $params[] = $val;
            }
        }
        $this->bind($stmt, $types, $params);
        $ok = $stmt->execute();
        $id = $ok ? (int) $stmt->insert_id : 0;
        $stmt->close();
        return $id;
    }

    private function bind($stmt, $types, array $params)
    {
        $bind = array($types);
        foreach ($params as $k => $v) {
            $bind[] = &$params[$k];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
}
