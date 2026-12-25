<?php

namespace App\Models\Factor;

use App\Services\Factor\FactorConnection;
use mysqli;

/** factor_db2.user_bank_accounts — PHP 7.4.33 */
class FactorBankAccountModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: FactorConnection::mysqli();
    }

    public function listByUser($userId)
    {
        $userId = (int) $userId;
        $rows = array();
        $stmt = $this->db->prepare("SELECT id, account_uuid, user_id, account_holder_name, bank_name, branch_name, ifsc_code, micr_code, swift_code, iban, account_type, account_number_last4, account_number_masked, verification_status, status, allow_payroll_credit, allow_reimbursement_credit, created_at, updated_at FROM user_bank_accounts WHERE user_id = ? AND deleted = 0 AND status <> 'deleted' ORDER BY id DESC");
        if (!$stmt) {
            return $rows;
        }
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    public function findById($accountId)
    {
        $accountId = (int) $accountId;
        $stmt = $this->db->prepare("SELECT id, account_uuid, user_id, account_holder_name, bank_name, branch_name, ifsc_code, micr_code, swift_code, iban, account_type, account_number_last4, account_number_masked, verification_status, status, allow_payroll_credit, allow_reimbursement_credit, created_at, updated_at FROM user_bank_accounts WHERE id = ? AND deleted = 0 LIMIT 1");
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    public function insertAccount(array $row)
    {
        $sql = "INSERT INTO user_bank_accounts
            (account_uuid, user_id, account_holder_name, bank_name, branch_name, ifsc_code, account_type,
             account_number_encrypted, account_number_hash, account_number_last4, account_number_masked,
             verification_status, allow_payroll_credit, allow_reimbursement_credit, allow_refund_credit,
             bank_text_json, status, created_by_user_id, updated_by_user_id, created_at, updated_at, deleted)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,'pending',?,?,?,?, 'active', ?,?, ?,?, 0)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0;
        }
        $uuid = (string) $row['account_uuid'];
        $userId = (int) $row['user_id'];
        $holder = (string) $row['account_holder_name'];
        $bank = (string) $row['bank_name'];
        $branch = $row['branch_name'];
        $ifsc = (string) $row['ifsc_code'];
        $type = (string) $row['account_type'];
        $encrypted = $row['account_number_encrypted'];
        $hash = (string) $row['account_number_hash'];
        $last4 = (string) $row['account_number_last4'];
        $masked = (string) $row['account_number_masked'];
        $payroll = (int) $row['allow_payroll_credit'];
        $reimburse = (int) $row['allow_reimbursement_credit'];
        $refund = (int) $row['allow_refund_credit'];
        $text = (string) $row['bank_text_json'];
        $actor = $row['actor_user_id'] > 0 ? (int) $row['actor_user_id'] : null;
        $now = (string) $row['now'];
        $stmt->bind_param(
            'sisssssssssiiisiiss',
            $uuid, $userId, $holder, $bank, $branch, $ifsc, $type,
            $encrypted, $hash, $last4, $masked,
            $payroll, $reimburse, $refund, $text, $actor, $actor, $now, $now
        );
        $ok = $stmt->execute();
        $id = $ok ? (int) $stmt->insert_id : 0;
        $stmt->close();
        return $id;
    }

    public function updateAccount($accountId, $userId, array $sets)
    {
        $accountId = (int) $accountId;
        $userId = (int) $userId;
        $allowed = array('account_holder_name', 'bank_name', 'branch_name', 'ifsc_code', 'account_type', 'allow_payroll_credit', 'allow_reimbursement_credit', 'allow_refund_credit', 'bank_text_json', 'status', 'deleted', 'updated_by_user_id', 'updated_at', 'account_number_encrypted', 'account_number_hash', 'account_number_last4', 'account_number_masked', 'verification_status', 'verified_by_user_id', 'verified_at', 'rejection_reason');
        $parts = array();
        $types = '';
        $values = array();
        foreach ($allowed as $column) {
            if (!array_key_exists($column, $sets)) {
                continue;
            }
            $value = $sets[$column];
            if ($value === null) {
                $parts[] = $column . ' = NULL';
                continue;
            }
            $parts[] = $column . ' = ?';
            if (is_int($value)) {
                $types .= 'i';
            } else {
                $types .= 's';
                $value = (string) $value;
            }
            $values[] = $value;
        }
        if (!$parts) {
            return false;
        }
        $sql = 'UPDATE user_bank_accounts SET ' . implode(', ', $parts) . ' WHERE id = ? AND user_id = ?';
        $types .= 'ii';
        $values[] = $accountId;
        $values[] = $userId;
        $stmt = $this->db->prepare($sql);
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

    public function findDuplicate($hash, $ifsc, $exceptId)
    {
        $exceptId = (int) $exceptId;
        $stmt = $this->db->prepare("SELECT id, user_id FROM user_bank_accounts WHERE account_number_hash = ? AND UPPER(COALESCE(ifsc_code,'')) = ? AND deleted = 0 AND status <> 'deleted' AND id <> ? LIMIT 1");
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('ssi', $hash, $ifsc, $exceptId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }
}
