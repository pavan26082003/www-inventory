<?php

namespace App\Services\finance;

use App\Models\finance\FinanceAccountsPayableModel;
use App\Models\finance\FinanceAccountsReceivableModel;
use App\Models\finance\FinanceAssetsModel;
use App\Models\finance\FinanceBankingCashModel;
use App\Models\finance\FinanceCompanySetupModel;
use App\Models\finance\FinanceInventoryModel;
use App\Models\finance\FinancePayrollFinanceModel;
use App\Models\finance\FinanceTaxManagementModel;
use App\Models\finance\FinanceTaxStatutoryRuleModel;
use Config\Finance_Database;
use RuntimeException;

/**
 * Phase 2/3 standalone operations facade.
 * Wraps existing Finance models without touching ERP/HRMS/Procurement bridges.
 * PHP 7.4.33 compatible.
 */
class FinanceStandaloneOperationsService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceCompanySetupModel */
    protected $companySetup;

    /** @var FinanceAccountsPayableModel */
    protected $apModel;

    /** @var FinanceAccountsReceivableModel */
    protected $arModel;

    /** @var FinanceBankingCashModel */
    protected $bankModel;

    /** @var FinanceTaxManagementModel */
    protected $taxModel;

    /** @var FinanceTaxStatutoryRuleModel */
    protected $taxRules;

    /** @var FinanceAssetsModel */
    protected $assetsModel;

    /** @var FinancePayrollFinanceModel */
    protected $payrollModel;

    /** @var FinanceInventoryModel */
    protected $inventoryModel;

    /** @var FinanceBankReconciliationService */
    protected $reconService;

    /** @var FinanceStandaloneAccountingService */
    protected $accounting;

    /** @var FinanceStandaloneApWorkflowService */
    protected $apWorkflow;

    /** @var FinanceStandaloneArWorkflowService */
    protected $arWorkflow;

    /** @var array */
    protected $apTabs = array('payable', 'invoices', 'payments');

    /**
     * AP tabs adapted to hybrid module availability (PO only when Finance owns or mirrors).
     *
     * @param int $companyId
     * @return array
     */
    protected function apTabsForCompany($companyId)
    {
        $tabs = array('payable', 'invoices', 'payments');
        try {
            $caps = (new FinanceHybridCapabilityService())->resolve((int) $companyId);
            if (!empty($caps['show_po_tab'])) {
                $tabs[] = 'po';
            }
        } catch (\Throwable $e) {
            $tabs[] = 'po';
        }
        return $tabs;
    }

    /** @var array */
    protected $arTabs = array('receivable', 'invoices', 'receipts', 'so');

    /** @var array */
    protected $bankTabs = array('cash', 'bank', 'transfer', 'recon');

    /** @var array */
    protected $taxTabs = array('gstInput', 'gstOutput', 'filing', 'tdsTcs', 'payments', 'calendar');

    /** @var array */
    protected $assetTabs = array('register', 'depreciation', 'maintenance', 'transfers', 'disposal', 'revenue');

    /** @var array */
    protected $payrollTabs = array('salary', 'journal', 'disbursement', 'payslip', 'statutory');

    /** @var array */
    protected $inventoryTabs = array('valuation', 'movement', 'warehouse', 'costing', 'adjustment');

    public function __construct()
    {
        $this->db = Finance_Database::ci();
        $this->companySetup = new FinanceCompanySetupModel();
        $this->apModel = new FinanceAccountsPayableModel();
        $this->arModel = new FinanceAccountsReceivableModel();
        $this->bankModel = new FinanceBankingCashModel();
        $this->taxModel = new FinanceTaxManagementModel();
        $this->taxRules = new FinanceTaxStatutoryRuleModel();
        $this->assetsModel = new FinanceAssetsModel();
        $this->payrollModel = new FinancePayrollFinanceModel();
        $this->inventoryModel = new FinanceInventoryModel();
        $this->reconService = new FinanceBankReconciliationService($this->db);
        $this->accounting = new FinanceStandaloneAccountingService();
        $this->apWorkflow = new FinanceStandaloneApWorkflowService($this->db, $this->apModel);
        $this->arWorkflow = new FinanceStandaloneArWorkflowService($this->db, $this->arModel);
    }

    protected function tagManual(array $payload)
    {
        if (!isset($payload['source_type']) || trim((string) $payload['source_type']) === '') {
            $payload['source_type'] = 'manual';
        }
        if (!isset($payload['source_module']) || trim((string) $payload['source_module']) === '') {
            $payload['source_module'] = 'finance';
        }
        return $payload;
    }

    protected function assertTab($tab, array $allowed, $label)
    {
        $tab = strtolower(trim((string) $tab));
        $map = array();
        foreach ($allowed as $item) {
            $map[strtolower($item)] = $item;
        }
        if (!isset($map[$tab])) {
            throw new RuntimeException('Unsupported ' . $label . ' tab: ' . $tab);
        }
        return $map[$tab];
    }

    // --- Parties (6.4 Customers & Vendors) ---

    public function ensurePartyColumns()
    {
        if (!$this->db->tableExists('finance_parties')) {
            return;
        }

        $columns = array(
            'pan_no' => 'VARCHAR(40) NULL',
            'billing_address' => 'TEXT NULL',
            'payment_terms' => 'VARCHAR(120) NULL',
            'credit_days' => 'INT NOT NULL DEFAULT 0',
            'opening_balance' => 'DECIMAL(18,2) NOT NULL DEFAULT 0.00',
            'receivable_ledger_id' => 'INT UNSIGNED NULL',
            'payable_ledger_id' => 'INT UNSIGNED NULL',
            'source_type' => 'VARCHAR(40) NULL',
            'source_module' => 'VARCHAR(40) NULL',
            'factor_user_id' => 'INT UNSIGNED NULL',
            'factor_verified_at' => 'DATETIME NULL',
            'shipping_address' => 'TEXT NULL',
            'party_group' => 'VARCHAR(120) NULL',
            'extra_field_1' => 'VARCHAR(190) NULL',
            'extra_field_2' => 'VARCHAR(190) NULL',
            'extra_field_3' => 'VARCHAR(190) NULL',
            'extra_field_4' => 'VARCHAR(190) NULL',
            'loyalty_points' => 'DECIMAL(18,2) NOT NULL DEFAULT 0.00',
        );

        foreach ($columns as $name => $definition) {
            if ($this->db->fieldExists($name, 'finance_parties')) {
                continue;
            }
            try {
                $this->db->query('ALTER TABLE `finance_parties` ADD COLUMN `' . $name . '` ' . $definition);
            } catch (\Throwable $e) {
                log_message('error', 'finance_parties add column ' . $name . ' failed: ' . $e->getMessage());
            }
        }

        try {
            if (method_exists($this->db, 'resetDataCache')) {
                $this->db->resetDataCache();
            }
        } catch (\Throwable $e) {
            // ignore cache reset failures
        }
    }

    public function listParties($companyId, $branchId = 0, array $filters = array())
    {
        $companyId = (int) $companyId;
        $this->ensurePartyColumns();

        $rows = $this->companySetup->getRows($companyId, (int) $branchId, 'parties', $filters);
        $rows = isset($rows['rows']) ? $rows['rows'] : (is_array($rows) ? $rows : array());

        $type = strtolower(trim((string) ($filters['party_type'] ?? ($filters['type'] ?? ''))));
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $search = strtolower(trim((string) ($filters['search'] ?? '')));

        $enriched = array();
        foreach ($rows as $row) {
            $party = $this->normalizePartyRow($row);
            if ($type !== '' && $type !== 'all' && $party['party_type'] !== $type) {
                // "both" matches customer + vendor filters
                if (!($type === 'customer' && $party['party_type'] === 'both')
                    && !($type === 'vendor' && $party['party_type'] === 'both')) {
                    continue;
                }
            }
            if ($status !== '' && $status !== 'all' && $party['status'] !== $status) {
                continue;
            }
            if ($search !== '') {
                $hay = strtolower(
                    $party['party_code'] . ' ' . $party['party_name'] . ' ' . $party['gstin'] . ' ' .
                    $party['pan_no'] . ' ' . $party['email'] . ' ' . $party['phone'] . ' ' . $party['contact_name'] . ' ' .
                    (string) ($party['factor_user_id'] ?? '')
                );
                if (strpos($hay, $search) === false) {
                    continue;
                }
            }
            $party = $this->enrichPartyWithLedgerStats($companyId, $party);
            $enriched[] = $party;
        }

        return array(
            'rows' => $enriched,
            'summary' => array(
                'total' => count($enriched),
                'customers' => count(array_filter($enriched, function ($r) {
                    return in_array($r['party_type'], array('customer', 'both'), true);
                })),
                'vendors' => count(array_filter($enriched, function ($r) {
                    return in_array($r['party_type'], array('vendor', 'both'), true);
                })),
                'active' => count(array_filter($enriched, function ($r) {
                    return $r['status'] === 'active';
                })),
            ),
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function getParty($companyId, $id)
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $this->ensurePartyColumns();
        if ($id <= 0) {
            throw new RuntimeException('Party id is required.');
        }

        $row = $this->companySetup->findScopedRecord($companyId, 'parties', $id);
        if (empty($row)) {
            throw new RuntimeException('Party not found.');
        }

        $party = $this->enrichPartyWithLedgerStats($companyId, $this->normalizePartyRow($row));
        $party['transactions'] = $this->listPartyTransactions($companyId, $party);
        return array(
            'party' => $party,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function listPartyTransactions($companyId, array $party)
    {
        $companyId = (int) $companyId;
        $partyId = (int) ($party['id'] ?? 0);
        $name = trim((string) ($party['party_name'] ?? ''));
        if ($partyId <= 0 || !$this->db->tableExists('finance_vouchers')) {
            return array();
        }
        $builder = $this->db->table('finance_vouchers')->where('company_id', $companyId);
        $builder->groupStart();
        if ($this->db->fieldExists('party_id', 'finance_vouchers')) {
            $builder->where('party_id', $partyId);
        }
        if ($name !== '' && $this->db->fieldExists('party_name', 'finance_vouchers')) {
            $builder->orWhere('party_name', $name);
        }
        $builder->groupEnd();
        if ($this->db->fieldExists('deleted_at', 'finance_vouchers')) {
            $builder->where('deleted_at', null);
        }
        $builder->orderBy($this->db->fieldExists('voucher_date', 'finance_vouchers') ? 'voucher_date' : 'id', 'DESC');
        $rows = $builder->get(80)->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $amount = (float) ($row['amount'] ?? ($row['total_debit'] ?? 0));
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'type' => ucwords(str_replace('_', ' ', (string) ($row['voucher_type'] ?? ''))),
                'number' => (string) ($row['voucher_no'] ?? ''),
                'date' => (string) ($row['voucher_date'] ?? ''),
                'total' => round($amount, 2),
                'balance' => round((float) ($row['outstanding_amount'] ?? $amount), 2),
                'status' => (string) ($row['status'] ?? ''),
            );
        }
        return $out;
    }

    public function saveParty($companyId, array $payload, $userId = 0, $id = 0, array $options = array())
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $id = (int) $id;
        $this->ensurePartyColumns();
        $payload = $this->tagManual($payload);

        $partyType = strtolower(trim((string) ($payload['party_type'] ?? 'customer')));
        if (!in_array($partyType, array('customer', 'vendor', 'both'), true)) {
            throw new RuntimeException('party_type must be customer, vendor, or both.');
        }
        $payload['party_type'] = $partyType;

        $existing = $id > 0 ? $this->companySetup->findScopedRecord($companyId, 'parties', $id) : array();
        if (empty($options['skip_factor'])) {
            $payload = $this->applyPartyFactorGate($companyId, $payload, $id, $existing);
        }

        $name = trim((string) ($payload['party_name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('party_name is required.');
        }

        $code = trim((string) ($payload['party_code'] ?? ''));
        if ($code === '') {
            $code = $this->generatePartyCode($companyId, $partyType, $name);
            $payload['party_code'] = $code;
        }

        $gstin = strtoupper(preg_replace('/\s+/', '', (string) ($payload['gstin'] ?? '')));
        $pan = strtoupper(preg_replace('/\s+/', '', (string) ($payload['pan_no'] ?? ($payload['pan'] ?? ''))));
        if ($gstin !== '') {
            $payload['gstin'] = $gstin;
            $this->assertUniquePartyField($companyId, 'gstin', $gstin, $id, 'GSTIN');
            if (!$this->isValidGstin($gstin)) {
                throw new RuntimeException('GSTIN format is invalid.');
            }
        }
        if ($pan !== '') {
            $payload['pan_no'] = $pan;
            $this->assertUniquePartyField($companyId, 'pan_no', $pan, $id, 'PAN');
            if (!$this->isValidPan($pan)) {
                throw new RuntimeException('PAN format is invalid.');
            }
        }

        $this->assertUniquePartyField($companyId, 'party_code', $code, $id, 'Party code');

        if (isset($payload['credit_days'])) {
            $payload['credit_days'] = max(0, (int) $payload['credit_days']);
        }
        if (isset($payload['opening_balance'])) {
            $payload['opening_balance'] = round((float) $payload['opening_balance'], 2);
        } elseif (isset($payload['opening_debit']) || isset($payload['opening_credit'])) {
            $payload['opening_balance'] = round(
                (float) ($payload['opening_debit'] ?? 0) - (float) ($payload['opening_credit'] ?? 0),
                2
            );
        }

        $aliases = array(
            'address' => 'billing_address',
            'billing_address_line' => 'billing_address',
            'payment_term' => 'payment_terms',
            'credit_term_days' => 'credit_days',
            'ar_ledger_id' => 'receivable_ledger_id',
            'ap_ledger_id' => 'payable_ledger_id',
            'linked_receivable_ledger_id' => 'receivable_ledger_id',
            'linked_payable_ledger_id' => 'payable_ledger_id',
        );
        foreach ($aliases as $from => $to) {
            if (!isset($payload[$to]) && isset($payload[$from])) {
                $payload[$to] = $payload[$from];
            }
        }

        $createLedger = !isset($payload['create_ledger']) || !empty($payload['create_ledger']);
        $opening = isset($payload['opening_balance']) ? (float) $payload['opening_balance'] : null;

        $result = $this->companySetup->saveRecord($companyId, $userId, 'parties', $payload, $id);
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to save party.'));
        }

        $partyId = (int) ($result['id'] ?? $id);
        $party = $this->companySetup->findScopedRecord($companyId, 'parties', $partyId);
        if (empty($party)) {
            throw new RuntimeException('Party saved but could not be reloaded.');
        }

        if ($this->db->fieldExists('factor_user_id', 'finance_parties')) {
            $factorPatch = array('updated_at' => date('Y-m-d H:i:s'));
            if (isset($payload['factor_user_id'])) {
                $factorPatch['factor_user_id'] = ((int) $payload['factor_user_id']) > 0 ? (int) $payload['factor_user_id'] : null;
            }
            if ($this->db->fieldExists('factor_verified_at', 'finance_parties') && !empty($payload['factor_verified_at'])) {
                $factorPatch['factor_verified_at'] = (string) $payload['factor_verified_at'];
            }
            if (count($factorPatch) > 1) {
                $this->db->table('finance_parties')->where('id', $partyId)->where('company_id', $companyId)->update($factorPatch);
                $party = $this->companySetup->findScopedRecord($companyId, 'parties', $partyId) ?: $party;
            }
        }

        $party = $this->normalizePartyRow($party);
        $needsCustomerLedger = in_array($party['party_type'], array('customer', 'both'), true);
        $needsVendorLedger = in_array($party['party_type'], array('vendor', 'both'), true);

        $recvId = (int) ($payload['receivable_ledger_id'] ?? ($party['receivable_ledger_id'] ?? 0));
        $payId = (int) ($payload['payable_ledger_id'] ?? ($party['payable_ledger_id'] ?? 0));

        if ($createLedger && $needsCustomerLedger && $recvId <= 0) {
            $recvId = $this->ensurePartyControlLedger($companyId, $party, 'receivable', $userId, $opening);
        }
        if ($createLedger && $needsVendorLedger && $payId <= 0) {
            $payId = $this->ensurePartyControlLedger($companyId, $party, 'payable', $userId, $opening);
        }

        $update = array();
        if ($recvId > 0 && (int) ($party['receivable_ledger_id'] ?? 0) !== $recvId) {
            $update['receivable_ledger_id'] = $recvId;
        }
        if ($payId > 0 && (int) ($party['payable_ledger_id'] ?? 0) !== $payId) {
            $update['payable_ledger_id'] = $payId;
        }
        if ($opening !== null) {
            $update['opening_balance'] = round($opening, 2);
        }
        if (!empty($update)) {
            $update['updated_at'] = date('Y-m-d H:i:s');
            $this->db->table('finance_parties')->where('id', $partyId)->where('company_id', $companyId)->update($update);
            if ($opening !== null) {
                if ($recvId > 0 && $needsCustomerLedger) {
                    $this->setLedgerOpeningBalance($companyId, $recvId, $opening, $userId);
                }
                if ($payId > 0 && $needsVendorLedger && !$needsCustomerLedger) {
                    // vendor opening is typically credit; store as absolute on ledger opening_balance with credit side via save
                    $this->setLedgerOpeningBalance($companyId, $payId, $opening, $userId);
                } elseif ($payId > 0 && $needsVendorLedger && $needsCustomerLedger && $recvId <= 0) {
                    $this->setLedgerOpeningBalance($companyId, $payId, $opening, $userId);
                }
            }
        } elseif ($opening !== null) {
            if ($recvId > 0 && $needsCustomerLedger) {
                $this->setLedgerOpeningBalance($companyId, $recvId, $opening, $userId);
            } elseif ($payId > 0 && $needsVendorLedger) {
                $this->setLedgerOpeningBalance($companyId, $payId, $opening, $userId);
            }
        }

        $detail = $this->getParty($companyId, $partyId);
        $detail['success'] = true;
        $detail['message'] = empty($existing) ? 'Party created.' : 'Party updated.';
        $detail['id'] = $partyId;
        $detail['source_type'] = 'manual';
        $detail['source_module'] = 'finance';
        return $detail;
    }

    public function deleteParty($companyId, $id, $userId = 0)
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $this->ensurePartyColumns();
        if ($id <= 0) {
            throw new RuntimeException('Party id is required.');
        }

        $party = $this->companySetup->findScopedRecord($companyId, 'parties', $id);
        if (empty($party)) {
            throw new RuntimeException('Party not found.');
        }

        if ($this->partyHasTransactions($companyId, $party)) {
            throw new RuntimeException('Cannot delete party that has vouchers, AP, or AR transactions. Deactivate it instead.');
        }

        $result = $this->companySetup->deleteRecord($companyId, (int) $userId, 'parties', $id);
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to delete party.'));
        }
        $result['source_type'] = 'manual';
        $result['source_module'] = 'finance';
        return $result;
    }

    protected function normalizePartyRow(array $row)
    {
        $opening = (float) ($row['opening_balance'] ?? 0);
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'company_id' => (int) ($row['company_id'] ?? 0),
            'party_type' => strtolower((string) ($row['party_type'] ?? 'customer')),
            'party_code' => (string) ($row['party_code'] ?? ''),
            'party_name' => (string) ($row['party_name'] ?? ''),
            'gstin' => (string) ($row['gstin'] ?? ''),
            'pan_no' => (string) ($row['pan_no'] ?? ''),
            'contact_name' => (string) ($row['contact_name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'billing_address' => (string) ($row['billing_address'] ?? ''),
            'shipping_address' => (string) ($row['shipping_address'] ?? ''),
            'party_group' => (string) ($row['party_group'] ?? ''),
            'extra_field_1' => (string) ($row['extra_field_1'] ?? ''),
            'extra_field_2' => (string) ($row['extra_field_2'] ?? ''),
            'extra_field_3' => (string) ($row['extra_field_3'] ?? ''),
            'extra_field_4' => (string) ($row['extra_field_4'] ?? ''),
            'loyalty_points' => round((float) ($row['loyalty_points'] ?? 0), 2),
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'country' => (string) ($row['country'] ?? ''),
            'payment_terms' => (string) ($row['payment_terms'] ?? ''),
            'credit_days' => (int) ($row['credit_days'] ?? 0),
            'opening_balance' => round($opening, 2),
            'receivable_ledger_id' => (int) ($row['receivable_ledger_id'] ?? 0),
            'payable_ledger_id' => (int) ($row['payable_ledger_id'] ?? 0),
            'factor_user_id' => (int) ($row['factor_user_id'] ?? 0),
            'factor_verified_at' => (string) ($row['factor_verified_at'] ?? ''),
            'status' => strtolower((string) ($row['status'] ?? 'active')),
            'source_type' => (string) ($row['source_type'] ?? 'manual'),
            'source_module' => (string) ($row['source_module'] ?? 'finance'),
        );
    }

    /**
     * New parties must be linked to a verified eFactor user.
     * Existing parties keep their link unless Factor ID changes.
     *
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $existing
     * @return array<string,mixed>
     */
    protected function applyPartyFactorGate(int $companyId, array $payload, int $partyId, array $existing): array
    {
        $factorUserId = (int) ($payload['factor_user_id'] ?? $payload['efactor_user_id'] ?? 0);
        $existingFactorId = (int) ($existing['factor_user_id'] ?? 0);
        $isCreate = empty($existing['id']);

        if (!$isCreate && $factorUserId <= 0 && $existingFactorId > 0) {
            $payload['factor_user_id'] = $existingFactorId;
            if (!empty($existing['factor_verified_at'])) {
                $payload['factor_verified_at'] = $existing['factor_verified_at'];
            }
            return $payload;
        }

        if ($factorUserId <= 0) {
            // Legacy parties created before eFactor linking can still be updated.
            if (!$isCreate && $existingFactorId <= 0) {
                return $payload;
            }
            $urls = (new FinanceEfactorPartyService($this->db))->registerUrls((string) ($payload['party_type'] ?? 'customer'));
            $hint = 'Verify an eFactor user before saving this ' . (string) ($payload['party_type'] ?? 'party') . '.';
            if (!empty($urls['primary'])) {
                $hint .= ' If they are not registered, open: ' . $urls['primary'];
            }
            throw new RuntimeException($hint);
        }

        if (!$isCreate && $factorUserId === $existingFactorId && $existingFactorId > 0) {
            $payload['factor_user_id'] = $existingFactorId;
            if (!empty($existing['factor_verified_at']) && empty($payload['factor_verified_at'])) {
                $payload['factor_verified_at'] = $existing['factor_verified_at'];
            }
            return $payload;
        }

        $email = trim((string) ($payload['email'] ?? ''));
        $mobile = trim((string) ($payload['phone'] ?? $payload['mobile'] ?? ''));
        $partyType = (string) ($payload['party_type'] ?? 'customer');
        $verify = (new FinanceEfactorPartyService($this->db))->verifyPartyFactor(
            $companyId,
            $factorUserId,
            $email,
            $mobile,
            $partyType,
            $partyId
        );

        if (empty($verify['success']) || empty($verify['usable'])) {
            if (!empty($verify['needs_registration'])) {
                $primary = (string) (($verify['register_urls']['primary'] ?? ''));
                throw new RuntimeException(
                    (string) ($verify['message'] ?? 'eFactor user not found.')
                    . ($primary !== '' ? (' Register here: ' . $primary) : '')
                );
            }
            throw new RuntimeException((string) ($verify['message'] ?? 'eFactor verification failed.'));
        }

        $payload['factor_user_id'] = (int) ($verify['factor_user_id'] ?? $factorUserId);
        $payload['factor_verified_at'] = date('Y-m-d H:i:s');

        $suggested = is_array($verify['suggested'] ?? null) ? $verify['suggested'] : array();
        if (trim((string) ($payload['party_name'] ?? '')) === '' && !empty($suggested['party_name'])) {
            $payload['party_name'] = $suggested['party_name'];
        }
        if (trim((string) ($payload['contact_name'] ?? '')) === '' && !empty($suggested['contact_name'])) {
            $payload['contact_name'] = $suggested['contact_name'];
        }
        if (trim((string) ($payload['email'] ?? '')) === '' && !empty($suggested['email'])) {
            $payload['email'] = $suggested['email'];
        }
        if (trim((string) ($payload['phone'] ?? '')) === '' && !empty($suggested['phone'])) {
            $payload['phone'] = $suggested['phone'];
        }

        return $payload;
    }

    protected function enrichPartyWithLedgerStats($companyId, array $party)
    {
        $recvBalance = null;
        $payBalance = null;
        $txn = 0;

        if (!empty($party['receivable_ledger_id'])) {
            $snap = $this->loadLedgerSnapshot($companyId, (int) $party['receivable_ledger_id']);
            if (!empty($snap)) {
                $recvBalance = (float) ($snap['current_balance'] ?? ($snap['opening_balance'] ?? 0));
                $txn += (int) ($snap['transaction_count'] ?? 0);
                $party['receivable_ledger_code'] = (string) ($snap['account_code'] ?? '');
                $party['receivable_ledger_name'] = (string) ($snap['account_name'] ?? '');
            }
        }
        if (!empty($party['payable_ledger_id'])) {
            $snap = $this->loadLedgerSnapshot($companyId, (int) $party['payable_ledger_id']);
            if (!empty($snap)) {
                $payBalance = (float) ($snap['current_balance'] ?? ($snap['opening_balance'] ?? 0));
                $txn += (int) ($snap['transaction_count'] ?? 0);
                $party['payable_ledger_code'] = (string) ($snap['account_code'] ?? '');
                $party['payable_ledger_name'] = (string) ($snap['account_name'] ?? '');
            }
        }

        $party['receivable_balance'] = $recvBalance;
        $party['payable_balance'] = $payBalance;
        $party['current_balance'] = $recvBalance !== null ? $recvBalance : ($payBalance !== null ? $payBalance : (float) $party['opening_balance']);
        $party['transaction_count'] = $txn;
        return $party;
    }

    protected function loadLedgerSnapshot($companyId, $ledgerId)
    {
        $companyId = (int) $companyId;
        $ledgerId = (int) $ledgerId;
        if ($ledgerId <= 0 || !$this->db->tableExists('finance_gl_accounts')) {
            return array();
        }

        $builder = $this->db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('id', $ledgerId);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
            $builder->where('deleted_at', null);
        }
        $row = $builder->get()->getRowArray();
        if (!is_array($row) || empty($row)) {
            return array();
        }

        $opening = (float) ($row['opening_balance'] ?? 0);
        $txnCount = 0;
        $periodDebit = 0.0;
        $periodCredit = 0.0;
        if ($this->db->tableExists('finance_gl_ledger_entries')) {
            $agg = $this->db->table('finance_gl_ledger_entries')
                ->select('COUNT(*) AS txn_count, COALESCE(SUM(debit),0) AS debit_sum, COALESCE(SUM(credit),0) AS credit_sum', false)
                ->where('company_id', $companyId)
                ->where('account_id', $ledgerId);
            if ($this->db->fieldExists('deleted_at', 'finance_gl_ledger_entries')) {
                $agg->where('deleted_at', null);
            }
            $sum = $agg->get()->getRowArray();
            $txnCount = (int) ($sum['txn_count'] ?? 0);
            $periodDebit = (float) ($sum['debit_sum'] ?? 0);
            $periodCredit = (float) ($sum['credit_sum'] ?? 0);
        }

        $type = strtolower((string) ($row['account_type'] ?? ''));
        $isCreditNative = in_array($type, array('liability', 'equity', 'income'), true);
        $current = $isCreditNative
            ? ($opening + $periodCredit - $periodDebit)
            : ($opening + $periodDebit - $periodCredit);

        return array(
            'id' => $ledgerId,
            'account_code' => (string) ($row['account_code'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'opening_balance' => round($opening, 2),
            'current_balance' => round($current, 2),
            'transaction_count' => $txnCount,
        );
    }

    protected function generatePartyCode($companyId, $partyType, $name)
    {
        $prefix = $partyType === 'vendor' ? 'VEN' : ($partyType === 'both' ? 'PAR' : 'CUS');
        $base = strtoupper(preg_replace('/[^A-Z0-9]+/', '', substr(preg_replace('/[^a-zA-Z0-9]+/', '', $name), 0, 6)));
        if ($base === '') {
            $base = 'PARTY';
        }
        $code = $prefix . '-' . $base;
        $i = 1;
        while ($this->partyCodeExists($companyId, $code, 0)) {
            $i++;
            $code = $prefix . '-' . $base . $i;
            if ($i > 9999) {
                $code = $prefix . '-' . date('YmdHis');
                break;
            }
        }
        return $code;
    }

    protected function partyCodeExists($companyId, $code, $excludeId)
    {
        $builder = $this->db->table('finance_parties')
            ->where('company_id', (int) $companyId)
            ->where('party_code', $code);
        if ($excludeId > 0) {
            $builder->where('id !=', (int) $excludeId);
        }
        return (int) $builder->countAllResults() > 0;
    }

    protected function assertUniquePartyField($companyId, $field, $value, $excludeId, $label)
    {
        if (!$this->db->fieldExists($field, 'finance_parties')) {
            return;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return;
        }
        $builder = $this->db->table('finance_parties')
            ->where('company_id', (int) $companyId)
            ->where($field, $value)
            ->where('status !=', 'inactive');
        if ($excludeId > 0) {
            $builder->where('id !=', (int) $excludeId);
        }
        if ((int) $builder->countAllResults() > 0) {
            throw new RuntimeException('Duplicate ' . $label . ' is not allowed for this company.');
        }
    }

    protected function isValidGstin($gstin)
    {
        return (bool) preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gstin);
    }

    protected function isValidPan($pan)
    {
        return (bool) preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan);
    }

    protected function ensurePartyControlLedger($companyId, array $party, $kind, $userId, $opening = null)
    {
        $kind = $kind === 'payable' ? 'payable' : 'receivable';
        $parent = $kind === 'payable' ? 'Accounts Payable' : 'Accounts Receivable';
        $role = $kind === 'payable' ? 'vendor' : 'customer';
        $accountType = $kind === 'payable' ? 'liability' : 'asset';
        $label = trim((string) ($party['party_name'] ?? 'Party'));
        $suffix = $kind === 'payable' ? ' (AP)' : ' (AR)';

        $payload = array(
            'Account Name' => $label . $suffix,
            'account_name' => $label . $suffix,
            'Parent Account' => $parent,
            'parent_account' => $parent,
            'Account Type' => $accountType,
            'account_type' => $accountType,
            'ledger_role' => $role,
            'posting_allowed' => 1,
            'Status' => 'active',
            'status' => 'active',
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
        if ($opening !== null) {
            if ($kind === 'receivable') {
                $payload['opening_debit'] = abs((float) $opening);
                $payload['opening_credit'] = 0;
                $payload['opening_balance'] = abs((float) $opening);
            } else {
                $payload['opening_debit'] = 0;
                $payload['opening_credit'] = abs((float) $opening);
                $payload['opening_balance'] = abs((float) $opening);
            }
        }

        $created = $this->accounting->saveLedger($companyId, $payload, $userId);
        return (int) ($created['row']['id'] ?? ($created['id'] ?? 0));
    }

    protected function partyHasTransactions($companyId, array $party)
    {
        $companyId = (int) $companyId;
        $partyId = (int) ($party['id'] ?? 0);

        $checks = array(
            array('table' => 'finance_ap_bills', 'columns' => array('vendor_id')),
            array('table' => 'finance_ap_invoices', 'columns' => array('vendor_id')),
            array('table' => 'finance_ap_payments', 'columns' => array('vendor_id')),
            array('table' => 'finance_ar_invoices', 'columns' => array('customer_id')),
            array('table' => 'finance_ar_receipts', 'columns' => array('customer_id')),
            array('table' => 'finance_ar_receivables', 'columns' => array('customer_id')),
        );

        foreach ($checks as $check) {
            if (!$this->db->tableExists($check['table'])) {
                continue;
            }
            foreach ($check['columns'] as $col) {
                if (!$this->db->fieldExists($col, $check['table'])) {
                    continue;
                }
                $count = (int) $this->db->table($check['table'])
                    ->where('company_id', $companyId)
                    ->where($col, $partyId)
                    ->countAllResults();
                if ($count > 0) {
                    return true;
                }
            }
        }

        foreach (array('receivable_ledger_id', 'payable_ledger_id') as $ledgerKey) {
            $ledgerId = (int) ($party[$ledgerKey] ?? 0);
            if ($ledgerId <= 0 || !$this->db->tableExists('finance_gl_ledger_entries')) {
                continue;
            }
            $count = (int) $this->db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->where('account_id', $ledgerId)
                ->where('deleted_at', null)
                ->countAllResults();
            if ($count > 0) {
                return true;
            }
        }

        return false;
    }

    // --- AP ---

    public function listAp($companyId, $tab, array $filters = array())
    {
        $tab = $this->assertTab($tab, $this->apTabsForCompany($companyId), 'AP');
        $filters['tab'] = $tab;
        $data = $this->apModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        return $data;
    }

    public function saveAp($companyId, $tab, array $payload, $userId = 0)
    {
        $tab = $this->assertTab($tab, $this->apTabsForCompany($companyId), 'AP');
        $payload = $this->tagManual($payload);
        if ($tab === 'invoices') {
            $saved = $this->apWorkflow->saveVendorBill((int) $companyId, $payload, (int) $userId);
            return array(
                'success' => true,
                'message' => (string) ($saved['message'] ?? 'Vendor bill saved.'),
                'row' => isset($saved['row']) ? $saved['row'] : (isset($saved['bill']) ? $saved['bill'] : array()),
                'bill' => isset($saved['bill']) ? $saved['bill'] : array(),
                'requires_procurement' => false,
                'source_type' => 'manual',
                'source_module' => 'finance',
            );
        }
        if ($tab === 'payments') {
            // Keep simple register save for UI; dedicated payment+post uses createVendorPayment.
            return $this->apModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
        }
        return $this->apModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
    }

    public function saveVendorBill($companyId, array $payload, $userId = 0)
    {
        return $this->apWorkflow->saveVendorBill((int) $companyId, $this->tagManual($payload), (int) $userId);
    }

    public function getVendorBill($companyId, $id)
    {
        return $this->apWorkflow->getVendorBill((int) $companyId, (int) $id);
    }

    public function listVendorBills($companyId, array $filters = array())
    {
        return $this->apWorkflow->listVendorBills((int) $companyId, $filters);
    }

    public function validateVendorBill($companyId, $id)
    {
        return $this->apWorkflow->validateVendorBill((int) $companyId, (int) $id);
    }

    public function approveAndPostVendorBill($companyId, $id, $userId = 0, $postImmediately = true)
    {
        return $this->apWorkflow->approveAndPostVendorBill((int) $companyId, (int) $id, (int) $userId, (bool) $postImmediately);
    }

    public function createVendorPayment($companyId, array $payload, $userId = 0, $postImmediately = false)
    {
        return $this->apWorkflow->createVendorPayment((int) $companyId, $this->tagManual($payload), (int) $userId, (bool) $postImmediately);
    }

    public function adjustVendorBill($companyId, $id, array $payload, $userId = 0)
    {
        return $this->apWorkflow->adjustVendorBill((int) $companyId, (int) $id, $payload, (int) $userId);
    }

    public function vendorOutstanding($companyId, array $filters = array())
    {
        return $this->apWorkflow->vendorOutstanding((int) $companyId, $filters);
    }

    public function apPaymentHistory($companyId, array $filters = array())
    {
        return $this->apWorkflow->paymentHistory((int) $companyId, $filters);
    }

    // --- AR ---

    public function listAr($companyId, $tab, array $filters = array())
    {
        $tab = $this->assertTab($tab, $this->arTabs, 'AR');
        $filters['tab'] = $tab;
        $data = $this->arModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        return $data;
    }

    public function saveAr($companyId, $tab, array $payload, $userId = 0)
    {
        $tab = $this->assertTab($tab, $this->arTabs, 'AR');
        $payload = $this->tagManual($payload);
        if ($tab === 'invoices') {
            $saved = $this->arWorkflow->saveCustomerInvoice((int) $companyId, $payload, (int) $userId);
            return array(
                'success' => true,
                'message' => (string) ($saved['message'] ?? 'Customer invoice saved.'),
                'row' => isset($saved['row']) ? $saved['row'] : (isset($saved['invoice']) ? $saved['invoice'] : array()),
                'invoice' => isset($saved['invoice']) ? $saved['invoice'] : array(),
                'requires_sales_order' => false,
                'source_type' => 'manual',
                'source_module' => 'finance',
            );
        }
        if ($tab === 'receipts') {
            // Keep simple register save for UI; dedicated receipt+post uses createCustomerReceipt.
            return $this->arModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
        }
        return $this->arModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
    }

    public function saveCustomerInvoice($companyId, array $payload, $userId = 0)
    {
        return $this->arWorkflow->saveCustomerInvoice((int) $companyId, $this->tagManual($payload), (int) $userId);
    }

    public function getCustomerInvoice($companyId, $id)
    {
        return $this->arWorkflow->getCustomerInvoice((int) $companyId, (int) $id);
    }

    public function listCustomerInvoices($companyId, array $filters = array())
    {
        return $this->arWorkflow->listCustomerInvoices((int) $companyId, $filters);
    }

    public function validateCustomerInvoice($companyId, $id)
    {
        return $this->arWorkflow->validateCustomerInvoice((int) $companyId, (int) $id);
    }

    public function approveAndPostCustomerInvoice($companyId, $id, $userId = 0, $postImmediately = true)
    {
        return $this->arWorkflow->approveAndPostCustomerInvoice((int) $companyId, (int) $id, (int) $userId, (bool) $postImmediately);
    }

    public function createCustomerReceipt($companyId, array $payload, $userId = 0, $postImmediately = true)
    {
        return $this->arWorkflow->createCustomerReceipt((int) $companyId, $this->tagManual($payload), (int) $userId, (bool) $postImmediately);
    }

    public function adjustCustomerInvoice($companyId, $id, array $payload, $userId = 0)
    {
        return $this->arWorkflow->adjustCustomerInvoice((int) $companyId, (int) $id, $payload, (int) $userId);
    }

    public function customerOutstanding($companyId, array $filters = array())
    {
        return $this->arWorkflow->customerOutstanding((int) $companyId, $filters);
    }

    public function arReceiptHistory($companyId, array $filters = array())
    {
        return $this->arWorkflow->paymentHistory((int) $companyId, $filters);
    }

    // --- Banking ---

    public function listBanking($companyId, $tab, array $filters = array())
    {
        $tab = $this->assertTab($tab, $this->bankTabs, 'banking');
        $filters['tab'] = $tab;
        $data = $this->bankModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        return $data;
    }

    public function saveBanking($companyId, $tab, array $payload, $userId = 0)
    {
        $tab = $this->assertTab($tab, $this->bankTabs, 'banking');
        $payload = $this->tagManual($payload);
        return $this->bankModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
    }

    public function listBankCashAccounts($companyId, array $filters = array())
    {
        return $this->accounting->listBankCashAccounts((int) $companyId, $filters);
    }

    public function getBankCashAccount($companyId, $id)
    {
        return $this->accounting->getBankCashAccount((int) $companyId, (int) $id);
    }

    public function saveBankCashAccount($companyId, array $payload, $userId = 0, $id = 0)
    {
        $payload = $this->tagManual($payload);
        return $this->accounting->saveBankCashAccount((int) $companyId, $payload, (int) $userId, (int) $id);
    }

    public function deleteBankCashAccount($companyId, $id, $userId = 0)
    {
        return $this->accounting->deleteBankCashAccount((int) $companyId, (int) $id, (int) $userId);
    }

    public function matchBankImport($companyId, $importId)
    {
        return $this->reconService->autoMatchImport((int) $companyId, (int) $importId);
    }

    public function manualBankMatch($companyId, $statementLineId, $ledgerEntryId, $userId = 0)
    {
        return $this->reconService->manualMatch((int) $companyId, (int) $statementLineId, (int) $ledgerEntryId, (int) $userId);
    }

    public function finalizeBankRecon($companyId, $reconId, $userId = 0)
    {
        return $this->reconService->finalizeReconciliation((int) $companyId, (int) $reconId, (int) $userId);
    }

    public function bankUnreconciledReport($companyId, array $filters = array())
    {
        return $this->reconService->getUnreconciledReport((int) $companyId, $filters);
    }

    // --- Tax ---

    public function listTaxRegister($companyId, $tab, array $filters = array())
    {
        $tab = $this->assertTab($tab, $this->taxTabs, 'tax');
        $filters['tab'] = $tab;
        $data = $this->taxModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        return $data;
    }

    public function saveTaxRegister($companyId, $tab, array $payload, $userId = 0)
    {
        $tab = $this->assertTab($tab, $this->taxTabs, 'tax');
        $payload = $this->tagManual($payload);
        return $this->taxModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
    }

    public function listTaxRules($companyId, array $filters = array())
    {
        $this->taxRules->ensureInstalled((int) $companyId, null);
        return array(
            'rows' => $this->taxRules->getRules((int) $companyId, $filters),
            'meta' => $this->taxRules->getData((int) $companyId),
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function getTaxRule($companyId, $id)
    {
        $this->taxRules->ensureInstalled((int) $companyId, null);
        $rule = $this->taxRules->getRule((int) $companyId, (int) $id);
        if (empty($rule)) {
            throw new RuntimeException('Tax/statutory rule not found.');
        }
        return $rule;
    }

    public function saveTaxRule($companyId, array $payload, $userId = 0, $branchId = null)
    {
        $this->taxRules->ensureInstalled((int) $companyId, $userId > 0 ? $userId : null);
        $payload = $this->tagManual($payload);
        return $this->taxRules->saveRule((int) $companyId, $payload, $userId > 0 ? $userId : null, $branchId);
    }

    public function deleteTaxRule($companyId, $id, $userId = 0)
    {
        $this->taxRules->ensureInstalled((int) $companyId, $userId > 0 ? $userId : null);
        $this->taxRules->deactivateRule((int) $companyId, (int) $id, $userId > 0 ? $userId : null);
        return array('id' => (int) $id, 'status' => 'inactive');
    }

    public function previewTaxRule($companyId, array $payload)
    {
        $this->taxRules->ensureInstalled((int) $companyId, null);
        return $this->taxRules->calculatePreview((int) $companyId, $payload);
    }

    // --- Opening balances ---

    public function setLedgerOpeningBalance($companyId, $ledgerId, $amount, $userId = 0)
    {
        $ledgerId = (int) $ledgerId;
        if ($ledgerId <= 0) {
            throw new RuntimeException('ledger_id is required.');
        }

        $existing = array();
        if ($this->db->tableExists('finance_gl_accounts')) {
            $existing = $this->db->table('finance_gl_accounts')
                ->where('company_id', (int) $companyId)
                ->where('id', $ledgerId)
                ->get()
                ->getRowArray();
            if (!is_array($existing) || empty($existing)) {
                throw new RuntimeException('Ledger not found for opening balance update.');
            }
        }

        $payload = array(
            'id' => $ledgerId,
            'Account Code' => (string) ($existing['account_code'] ?? ''),
            'Account Name' => (string) ($existing['account_name'] ?? ''),
            'Parent Account' => (string) ($existing['parent_account'] ?? ''),
            'group_id' => (int) ($existing['group_id'] ?? 0),
            'Account Type' => (string) ($existing['account_type'] ?? ''),
            'Status' => (string) ($existing['status'] ?? 'active'),
            'opening_balance' => round((float) $amount, 2),
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
        if ($this->db->fieldExists('ledger_role', 'finance_gl_accounts')) {
            $payload['ledger_role'] = (string) ($existing['ledger_role'] ?? 'general');
        }
        if ($this->db->fieldExists('posting_allowed', 'finance_gl_accounts')) {
            $payload['posting_allowed'] = (int) ($existing['posting_allowed'] ?? 1);
        }

        $saved = $this->accounting->saveLedger((int) $companyId, $payload, (int) $userId);

        $openingVoucher = null;
        $amount = round((float) $amount, 2);
        if (abs($amount) >= 0.01) {
            try {
                $openingVoucher = $this->createAuditableOpeningForLedger((int) $companyId, $ledgerId, $amount, (int) $userId, $existing);
            } catch (\Throwable $e) {
                $openingVoucher = array('skipped' => true, 'message' => $e->getMessage());
            }
        }

        if (is_array($saved)) {
            $saved['opening_voucher'] = $openingVoucher;
        }
        return $saved;
    }

    /**
     * Create balanced opening voucher (ledger ↔ Opening Balance Equity) for audit trail.
     */
    protected function createAuditableOpeningForLedger($companyId, $ledgerId, $amount, $userId, array $ledger)
    {
        $equity = $this->db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->groupStart()
                ->where('account_name', 'Opening Balance Equity')
                ->orWhere('account_code', 'OB-EQUITY')
                ->orWhere('account_name', 'Retained Earnings')
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if (!$equity) {
            $created = $this->accounting->saveLedger($companyId, array(
                'Account Name' => 'Opening Balance Equity',
                'account_name' => 'Opening Balance Equity',
                'Account Code' => 'OB-EQUITY',
                'Parent Account' => 'Capital Account',
                'Account Type' => 'equity',
                'Status' => 'active',
                'opening_balance' => 0,
            ), $userId);
            $eqId = (int) ($created['row']['id'] ?? ($created['id'] ?? 0));
            $equity = $this->db->table('finance_gl_accounts')->where('id', $eqId)->get()->getRowArray();
        }

        if (!$equity || (int) ($equity['id'] ?? 0) === (int) $ledgerId) {
            throw new RuntimeException('Opening Balance Equity ledger unavailable.');
        }

        $type = strtolower((string) ($ledger['account_type'] ?? 'asset'));
        $abs = abs((float) $amount);
        $ledgerDebit = 0.0;
        $ledgerCredit = 0.0;
        if (in_array($type, array('liability', 'equity', 'income'), true)) {
            // Credit-native: positive opening → credit ledger
            if ($amount >= 0) {
                $ledgerCredit = $abs;
            } else {
                $ledgerDebit = $abs;
            }
        } else {
            if ($amount >= 0) {
                $ledgerDebit = $abs;
            } else {
                $ledgerCredit = $abs;
            }
        }

        $lines = array(
            array(
                'account_id' => (int) $ledgerId,
                'account_name' => (string) ($ledger['account_name'] ?? ''),
                'debit' => $ledgerDebit,
                'credit' => $ledgerCredit,
                'description' => 'Opening balance',
            ),
            array(
                'account_id' => (int) $equity['id'],
                'account_name' => (string) ($equity['account_name'] ?? ''),
                'debit' => $ledgerCredit,
                'credit' => $ledgerDebit,
                'description' => 'Opening balance contra',
            ),
        );

        $voucher = $this->createOpeningVoucher($companyId, array(
            'voucher_date' => date('Y-m-d'),
            'narration' => 'Auditable opening balance for ' . (string) ($ledger['account_name'] ?? $ledgerId),
            'status' => 'draft',
            'lines' => $lines,
        ), $userId);

        if (!empty($voucher['id'])) {
            try {
                $voucher = $this->accounting->postVoucher($companyId, (int) $voucher['id'], $userId);
            } catch (\Throwable $e) {
                $voucher['post_error'] = $e->getMessage();
            }
        }

        return $voucher;
    }

    public function createOpeningVoucher($companyId, array $payload, $userId = 0)
    {
        $payload['voucher_type'] = 'opening';
        $payload['source_type'] = 'manual';
        $payload['source_module'] = 'finance';
        return $this->accounting->createManualVoucher((int) $companyId, $payload, (int) $userId);
    }

    /**
     * Opening-balance worksheet: COA ledgers with current opening_balance values.
     */
    public function getOpeningBalanceWorksheet($companyId)
    {
        $coa = $this->accounting->getChartOfAccounts((int) $companyId);
        $ledgers = isset($coa['ledgers']) && is_array($coa['ledgers']) ? $coa['ledgers'] : array();
        $rows = array();
        $debitTotal = 0.0;
        $creditTotal = 0.0;

        foreach ($ledgers as $ledger) {
            $opening = round((float) ($ledger['opening_balance'] ?? 0), 2);
            $nature = strtolower((string) ($ledger['nature'] ?? ($ledger['account_type'] ?? '')));
            $isCreditNative = in_array($nature, array('liability', 'equity', 'income', 'credit'), true);
            if ($opening >= 0 && !$isCreditNative) {
                $debitTotal += abs($opening);
            } elseif ($opening < 0 && !$isCreditNative) {
                $creditTotal += abs($opening);
            } elseif ($opening >= 0 && $isCreditNative) {
                $creditTotal += abs($opening);
            } else {
                $debitTotal += abs($opening);
            }

            $rows[] = array(
                'id' => (int) ($ledger['id'] ?? 0),
                'account_code' => (string) ($ledger['account_code'] ?? ($ledger['code'] ?? '')),
                'account_name' => (string) ($ledger['account_name'] ?? ($ledger['name'] ?? '')),
                'group_name' => (string) ($ledger['group_name'] ?? ''),
                'nature' => $nature,
                'opening_balance' => $opening,
            );
        }

        return array(
            'rows' => $rows,
            'summary' => array(
                'ledger_count' => count($rows),
                'debit_total' => round($debitTotal, 2),
                'credit_total' => round($creditTotal, 2),
                'balanced' => abs($debitTotal - $creditTotal) < 0.01,
            ),
            'active_fiscal_year' => $this->getActiveFinancialYear((int) $companyId),
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    /**
     * Bulk update opening balances: payload.lines = [{id|ledger_id, opening_balance}, ...]
     */
    public function saveOpeningBalancesBulk($companyId, array $payload, $userId = 0)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $lines = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array();
        if (empty($lines)) {
            throw new RuntimeException('lines[] with ledger id and opening_balance are required.');
        }

        $updated = array();
        foreach ($lines as $line) {
            $ledgerId = (int) ($line['id'] ?? ($line['ledger_id'] ?? ($line['account_id'] ?? 0)));
            if ($ledgerId <= 0) {
                continue;
            }
            $amount = isset($line['opening_balance']) ? $line['opening_balance'] : ($line['amount'] ?? 0);
            $updated[] = $this->setLedgerOpeningBalance($companyId, $ledgerId, $amount, $userId);
        }

        return array(
            'updated_count' => count($updated),
            'updated' => $updated,
            'worksheet' => $this->getOpeningBalanceWorksheet($companyId),
        );
    }

    // --- Inventory (manual finance valuation) ---

    public function listInventory($companyId, $tab, array $filters = array())
    {
        $tab = $this->assertTab($tab, $this->inventoryTabs, 'inventory');
        $filters['tab'] = $tab;
        $data = $this->inventoryModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        return $data;
    }

    public function saveInventory($companyId, $tab, array $payload, $userId = 0)
    {
        $tab = $this->assertTab($tab, $this->inventoryTabs, 'inventory');
        $payload = $this->tagManual($payload);
        return $this->inventoryModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
    }

    // --- Assets ---

    public function listAssets($companyId, $tab, array $filters = array())
    {
        $tab = $this->assertTab($tab, $this->assetTabs, 'assets');
        $filters['tab'] = $tab;
        $data = $this->assetsModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        return $data;
    }

    public function saveAsset($companyId, $tab, array $payload, $userId = 0)
    {
        $tab = $this->assertTab($tab, $this->assetTabs, 'assets');
        $payload = $this->tagManual($payload);
        return $this->assetsModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
    }

    public function runAssetDepreciation($companyId, $userId = 0, $periodEnd = '')
    {
        $scheduler = new FinanceAssetDepreciationSchedulerService($this->db);
        return $scheduler->runMonthly((int) $companyId, (int) $userId, (string) $periodEnd);
    }

    // --- Payroll (manual only) ---

    public function listPayrollManual($companyId, $tab, array $filters = array())
    {
        $tab = $this->assertTab($tab, $this->payrollTabs, 'payroll');
        $filters['tab'] = $tab;
        $data = $this->payrollModel->getPageData((int) $companyId, $filters);
        $data['source_type'] = 'manual';
        $data['source_module'] = 'finance';
        return $data;
    }

    public function savePayrollManual($companyId, $tab, array $payload, $userId = 0)
    {
        $tab = $this->assertTab($tab, $this->payrollTabs, 'payroll');
        $payload = $this->tagManual($payload);
        return $this->payrollModel->saveRecord((int) $companyId, (int) $userId, $tab, $payload);
    }

    // --- Reports ---

    public function getOperationalReport($companyId, $reportKey, array $filters = array())
    {
        $companyId = (int) $companyId;
        $reportKey = strtolower(trim((string) $reportKey));

        if ($reportKey === 'ap-aging' || $reportKey === 'ap_aging') {
            $data = $this->apModel->getPageData($companyId, array_merge($filters, array('tab' => 'payable')));
            return array(
                'report_type' => 'ap_aging',
                'title' => 'Accounts Payable Aging',
                'kpis' => isset($data['kpis']) ? $data['kpis'] : array(),
                'rows' => isset($data['rows']) ? $data['rows'] : array(),
                'analytics' => isset($data['analytics']) ? $data['analytics'] : array(),
            );
        }

        if ($reportKey === 'ar-aging' || $reportKey === 'ar_aging') {
            $data = $this->arModel->getPageData($companyId, array_merge($filters, array('tab' => 'receivable')));
            return array(
                'report_type' => 'ar_aging',
                'title' => 'Accounts Receivable Aging',
                'kpis' => isset($data['kpis']) ? $data['kpis'] : array(),
                'rows' => isset($data['rows']) ? $data['rows'] : array(),
                'analytics' => isset($data['analytics']) ? $data['analytics'] : array(),
            );
        }

        if ($reportKey === 'bank-unreconciled' || $reportKey === 'bank_unreconciled') {
            return array(
                'report_type' => 'bank_unreconciled',
                'title' => 'Bank Unreconciled Items',
                'data' => $this->bankUnreconciledReport($companyId, $filters),
            );
        }

        if ($reportKey === 'cash-flow' || $reportKey === 'cash_flow') {
            return $this->buildCashFlowReport($companyId, $filters);
        }

        if ($reportKey === 'vendor-outstanding' || $reportKey === 'customer-outstanding') {
            $isVendor = $reportKey === 'vendor-outstanding';
            $data = $isVendor
                ? $this->apModel->getPageData($companyId, array_merge($filters, array('tab' => 'payable')))
                : $this->arModel->getPageData($companyId, array_merge($filters, array('tab' => 'receivable')));
            return array(
                'report_type' => $reportKey,
                'title' => $isVendor ? 'Vendor Outstanding' : 'Customer Outstanding',
                'rows' => isset($data['rows']) ? $data['rows'] : array(),
                'kpis' => isset($data['kpis']) ? $data['kpis'] : array(),
            );
        }

        if ($reportKey === 'gst-summary' || $reportKey === 'gst_summary') {
            $input = $this->taxModel->getPageData($companyId, array_merge($filters, array('tab' => 'gstInput')));
            $output = $this->taxModel->getPageData($companyId, array_merge($filters, array('tab' => 'gstOutput')));
            return array(
                'report_type' => 'gst_summary',
                'title' => 'GST Summary',
                'input' => array(
                    'kpis' => isset($input['kpis']) ? $input['kpis'] : array(),
                    'rows' => isset($input['rows']) ? $input['rows'] : array(),
                ),
                'output' => array(
                    'kpis' => isset($output['kpis']) ? $output['kpis'] : array(),
                    'rows' => isset($output['rows']) ? $output['rows'] : array(),
                ),
            );
        }

        if ($reportKey === 'day-book' || $reportKey === 'day_book') {
            return $this->buildDayBookReport($companyId, $filters);
        }

        if ($reportKey === 'journal-register' || $reportKey === 'journal_register') {
            return $this->buildJournalRegisterReport($companyId, $filters);
        }

        // Fall back to Phase 1 report keys
        return $this->accounting->getReport($companyId, $reportKey, $filters);
    }

    protected function buildDayBookReport($companyId, array $filters)
    {
        $from = trim((string) ($filters['from_date'] ?? ($filters['date_from'] ?? date('Y-m-d'))));
        $to = trim((string) ($filters['to_date'] ?? ($filters['date_to'] ?? $from)));
        $rows = array();
        if ($this->db->tableExists('finance_vouchers')) {
            $rows = $this->db->table('finance_vouchers')
                ->where('company_id', (int) $companyId)
                ->where('voucher_date >=', $from)
                ->where('voucher_date <=', $to)
                ->orderBy('voucher_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->limit(2000)
                ->get()
                ->getResultArray();
        }
        return array(
            'report_type' => 'day_book',
            'title' => 'Day Book',
            'from_date' => $from,
            'to_date' => $to,
            'rows' => $rows,
        );
    }

    protected function buildJournalRegisterReport($companyId, array $filters)
    {
        $from = trim((string) ($filters['from_date'] ?? ($filters['date_from'] ?? '')));
        $to = trim((string) ($filters['to_date'] ?? ($filters['date_to'] ?? '')));
        $range = (new FinanceGlReportService($this->db))->getPeriodRange((int) $companyId);
        if ($from === '') {
            $from = $range['from'];
        }
        if ($to === '') {
            $to = $range['to'];
        }

        if (!$this->db->tableExists('finance_vouchers')) {
            return array(
                'report_type' => 'journal_register',
                'title' => 'Journal Register',
                'from_date' => $from,
                'to_date' => $to,
                'rows' => array(),
            );
        }

        $builder = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('voucher_date >=', $from)
            ->where('voucher_date <=', $to)
            ->orderBy('voucher_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->limit(2000);

        if ($this->db->fieldExists('voucher_type', 'finance_vouchers')) {
            $builder->groupStart()
                ->like('voucher_type', 'journal', 'both')
                ->orWhere('voucher_type', 'JV')
                ->orWhere('voucher_type', 'journal')
                ->groupEnd();
        }

        return array(
            'report_type' => 'journal_register',
            'title' => 'Journal Register',
            'from_date' => $from,
            'to_date' => $to,
            'rows' => $builder->get()->getResultArray(),
        );
    }

    protected function buildCashFlowReport($companyId, array $filters)
    {
        $from = trim((string) ($filters['from_date'] ?? ($filters['date_from'] ?? '')));
        $to = trim((string) ($filters['to_date'] ?? ($filters['date_to'] ?? '')));
        $range = (new FinanceGlReportService($this->db))->getPeriodRange((int) $companyId);
        if ($from === '') {
            $from = $range['from'];
        }
        if ($to === '') {
            $to = $range['to'];
        }

        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return array(
                'report_type' => 'cash_flow',
                'title' => 'Cash Flow (Live GL)',
                'from_date' => $from,
                'to_date' => $to,
                'rows' => array(),
                'summary' => array('inflow' => 0, 'outflow' => 0, 'net' => 0),
            );
        }

        $sql = "SELECT
            COALESCE(SUM(CASE WHEN (LOWER(COALESCE(le.account_code,'')) LIKE 'cash%' OR LOWER(COALESCE(le.account_code,'')) LIKE 'bank%' OR LOWER(COALESCE(le.account_name,'')) LIKE '%cash%' OR LOWER(COALESCE(le.account_name,'')) LIKE '%bank%') THEN le.debit ELSE 0 END), 0) AS inflow,
            COALESCE(SUM(CASE WHEN (LOWER(COALESCE(le.account_code,'')) LIKE 'cash%' OR LOWER(COALESCE(le.account_code,'')) LIKE 'bank%' OR LOWER(COALESCE(le.account_name,'')) LIKE '%cash%' OR LOWER(COALESCE(le.account_name,'')) LIKE '%bank%') THEN le.credit ELSE 0 END), 0) AS outflow
            FROM finance_gl_ledger_entries le
            WHERE le.company_id = ?
            AND le.ledger_date >= ?
            AND le.ledger_date <= ?";

        $row = $this->db->query($sql, array((int) $companyId, $from, $to))->getRowArray();
        $inflow = round((float) ($row['inflow'] ?? 0), 2);
        $outflow = round((float) ($row['outflow'] ?? 0), 2);

        return array(
            'report_type' => 'cash_flow',
            'title' => 'Cash Flow (Live GL · Cash/Bank)',
            'from_date' => $from,
            'to_date' => $to,
            'summary' => array(
                'inflow' => $inflow,
                'outflow' => $outflow,
                'net' => round($inflow - $outflow, 2),
            ),
            'rows' => array(
                array('section_name' => 'Operating', 'row_label' => 'Cash / Bank Inflows', 'amount_current' => $inflow),
                array('section_name' => 'Operating', 'row_label' => 'Cash / Bank Outflows', 'amount_current' => $outflow),
                array('section_name' => 'Summary', 'row_label' => 'Net Cash Movement', 'amount_current' => round($inflow - $outflow, 2)),
            ),
        );
    }

    // --- Active financial year ---

    public function markActiveFinancialYear($companyId, $fiscalYear, $userId = 0)
    {
        $companyId = (int) $companyId;
        $fiscalYear = urldecode(trim((string) $fiscalYear));
        $userId = (int) $userId;
        if ($fiscalYear === '') {
            throw new RuntimeException('fiscal_year is required.');
        }

        $this->ensureActiveYearTable();

        $periods = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->get()
            ->getResultArray();
        if (empty($periods)) {
            throw new RuntimeException('Financial year not found. Create it first.');
        }

        $startDate = null;
        $endDate = null;
        foreach ($periods as $period) {
            $pStart = (string) ($period['period_start'] ?? '');
            $pEnd = (string) ($period['period_end'] ?? '');
            if ($pStart !== '' && ($startDate === null || $pStart < $startDate)) {
                $startDate = $pStart;
            }
            if ($pEnd !== '' && ($endDate === null || $pEnd > $endDate)) {
                $endDate = $pEnd;
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('finance_active_financial_years')
            ->where('company_id', $companyId)
            ->delete();

        $this->db->table('finance_active_financial_years')->insert(array(
            'company_id' => $companyId,
            'fiscal_year' => $fiscalYear,
            'is_active' => 1,
            'activated_by' => $userId > 0 ? $userId : null,
            'activated_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        return array(
            'company_id' => $companyId,
            'fiscal_year' => $fiscalYear,
            'is_active' => true,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function getActiveFinancialYear($companyId)
    {
        $companyId = (int) $companyId;
        $this->ensureActiveYearTable();
        $row = $this->db->table('finance_active_financial_years')
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $fiscalYear = $row ? (string) ($row['fiscal_year'] ?? '') : null;
        $startDate = null;
        $endDate = null;
        if ($fiscalYear !== null && $fiscalYear !== '' && $this->db->tableExists('finance_fiscal_periods')) {
            $span = $this->db->table('finance_fiscal_periods')
                ->select('MIN(period_start) AS start_date, MAX(period_end) AS end_date', false)
                ->where('company_id', $companyId)
                ->where('fiscal_year', $fiscalYear)
                ->get()
                ->getRowArray();
            if ($span) {
                $startDate = isset($span['start_date']) ? (string) $span['start_date'] : null;
                $endDate = isset($span['end_date']) ? (string) $span['end_date'] : null;
            }
        }

        return array(
            'found' => !empty($row),
            'fiscal_year' => $fiscalYear,
            'is_active' => !empty($row),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'row' => $row,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    protected function ensureActiveYearTable()
    {
        if ($this->db->tableExists('finance_active_financial_years')) {
            return;
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS `finance_active_financial_years` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `company_id` INT NOT NULL,
            `fiscal_year` VARCHAR(20) NOT NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `activated_by` INT NULL,
            `activated_at` DATETIME NULL,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_fin_active_fy` (`company_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}
