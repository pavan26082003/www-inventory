<?php

namespace App\Models\Factor;

use App\Services\Factor\FactorConnection;
use mysqli;

/** Company-scoped payroll destination. Does not change global purpose rows. PHP 7.4.33 */
class FactorBankDestinationModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: FactorConnection::mysqli();
    }

    public function tableReady()
    {
        $res = $this->db->query("SHOW TABLES LIKE 'user_bank_payroll_destinations'");
        return $res && $res->num_rows > 0;
    }

    public function current($userId, $brandId, $onDate)
    {
        $userId = (int) $userId;
        $brandId = (string) $brandId;
        $onDate = (string) $onDate;
        $stmt = $this->db->prepare(
            "SELECT id, user_id, brand_id, bank_account_id, purpose_code, effective_from, effective_to, is_active
             FROM user_bank_payroll_destinations
             WHERE user_id = ? AND brand_id = ? AND purpose_code = 'payroll' AND is_active = 1
               AND effective_from <= ?
               AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY effective_from DESC, id DESC LIMIT 1"
        );
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('isss', $userId, $brandId, $onDate, $onDate);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    public function selectDestination($userId, $brandId, $accountId, $effectiveFrom, $actorUserId)
    {
        $userId = (int) $userId;
        $accountId = (int) $accountId;
        $actorUserId = (int) $actorUserId;
        $brandId = (string) $brandId;
        $effectiveFrom = (string) $effectiveFrom;
        $priorEnd = date('Y-m-d', strtotime($effectiveFrom . ' -1 day'));
        $now = date('Y-m-d H:i:s');
        $this->db->begin_transaction();
        $close = $this->db->prepare(
            "UPDATE user_bank_payroll_destinations
             SET effective_to = ?, is_active = 0, updated_by_user_id = ?, updated_at = ?
             WHERE user_id = ? AND brand_id = ? AND purpose_code = 'payroll' AND is_active = 1
               AND (effective_to IS NULL OR effective_to >= ?)"
        );
        if (!$close) {
            $this->db->rollback();
            return 0;
        }
        $close->bind_param('sisiss', $priorEnd, $actorUserId, $now, $userId, $brandId, $effectiveFrom);
        $close->execute();
        $close->close();
        $insert = $this->db->prepare(
            "INSERT INTO user_bank_payroll_destinations
             (user_id, brand_id, bank_account_id, purpose_code, effective_from, effective_to, is_active, created_by_user_id, updated_by_user_id, created_at, updated_at)
             VALUES (?, ?, ?, 'payroll', ?, NULL, 1, ?, ?, ?, ?)"
        );
        if (!$insert) {
            $this->db->rollback();
            return 0;
        }
        $insert->bind_param('isisiiss', $userId, $brandId, $accountId, $effectiveFrom, $actorUserId, $actorUserId, $now, $now);
        $ok = $insert->execute();
        $id = $ok ? (int) $insert->insert_id : 0;
        $insert->close();
        if ($id <= 0) {
            $this->db->rollback();
            return 0;
        }
        $this->db->commit();
        return $id;
    }

    public function deactivateAccount($userId, $accountId, $actorUserId)
    {
        $userId = (int) $userId;
        $accountId = (int) $accountId;
        $actorUserId = (int) $actorUserId;
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $stmt = $this->db->prepare(
            "UPDATE user_bank_payroll_destinations
             SET is_active = 0, effective_to = ?, updated_by_user_id = ?, updated_at = ?
             WHERE user_id = ? AND bank_account_id = ? AND is_active = 1"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('sisii', $today, $actorUserId, $now, $userId, $accountId);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
    }
}
