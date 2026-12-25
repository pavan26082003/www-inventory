<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use RuntimeException;

/**
 * Enforces posting_mode settings and period locks before GL posting.
 * Approval is role/permission based (vouchers.approve) — not creator identity.
 * PHP 7.4.33 compatible.
 */
class FinancePostingControlService
{
    /** @var BaseConnection */
    protected $db;

    /** @var FinancePeriodLockService */
    protected $periodLock;

    public function __construct(BaseConnection $db = null, FinancePeriodLockService $periodLock = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->periodLock = $periodLock ?: new FinancePeriodLockService($this->db);
    }

    public static function modeRequiresApproval(string $mode): bool
    {
        $mode = strtolower(trim($mode));
        return in_array($mode, array('approval first', 'approval_first', 'draft then approve', 'draft_then_approve'), true);
    }

    public static function isDirectPostingMode(string $mode): bool
    {
        $mode = strtolower(trim($mode));
        return $mode === '' || $mode === 'direct posting' || $mode === 'direct_posting';
    }

    public function requiresApproval(int $companyId): bool
    {
        return self::modeRequiresApproval($this->getPostingMode($companyId));
    }

    /**
     * @param bool $approvalBypass Reserved for posting-request / system posts that already passed their own approval.
     *                            Must NOT be used as a UI "Post" shortcut.
     */
    public function assertCanPost(int $companyId, array $voucher, int $userId, bool $approvalBypass = false): void
    {
        $voucherDate = (string) ($voucher['voucher_date'] ?? date('Y-m-d'));
        $this->periodLock->assertDatePostable($companyId, $voucherDate, 'post');

        $mode = strtolower($this->getPostingMode($companyId));
        $status = strtolower((string) ($voucher['status'] ?? 'draft'));

        if ($status === 'posted') {
            throw new RuntimeException('Voucher is already posted.');
        }
        if (!in_array($status, array('draft', 'approved'), true)) {
            throw new RuntimeException('Only draft or approved vouchers can be posted.');
        }

        $bypass = $approvalBypass || !empty($voucher['approval_bypass']);
        if (self::modeRequiresApproval($mode) && !$bypass) {
            $approved = $status === 'approved' || !empty($voucher['approved_at']);
            if (!$approved) {
                throw new RuntimeException('Posting mode requires approval. Approve the voucher before posting to the General Ledger.');
            }
        }

        $debit = round((float) ($voucher['total_debit'] ?? 0), 2);
        $credit = round((float) ($voucher['total_credit'] ?? 0), 2);
        if ($debit <= 0 || $credit <= 0 || abs($debit - $credit) > 0.01) {
            throw new RuntimeException('Voucher must be balanced before posting.');
        }

        $lines = isset($voucher['lines']) && is_array($voucher['lines']) ? $voucher['lines'] : array();
        if (count($lines) < 2) {
            throw new RuntimeException('Voucher needs at least two lines before posting.');
        }
    }

    public function assertCanApprove(int $companyId, array $voucher, int $userId): void
    {
        $status = strtolower((string) ($voucher['status'] ?? 'draft'));
        if ($status === 'posted') {
            throw new RuntimeException('Posted voucher cannot be approved again.');
        }
        if ($status === 'cancelled' || $status === 'reversed') {
            throw new RuntimeException('Cancelled or reversed vouchers cannot be approved.');
        }
        if ($status !== 'draft' && $status !== 'approved') {
            throw new RuntimeException('Only draft vouchers can be approved.');
        }

        // Approval is gated by role permission (vouchers.approve) in the controller.
        // Do not block based on creator identity — admins/approvers may approve their own drafts.
        if (!$this->requiresApproval($companyId)) {
            return;
        }
    }

    public function getPostingMode(int $companyId): string
    {
        if (!$this->db->tableExists('finance_settings_preferences')) {
            return 'direct posting';
        }

        $row = $this->db->table('finance_settings_preferences')
            ->where('company_id', $companyId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (!is_array($row)) {
            return 'direct posting';
        }

        $value = '';
        if (isset($row['posting_mode']) && trim((string) $row['posting_mode']) !== '') {
            $value = trim((string) $row['posting_mode']);
        } elseif (!empty($row['setting_key']) && strtolower((string) $row['setting_key']) === 'posting_mode' && !empty($row['setting_value'])) {
            $value = trim((string) $row['setting_value']);
        }

        return $value !== '' ? strtolower($value) : 'direct posting';
    }

    public function getControlsSummary(int $companyId): array
    {
        $periods = $this->periodLock->listPeriods($companyId);
        $open = 0;
        $closed = 0;
        $locked = 0;
        foreach ($periods as $p) {
            $s = strtolower((string) ($p['status'] ?? 'open'));
            if ($s === 'locked') {
                $locked++;
            } elseif ($s === 'closed') {
                $closed++;
            } else {
                $open++;
            }
        }

        return array(
            'posting_mode' => $this->getPostingMode($companyId),
            'periods_total' => count($periods),
            'periods_open' => $open,
            'periods_closed' => $closed,
            'periods_locked' => $locked,
        );
    }
}
