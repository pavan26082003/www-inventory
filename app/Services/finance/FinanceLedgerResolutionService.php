<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Single validated ledger-resolution service for vendor settlement postings.
 *
 * Finance currently carries two chart-of-accounts structures:
 *   - finance_gl_accounts  (canonical GL COA — the only COA this service posts to)
 *   - finance_accounts     (legacy; only reachable through explicit mapping)
 *
 * Rules enforced here:
 *   - Every resolution happens against the ACTIVE canonical COA (finance_gl_accounts).
 *   - Ambiguous matches (two active ledgers with the same name/code) are REJECTED,
 *     never silently picked.
 *   - Missing mappings are rejected with a clear message.
 *   - Every successful resolution returns an audit trail (coa_source + ledger ids)
 *     which callers persist in ledger_resolution_json.
 *
 * PHP 7.4 compatible. Finance DB only.
 */
class FinanceLedgerResolutionService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    /**
     * Resolves every ledger needed for a vendor refund / credit settlement.
     *
     * @param int   $companyId
     * @param array $options vendor_id, bank_ledger_id, bank_account_name, need_tax (bool)
     * @return array{
     *   coa_source:string, vendor_control:array, vendor_subledger:array,
     *   refund_receivable:array, bank:array, tax_input:array|null, tax_output:array|null,
     *   resolved_at:string, audit:array
     * }
     */
    public function resolveForVendorSettlement(int $companyId, array $options = array()): array
    {
        if (!$this->db->tableExists('finance_gl_accounts')) {
            throw new \RuntimeException('Canonical chart of accounts (finance_gl_accounts) is not available.');
        }

        $audit = array();

        $vendorControl = $this->resolveVendorControlLedger($companyId, (int) ($options['vendor_id'] ?? 0), $audit);
        $vendorSub = $this->resolveVendorSubLedger($companyId, (int) ($options['vendor_id'] ?? 0), $vendorControl, $audit);
        $refundReceivable = $this->resolveRefundReceivableLedger($companyId, $audit);
        $bank = $this->resolveBankLedger(
            $companyId,
            (int) ($options['bank_ledger_id'] ?? 0),
            trim((string) ($options['bank_account_name'] ?? '')),
            $audit
        );

        $taxInput = null;
        $taxOutput = null;
        if (!empty($options['need_tax'])) {
            $taxInput = $this->resolveUniqueByCodeThenName($companyId, array('GSTIN'), array('GST Input Credit'), array('asset'), 'tax_input', $audit, false);
            $taxOutput = $this->resolveUniqueByCodeThenName($companyId, array('GSTPAY', 'TAX001'), array('GST Output Tax Payable', 'GST Payable'), array('liability'), 'tax_output', $audit, false);
        }

        return array(
            'coa_source' => 'finance_gl_accounts',
            'vendor_control' => $vendorControl,
            'vendor_subledger' => $vendorSub,
            'refund_receivable' => $refundReceivable,
            'bank' => $bank,
            'tax_input' => $taxInput,
            'tax_output' => $taxOutput,
            'resolved_at' => date('Y-m-d H:i:s'),
            'audit' => $audit,
        );
    }

    /**
     * Vendor control ledger: party-mapped payable ledger first (same convention
     * as FinanceStandaloneApWorkflowService), then unique control-name match.
     */
    public function resolveVendorControlLedger(int $companyId, int $vendorId, array &$audit): array
    {
        if ($vendorId > 0 && $this->db->tableExists('finance_parties') && $this->db->fieldExists('payable_ledger_id', 'finance_parties')) {
            $party = $this->db->table('finance_parties')
                ->where('id', $vendorId)
                ->where('company_id', $companyId)
                ->get(1)
                ->getRowArray();
            if (!empty($party['payable_ledger_id'])) {
                $ledger = $this->loadActiveLedger($companyId, (int) $party['payable_ledger_id']);
                if ($ledger) {
                    $audit[] = array('role' => 'vendor_control', 'method' => 'finance_parties.payable_ledger_id', 'ledger_id' => (int) $ledger['id'], 'ledger_name' => (string) $ledger['account_name']);
                    return $this->pack($ledger);
                }
                throw new \RuntimeException('Vendor party #' . $vendorId . ' maps to payable ledger #' . (int) $party['payable_ledger_id'] . ' which is missing or inactive in the canonical COA.');
            }
        }

        $ledger = $this->resolveUniqueByCodeThenName(
            $companyId,
            array('2001', 'VEN001'),
            array('Accounts Payable', 'Vendor Payables', 'Sundry Creditors', 'Creditors'),
            array('liability'),
            'vendor_control',
            $audit,
            true
        );
        return $ledger;
    }

    /**
     * Vendor sub-ledger. When party payable_ledger_id points to a dedicated
     * per-vendor ledger, that IS the sub-ledger; otherwise the control ledger
     * doubles as posting target and the sub-ledger dimension is the party row.
     */
    public function resolveVendorSubLedger(int $companyId, int $vendorId, array $vendorControl, array &$audit): array
    {
        if ($vendorId > 0 && $this->db->tableExists('finance_parties')) {
            $party = $this->db->table('finance_parties')
                ->where('id', $vendorId)
                ->where('company_id', $companyId)
                ->get(1)
                ->getRowArray();
            if (!empty($party['id'])) {
                $audit[] = array('role' => 'vendor_subledger', 'method' => 'finance_parties', 'party_id' => (int) $party['id'], 'party_name' => (string) ($party['party_name'] ?? $party['name'] ?? ''));
                return array(
                    'type' => 'party',
                    'party_id' => (int) $party['id'],
                    'party_name' => (string) ($party['party_name'] ?? $party['name'] ?? ''),
                    'posting_ledger_id' => (int) ($vendorControl['id'] ?? 0),
                    'posting_ledger_name' => (string) ($vendorControl['name'] ?? ''),
                );
            }
        }

        $audit[] = array('role' => 'vendor_subledger', 'method' => 'control_only', 'party_id' => 0);
        return array(
            'type' => 'control_only',
            'party_id' => 0,
            'party_name' => '',
            'posting_ledger_id' => (int) ($vendorControl['id'] ?? 0),
            'posting_ledger_name' => (string) ($vendorControl['name'] ?? ''),
        );
    }

    /**
     * Purchase return / vendor refund receivable ledger.
     * Auto-provisions a dedicated ledger once (idempotent by unique code) so the
     * refund entitlement never hides inside an unrelated receivable account.
     */
    public function resolveRefundReceivableLedger(int $companyId, array &$audit): array
    {
        $existing = $this->findActiveByCode($companyId, 'VRRECV');
        if (count($existing) > 1) {
            throw new \RuntimeException('Ambiguous ledger: multiple active "VRRECV" vendor refund receivable ledgers found. Deactivate duplicates before posting.');
        }
        if (count($existing) === 1) {
            $audit[] = array('role' => 'refund_receivable', 'method' => 'code:VRRECV', 'ledger_id' => (int) $existing[0]['id'], 'ledger_name' => (string) $existing[0]['account_name']);
            return $this->pack($existing[0]);
        }

        $byName = $this->findActiveByName($companyId, 'Vendor Refund Receivable');
        if (count($byName) > 1) {
            throw new \RuntimeException('Ambiguous ledger: multiple active "Vendor Refund Receivable" ledgers found. Deactivate duplicates before posting.');
        }
        if (count($byName) === 1) {
            $audit[] = array('role' => 'refund_receivable', 'method' => 'name', 'ledger_id' => (int) $byName[0]['id'], 'ledger_name' => (string) $byName[0]['account_name']);
            return $this->pack($byName[0]);
        }

        $now = date('Y-m-d H:i:s');
        $insert = array(
            'company_id' => $companyId,
            'account_code' => 'VRRECV',
            'account_name' => 'Vendor Refund Receivable',
            'account_type' => 'asset',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        );
        $fields = $this->db->getFieldNames('finance_gl_accounts');
        $filtered = array();
        foreach ($insert as $k => $v) {
            if (in_array($k, $fields, true)) {
                $filtered[$k] = $v;
            }
        }
        $this->db->table('finance_gl_accounts')->insert($filtered);
        $id = (int) $this->db->insertID();
        if ($id <= 0) {
            throw new \RuntimeException('Unable to provision the Vendor Refund Receivable ledger.');
        }
        $ledger = $this->loadActiveLedger($companyId, $id);
        $audit[] = array('role' => 'refund_receivable', 'method' => 'auto_provisioned', 'ledger_id' => $id, 'ledger_name' => 'Vendor Refund Receivable');
        return $this->pack($ledger);
    }

    /**
     * Bank ledger: explicit id first, then exact unique name; never guesses
     * between two matching bank ledgers.
     */
    public function resolveBankLedger(int $companyId, int $bankLedgerId, string $bankAccountName, array &$audit): array
    {
        if ($bankLedgerId > 0) {
            $ledger = $this->loadActiveLedger($companyId, $bankLedgerId);
            if (!$ledger) {
                throw new \RuntimeException('Selected bank ledger #' . $bankLedgerId . ' is missing or inactive in the canonical COA.');
            }
            $audit[] = array('role' => 'bank', 'method' => 'explicit_id', 'ledger_id' => (int) $ledger['id'], 'ledger_name' => (string) $ledger['account_name']);
            return $this->pack($ledger);
        }

        if ($bankAccountName !== '') {
            $matches = $this->findActiveByName($companyId, $bankAccountName);
            if (count($matches) > 1) {
                throw new \RuntimeException('Ambiguous bank ledger: ' . count($matches) . ' active ledgers named "' . $bankAccountName . '". Select the bank ledger explicitly.');
            }
            if (count($matches) === 1) {
                $audit[] = array('role' => 'bank', 'method' => 'name', 'ledger_id' => (int) $matches[0]['id'], 'ledger_name' => (string) $matches[0]['account_name']);
                return $this->pack($matches[0]);
            }
            throw new \RuntimeException('Bank ledger "' . $bankAccountName . '" was not found in the canonical COA. Create it in Chart of Accounts or select another account.');
        }

        throw new \RuntimeException('Receiving bank ledger is required. Select the bank account that received the funds.');
    }

    // ------------------------------------------------------------------
    // internals
    // ------------------------------------------------------------------

    protected function resolveUniqueByCodeThenName(int $companyId, array $codes, array $names, array $types, string $role, array &$audit, bool $required)
    {
        foreach ($codes as $code) {
            $matches = $this->findActiveByCode($companyId, $code);
            if (count($matches) > 1) {
                throw new \RuntimeException('Ambiguous ledger: multiple active ledgers share code "' . $code . '". Deactivate duplicates before posting.');
            }
            if (count($matches) === 1) {
                $audit[] = array('role' => $role, 'method' => 'code:' . $code, 'ledger_id' => (int) $matches[0]['id'], 'ledger_name' => (string) $matches[0]['account_name']);
                return $this->pack($matches[0]);
            }
        }

        foreach ($names as $name) {
            $matches = $this->findActiveByName($companyId, $name, $types);
            if (count($matches) > 1) {
                throw new \RuntimeException('Ambiguous ledger: ' . count($matches) . ' active ledgers named "' . $name . '". Deactivate duplicates or map the party to a specific ledger.');
            }
            if (count($matches) === 1) {
                $audit[] = array('role' => $role, 'method' => 'name:' . $name, 'ledger_id' => (int) $matches[0]['id'], 'ledger_name' => (string) $matches[0]['account_name']);
                return $this->pack($matches[0]);
            }
        }

        if ($required) {
            throw new \RuntimeException('Required ledger not found for role "' . $role . '" (looked for ' . implode(', ', array_merge($codes, $names)) . ') in the canonical COA.');
        }

        $audit[] = array('role' => $role, 'method' => 'not_found', 'ledger_id' => 0);
        return null;
    }

    protected function findActiveByCode(int $companyId, string $code): array
    {
        $builder = $this->db->table('finance_gl_accounts')
            ->where('account_code', $code)
            ->where('status', 'active');
        $this->scopeCompany($builder, $companyId);
        return $builder->get()->getResultArray();
    }

    protected function findActiveByName(int $companyId, string $name, array $types = array()): array
    {
        $builder = $this->db->table('finance_gl_accounts')
            ->where('account_name', $name)
            ->where('status', 'active');
        if (!empty($types)) {
            $builder->whereIn('account_type', $types);
        }
        $this->scopeCompany($builder, $companyId);
        return $builder->get()->getResultArray();
    }

    protected function loadActiveLedger(int $companyId, int $id)
    {
        $builder = $this->db->table('finance_gl_accounts')
            ->where('id', $id)
            ->where('status', 'active');
        $this->scopeCompany($builder, $companyId);
        $row = $builder->get(1)->getRowArray();
        return is_array($row) && !empty($row['id']) ? $row : null;
    }

    protected function scopeCompany($builder, int $companyId): void
    {
        if ($companyId > 0 && $this->db->fieldExists('company_id', 'finance_gl_accounts')) {
            $builder->groupStart()->where('company_id', $companyId)->orWhere('company_id', 0)->groupEnd();
        }
        if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
            $builder->where('deleted_at', null);
        }
    }

    /**
     * Resolve a single active canonical ledger by id. Rejects inactive/missing/wrong company.
     */
    public function resolveLedgerById(int $companyId, int $ledgerId): array
    {
        if ($ledgerId <= 0) {
            throw new \RuntimeException('Ledger id is required.');
        }
        $ledger = $this->loadActiveLedger($companyId, $ledgerId);
        if (!$ledger) {
            throw new \RuntimeException('Active ledger #' . $ledgerId . ' was not found in finance_gl_accounts.');
        }
        if (!empty($ledger['posting_allowed']) && (int) $ledger['posting_allowed'] === 0) {
            throw new \RuntimeException('Ledger "' . ($ledger['account_name'] ?? $ledgerId) . '" does not allow posting.');
        }
        return $this->pack($ledger);
    }

    public function assertSameCoa(string $expected = 'finance_gl_accounts'): void
    {
        if ($expected !== 'finance_gl_accounts') {
            throw new \RuntimeException('Only the canonical COA finance_gl_accounts is supported for posting.');
        }
        if (!$this->db->tableExists('finance_gl_accounts')) {
            throw new \RuntimeException('Canonical chart of accounts (finance_gl_accounts) is not available.');
        }
    }

    public function resolveAccountTypeFromGroup(int $companyId, int $groupId = 0, string $groupName = ''): array
    {
        $svc = new FinanceLedgerGroupHierarchyService($this->db);
        return $svc->resolveAccountType($companyId, $groupId, $groupName);
    }

    protected function pack(array $ledger): array
    {
        return array(
            'id' => (int) ($ledger['id'] ?? 0),
            'code' => (string) ($ledger['account_code'] ?? ''),
            'name' => (string) ($ledger['account_name'] ?? ''),
            'type' => (string) ($ledger['account_type'] ?? ''),
        );
    }
}
