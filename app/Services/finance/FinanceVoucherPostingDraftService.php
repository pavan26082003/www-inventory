<?php

namespace App\Services\finance;

use App\Models\finance\FinanceVouchersModel;
use Config\Finance_Database;

/**
 * Builds the posting draft used by BOTH accounting preview and save/post.
 * Preview and post must share this builder so validation cannot diverge.
 * PHP 7.4 compatible.
 */
class FinanceVoucherPostingDraftService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceVoucherSchemaService */
    protected $schemas;

    /** @var FinanceVouchersModel */
    protected $vouchers;

    public function __construct($db = null, FinanceVoucherSchemaService $schemas = null, FinanceVouchersModel $vouchers = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->schemas = $schemas ?: new FinanceVoucherSchemaService();
        $this->vouchers = $vouchers ?: new FinanceVouchersModel($this->db);
    }

    /**
     * Build + validate a posting draft from UI/API payload.
     *
     * @return array{success:bool,valid:bool,message:string,draft:array,preview:array}
     */
    public function build(array $payload)
    {
        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            return $this->fail('company_id is required.');
        }

        try {
            $type = $this->schemas->normalizeType($payload['voucher_type'] ?? 'payment');
            $schema = $this->schemas->getSchema($type);
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }

        $mode = strtolower(trim((string) ($payload['entry_mode'] ?? ($payload['mode'] ?? ($schema['default_mode'] ?? 'accounting')))));
        if ($mode === '') {
            $mode = 'accounting';
        }
        if (!empty($schema['modes']) && is_array($schema['modes']) && !in_array($mode, $schema['modes'], true)) {
            return $this->fail('Invalid entry mode for ' . $type . '. Allowed: ' . implode(', ', $schema['modes']));
        }

        $errors = array();
        $warnings = array();
        $constraints = isset($schema['constraints']) && is_array($schema['constraints']) ? $schema['constraints'] : array();

        // Stock items never allowed on payment/receipt/contra (and never write Inv/Proc).
        if (empty($constraints['allow_stock_items'])) {
            if (!empty($payload['stock_lines']) || (!empty($payload['items']) && $mode !== 'item')) {
                // item mode may carry Finance snapshot items; stock_lines always blocked
            }
            if (!empty($payload['stock_lines']) && is_array($payload['stock_lines']) && count($payload['stock_lines']) > 0) {
                $errors[] = 'Stock item lines are not allowed on ' . $type . ' vouchers.';
            }
        }

        if (!empty($constraints['require_party'])) {
            $partyName = trim((string) ($payload['party_name'] ?? ''));
            $partyId = (int) ($payload['party_id'] ?? 0);
            if ($partyName === '' && $partyId <= 0) {
                $errors[] = 'Party is required for ' . str_replace('_', ' ', $type) . ' vouchers.';
            }
        }

        if ($mode === 'item' && in_array($type, array('purchase', 'sales'), true)) {
            $warnings[] = 'Item mode stores Finance-owned snapshots only. Inventory/Procurement are not updated.';
            if (empty($payload['items']) || !is_array($payload['items']) || count($payload['items']) === 0) {
                $warnings[] = 'No item lines supplied — accounting lines will still be used for posting.';
            }
        }

        if (!empty($constraints['duplicate_effect_guard'])) {
            $dup = $this->detectDuplicateSourceEffect($companyId, $type, $payload);
            if ($dup !== null) {
                $errors[] = $dup;
            }
        }

        $prepared = null;
        $resolutionAudit = array();
        try {
            // Reuse the same line preparation the save path uses (same COA + balance rules).
            $prepared = $this->vouchers->prepareVoucherLinesForDraft($companyId, $type, $payload);
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $lines = array();
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        if (is_array($prepared) && !empty($prepared['lines'])) {
            foreach ($prepared['lines'] as $line) {
                $role = $this->ledgerRoleForAccount($companyId, (int) ($line['account_id'] ?? 0));
                $resolved = array(
                    'id' => (int) ($line['account_id'] ?? 0),
                    'code' => (string) ($line['account_code'] ?? ''),
                    'name' => (string) ($line['account_name'] ?? ''),
                    'role' => $role,
                );
                $resolutionAudit[] = $resolved;
                $debit = round((float) ($line['debit'] ?? 0), 2);
                $credit = round((float) ($line['credit'] ?? 0), 2);
                $totalDebit += $debit;
                $totalCredit += $credit;
                $lines[] = array_merge($line, array('resolved' => $resolved));
            }

            try {
                $this->assertCashBankConstraints($constraints, $lines, $type);
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        $balanced = abs($totalDebit - $totalCredit) <= 0.01 && $totalDebit > 0;
        if (is_array($prepared) && !$balanced && empty($errors)) {
            $errors[] = 'Voucher is not balanced. Debit and credit must be equal.';
        }

        $draftKey = hash('sha256', json_encode(array(
            'company_id' => $companyId,
            'voucher_type' => $type,
            'mode' => $mode,
            'header' => array(
                'voucher_date' => (string) ($payload['voucher_date'] ?? ''),
                'party_name' => (string) ($payload['party_name'] ?? ''),
                'reference_no' => (string) ($payload['reference_no'] ?? ''),
                'payment_mode' => (string) ($payload['payment_mode'] ?? ''),
                'narration' => (string) ($payload['narration'] ?? ''),
            ),
            'lines' => $lines,
        )));

        $valid = count($errors) === 0 && $balanced && count($lines) >= 2;
        $draft = array(
            'draft_key' => $draftKey,
            'voucher_type' => $type,
            'mode' => $mode,
            'schema_version' => (int) ($schema['version'] ?? 1),
            'layout' => (string) ($schema['layout'] ?? 'two_sided'),
            'header' => array(
                'voucher_date' => (string) ($payload['voucher_date'] ?? date('Y-m-d')),
                'party_name' => trim((string) ($payload['party_name'] ?? '')),
                'party_id' => (int) ($payload['party_id'] ?? 0),
                'reference_no' => trim((string) ($payload['reference_no'] ?? '')),
                'bank_reference' => trim((string) ($payload['bank_reference'] ?? '')),
                'payment_mode' => trim((string) ($payload['payment_mode'] ?? '')),
                'narration' => trim((string) ($payload['narration'] ?? '')),
                'status' => strtolower(trim((string) ($payload['status'] ?? 'draft'))),
            ),
            'lines' => $lines,
            'items' => ($mode === 'item' && !empty($payload['items']) && is_array($payload['items'])) ? $payload['items'] : array(),
            'totals' => array(
                'debit' => round($totalDebit, 2),
                'credit' => round($totalCredit, 2),
                'balanced' => $balanced,
            ),
            'resolution_audit' => $resolutionAudit,
            'warnings' => $warnings,
            'errors' => $errors,
            'valid' => $valid,
            'constraints' => $constraints,
            'ui' => isset($schema['ui']) ? $schema['ui'] : array(),
            // Payload shape ready for FinanceVouchersModel::saveVoucher
            'save_payload' => $this->toSavePayload($payload, $type, $mode, $prepared),
        );

        $preview = array(
            'gl_rows' => array_map(function ($line) {
                return array(
                    'account_id' => (int) ($line['account_id'] ?? 0),
                    'account_code' => (string) ($line['account_code'] ?? ''),
                    'account_name' => (string) ($line['account_name'] ?? ''),
                    'debit' => round((float) ($line['debit'] ?? 0), 2),
                    'credit' => round((float) ($line['credit'] ?? 0), 2),
                    'description' => (string) ($line['description'] ?? ''),
                );
            }, $lines),
            'effects' => array(
                'ap' => in_array($type, array('purchase', 'debit_note', 'credit_note', 'payment'), true),
                'ar' => in_array($type, array('sales', 'receipt', 'debit_note', 'credit_note'), true),
                'bank_queue' => in_array($type, array('payment', 'receipt', 'contra'), true),
                'item_snapshots' => ($mode === 'item' && !empty($payload['items']) && is_array($payload['items'])) ? count($payload['items']) : 0,
            ),
            'message' => $valid
                ? 'Balanced. The same posting draft will be used when you save or post.'
                : (count($errors) ? implode(' ', $errors) : 'Draft is incomplete.'),
        );

        return array(
            'success' => true,
            'valid' => $valid,
            'message' => $valid ? 'Accounting preview ready.' : 'Accounting preview has validation issues.',
            'draft' => $draft,
            'preview' => $preview,
            'schema' => array(
                'voucher_type' => $type,
                'layout' => $schema['layout'],
                'modes' => $schema['modes'],
                'ui' => isset($schema['ui']) ? $schema['ui'] : array(),
            ),
        );
    }

    /**
     * Assert draft is valid before save/post. Returns the build result or throws.
     */
    public function assertValid(array $payload)
    {
        $result = $this->build($payload);
        if (empty($result['valid'])) {
            $errors = isset($result['draft']['errors']) && is_array($result['draft']['errors'])
                ? $result['draft']['errors']
                : array('Voucher draft is invalid.');
            throw new \RuntimeException(implode(' ', $errors));
        }
        return $result;
    }

    protected function toSavePayload(array $payload, $type, $mode, $prepared)
    {
        $out = $payload;
        $out['voucher_type'] = $type;
        $out['entry_mode'] = $mode;
        if (is_array($prepared) && !empty($prepared['lines'])) {
            // Prefer normalized lines so save uses identical accounts/amounts as preview.
            if (in_array($type, array('journal', 'opening', 'adjustment'), true) || count($prepared['lines']) >= 2) {
                $out['lines'] = $prepared['lines'];
                $out['amount'] = $prepared['amount'];
            }
        }
        return $out;
    }

    protected function assertCashBankConstraints(array $constraints, array $lines, $type)
    {
        $cashBankOnly = !empty($constraints['cash_bank_only']);
        $side = isset($constraints['cash_bank_side']) ? $constraints['cash_bank_side'] : null;
        if (!$cashBankOnly && ($side === null || $side === '')) {
            return;
        }

        foreach ($lines as $line) {
            $role = strtolower((string) (($line['resolved']['role'] ?? '') ?: ''));
            $isCashBank = in_array($role, array('cash', 'bank'), true);
            $debit = (float) ($line['debit'] ?? 0);
            $credit = (float) ($line['credit'] ?? 0);
            $name = (string) ($line['account_name'] ?? '');

            if ($cashBankOnly && !$isCashBank) {
                throw new \RuntimeException('Contra vouchers allow cash/bank ledgers only. Invalid: ' . $name);
            }

            // Payment/receipt: enforce only when ledger_role is explicitly set to a non cash/bank role.
            if ($side === 'credit' && $credit > 0 && $role !== '' && $role !== 'general' && !$isCashBank) {
                throw new \RuntimeException('Payment credit side must be a cash or bank ledger. Got role "' . $role . '" on ' . $name);
            }
            if ($side === 'debit' && $debit > 0 && $role !== '' && $role !== 'general' && !$isCashBank) {
                throw new \RuntimeException('Receipt debit side must be a cash or bank ledger. Got role "' . $role . '" on ' . $name);
            }
        }
    }

    protected function ledgerRoleForAccount($companyId, $accountId)
    {
        if ($accountId <= 0 || !$this->db->tableExists('finance_gl_accounts')) {
            return 'general';
        }
        $row = $this->db->table('finance_gl_accounts')
            ->select('ledger_role, account_name, account_code')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $accountId)
            ->get(1)
            ->getRowArray();
        if (!$row) {
            return 'general';
        }
        $role = strtolower(trim((string) ($row['ledger_role'] ?? '')));
        if ($role !== '') {
            return $role;
        }
        $hay = strtolower((string) ($row['account_name'] ?? '') . ' ' . (string) ($row['account_code'] ?? ''));
        if (strpos($hay, 'cash') !== false) {
            return 'cash';
        }
        if (strpos($hay, 'bank') !== false) {
            return 'bank';
        }
        return 'general';
    }

    /**
     * Soft duplicate-effect guard for DN/CN when a source link is present.
     * @return string|null error message
     */
    protected function detectDuplicateSourceEffect($companyId, $type, array $payload)
    {
        $sourceModule = trim((string) ($payload['source_module'] ?? ''));
        $sourceType = trim((string) ($payload['source_type'] ?? ''));
        $sourceId = (int) ($payload['source_id'] ?? 0);
        $selfId = (int) ($payload['id'] ?? 0);
        if ($sourceModule === '' || $sourceType === '' || $sourceId <= 0) {
            return null;
        }
        if (!$this->db->tableExists('finance_vouchers')) {
            return null;
        }

        $builder = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('voucher_type', $type)
            ->where('source_module', $sourceModule)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->whereNotIn('status', array('cancelled', 'reversed'));
        if ($selfId > 0) {
            $builder->where('id !=', $selfId);
        }
        $existing = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
        if ($existing) {
            return 'Duplicate effect blocked: ' . str_replace('_', ' ', $type)
                . ' ' . ($existing['voucher_no'] ?? ('#' . $existing['id']))
                . ' already exists for this source.';
        }
        return null;
    }

    protected function fail($message)
    {
        return array(
            'success' => false,
            'valid' => false,
            'message' => (string) $message,
            'draft' => array(
                'valid' => false,
                'errors' => array((string) $message),
                'warnings' => array(),
                'lines' => array(),
                'totals' => array('debit' => 0, 'credit' => 0, 'balanced' => false),
            ),
            'preview' => array(
                'gl_rows' => array(),
                'effects' => array(),
                'message' => (string) $message,
            ),
        );
    }
}
