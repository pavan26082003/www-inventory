<?php

namespace App\Models\finance;

use Config\Finance_Database;
use RuntimeException;

/**
 * FinanceTaxStatutoryRuleModel
 *
 * Stores configurable GST / TDS / PF / ESI / Professional Tax rules in finance_db.
 * PHP 7.4.33 compatible. No hardcoded statutory behavior in controllers/views.
 */
class FinanceTaxStatutoryRuleModel
{
    protected $db;
    protected $table = 'finance_tax_statutory_rules';

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function ensureInstalled($companyId, $userId = null)
    {
        $companyId = (int) $companyId;
        $userId = $userId !== null ? (int) $userId : null;

        $this->createRulesTableIfMissing();
        $this->ensureTaxMasterExtras();
        $this->seedLedgerAccounts($companyId, $userId);
        $this->seedDefaultRules($companyId, $userId);
        $this->ensureStandardTaxComponents($companyId, $userId);
    }

    /**
     * Additive 6.6 columns / enum values for standalone tax masters.
     */
    public function ensureTaxMasterExtras()
    {
        if (!$this->db->tableExists($this->table)) {
            return;
        }

        try {
            $this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `rule_type` ENUM('gst','cgst','sgst','igst','gst_cess','tds','tcs','pf','esi','professional_tax','other') NOT NULL DEFAULT 'gst'");
        } catch (\Throwable $e) {
            // Already extended or dialect mismatch — non-fatal.
        }

        if (!$this->db->fieldExists('calculation_mode', $this->table)) {
            try {
                $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `calculation_mode` ENUM('exclusive','inclusive') NOT NULL DEFAULT 'exclusive' AFTER `calculation_base`");
            } catch (\Throwable $e) {
                // Ignore race / concurrent migrate.
            }
        }

        // Reset field cache after ALTER so later fieldExists sees new columns.
        if (method_exists($this->db, 'resetDataCache')) {
            $this->db->resetDataCache();
        }
    }

    protected function createRulesTableIfMissing()
    {
        if ($this->db->tableExists($this->table)) {
            return;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `finance_tax_statutory_rules` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `company_id` INT UNSIGNED NOT NULL,
            `branch_id` INT UNSIGNED DEFAULT NULL,
            `rule_code` VARCHAR(80) NOT NULL,
            `rule_type` ENUM('gst','cgst','sgst','igst','gst_cess','tds','tcs','pf','esi','professional_tax','other') NOT NULL DEFAULT 'gst',
            `rule_name` VARCHAR(180) NOT NULL,
            `module_key` VARCHAR(80) DEFAULT NULL,
            `calculation_base` ENUM('taxable_amount','basic_salary','gross_salary','net_payable','fixed','custom') NOT NULL DEFAULT 'taxable_amount',
            `calculation_mode` ENUM('exclusive','inclusive') NOT NULL DEFAULT 'exclusive',
            `rate_percent` DECIMAL(9,4) NOT NULL DEFAULT 0.0000,
            `employee_rate_percent` DECIMAL(9,4) NOT NULL DEFAULT 0.0000,
            `employer_rate_percent` DECIMAL(9,4) NOT NULL DEFAULT 0.0000,
            `fixed_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `threshold_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `max_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `state_code` VARCHAR(40) DEFAULT NULL,
            `section_code` VARCHAR(80) DEFAULT NULL,
            `hsn_sac` VARCHAR(80) DEFAULT NULL,
            `effective_from` DATE NOT NULL,
            `effective_to` DATE DEFAULT NULL,
            `input_ledger_id` INT UNSIGNED DEFAULT NULL,
            `output_ledger_id` INT UNSIGNED DEFAULT NULL,
            `payable_ledger_id` INT UNSIGNED DEFAULT NULL,
            `expense_ledger_id` INT UNSIGNED DEFAULT NULL,
            `deduction_ledger_id` INT UNSIGNED DEFAULT NULL,
            `receivable_ledger_id` INT UNSIGNED DEFAULT NULL,
            `status` ENUM('active','inactive','draft') NOT NULL DEFAULT 'active',
            `notes` TEXT DEFAULT NULL,
            `created_by` INT UNSIGNED DEFAULT NULL,
            `updated_by` INT UNSIGNED DEFAULT NULL,
            `created_at` DATETIME DEFAULT NULL,
            `updated_at` DATETIME DEFAULT NULL,
            `deleted_at` DATETIME DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_fin_tax_rules_company_code_from` (`company_id`, `rule_code`, `effective_from`),
            KEY `idx_fin_tax_rules_company` (`company_id`),
            KEY `idx_fin_tax_rules_type` (`rule_type`),
            KEY `idx_fin_tax_rules_status` (`status`),
            KEY `idx_fin_tax_rules_effective` (`effective_from`, `effective_to`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $this->db->query($sql);
    }

    protected function seedLedgerAccounts($companyId, $userId = null)
    {
        if (!$this->db->tableExists('finance_gl_accounts')) {
            return;
        }

        $accounts = array(
            array('GSTIN', 'GST Input Credit', 'asset', 'Current Assets'),
            array('GSTPAY', 'GST Payable', 'liability', 'Current Liabilities'),
            array('TDSPAY', 'TDS Payable', 'liability', 'Current Liabilities'),
            array('TCSPAY', 'TCS Payable', 'liability', 'Current Liabilities'),
            array('PFPAY', 'PF Payable', 'liability', 'Current Liabilities'),
            array('ESIPAY', 'ESI Payable', 'liability', 'Current Liabilities'),
            array('PTPAY', 'Professional Tax Payable', 'liability', 'Current Liabilities'),
            array('PFEXP', 'Employer PF Expense', 'expense', 'Employee Cost'),
            array('ESIEXP', 'Employer ESI Expense', 'expense', 'Employee Cost')
        );

        foreach ($accounts as $account) {
            $exists = $this->db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('account_code', $account[0])
                ->where('deleted_at', null)
                ->countAllResults();

            if ((int) $exists > 0) {
                continue;
            }

            $this->db->table('finance_gl_accounts')->insert(array(
                'company_id' => $companyId,
                'branch_id' => null,
                'account_code' => $account[0],
                'account_name' => $account[1],
                'account_type' => $account[2],
                'parent_account' => $account[3],
                'opening_balance' => 0.00,
                'status' => 'active',
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => null,
            ));
        }
    }

    protected function seedDefaultRules($companyId, $userId = null)
    {
        $existing = $this->db->table($this->table)
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->countAllResults();

        if ((int) $existing > 0) {
            return;
        }

        $ledger = array(
            'gst_input' => $this->findLedgerId($companyId, array('GSTIN'), array('GST Input Credit')),
            'gst_payable' => $this->findLedgerId($companyId, array('GSTPAY', 'TAX001'), array('GST Payable', 'GST Output Tax Payable')),
            'tds_payable' => $this->findLedgerId($companyId, array('TDSPAY'), array('TDS Payable')),
            'pf_payable' => $this->findLedgerId($companyId, array('PFPAY'), array('PF Payable')),
            'esi_payable' => $this->findLedgerId($companyId, array('ESIPAY'), array('ESI Payable')),
            'pt_payable' => $this->findLedgerId($companyId, array('PTPAY'), array('Professional Tax Payable')),
            'pf_expense' => $this->findLedgerId($companyId, array('PFEXP'), array('Employer PF Expense')),
            'esi_expense' => $this->findLedgerId($companyId, array('ESIEXP'), array('Employer ESI Expense')),
        );

        $rows = array(
            array(
                'rule_code' => 'GST-18-DEMO',
                'rule_type' => 'gst',
                'rule_name' => 'GST 18% - editable demo rule',
                'module_key' => 'procurement,sales,accounts-payable,accounts-receivable,inventory',
                'calculation_base' => 'taxable_amount',
                'rate_percent' => 18.0000,
                'input_ledger_id' => $ledger['gst_input'],
                'output_ledger_id' => $ledger['gst_payable'],
                'payable_ledger_id' => $ledger['gst_payable'],
                'notes' => 'Default editable GST rule. Confirm rates before production use.'
            ),
            array(
                'rule_code' => 'GST-12-DEMO',
                'rule_type' => 'gst',
                'rule_name' => 'GST 12% - editable demo rule',
                'module_key' => 'procurement,sales,accounts-payable,accounts-receivable,inventory',
                'calculation_base' => 'taxable_amount',
                'rate_percent' => 12.0000,
                'input_ledger_id' => $ledger['gst_input'],
                'output_ledger_id' => $ledger['gst_payable'],
                'payable_ledger_id' => $ledger['gst_payable'],
                'notes' => 'Default editable GST rule. Confirm rates before production use.'
            ),
            array(
                'rule_code' => 'TDS-PAYROLL-DEMO',
                'rule_type' => 'tds',
                'rule_name' => 'Payroll TDS - HRMS calculated amount',
                'module_key' => 'hrms,payroll,payroll-finance',
                'calculation_base' => 'custom',
                'rate_percent' => 0.0000,
                'payable_ledger_id' => $ledger['tds_payable'],
                'deduction_ledger_id' => $ledger['tds_payable'],
                'notes' => 'TDS may be slab/regime based. HRMS can send calculated amount; Finance validates ledger mapping.'
            ),
            array(
                'rule_code' => 'PF-DEMO',
                'rule_type' => 'pf',
                'rule_name' => 'PF employee/employer - editable demo rule',
                'module_key' => 'hrms,payroll,payroll-finance',
                'calculation_base' => 'basic_salary',
                'employee_rate_percent' => 12.0000,
                'employer_rate_percent' => 12.0000,
                'payable_ledger_id' => $ledger['pf_payable'],
                'expense_ledger_id' => $ledger['pf_expense'],
                'deduction_ledger_id' => $ledger['pf_payable'],
                'notes' => 'Editable default for demo. Configure ceiling and applicability before production.'
            ),
            array(
                'rule_code' => 'ESI-DEMO',
                'rule_type' => 'esi',
                'rule_name' => 'ESI employee/employer - editable demo rule',
                'module_key' => 'hrms,payroll,payroll-finance',
                'calculation_base' => 'gross_salary',
                'employee_rate_percent' => 0.7500,
                'employer_rate_percent' => 3.2500,
                'payable_ledger_id' => $ledger['esi_payable'],
                'expense_ledger_id' => $ledger['esi_expense'],
                'deduction_ledger_id' => $ledger['esi_payable'],
                'notes' => 'Editable default for demo. Configure wage ceiling and eligibility before production.'
            ),
            array(
                'rule_code' => 'PT-DEMO',
                'rule_type' => 'professional_tax',
                'rule_name' => 'Professional Tax - editable state rule',
                'module_key' => 'hrms,payroll,payroll-finance',
                'calculation_base' => 'fixed',
                'fixed_amount' => 200.00,
                'payable_ledger_id' => $ledger['pt_payable'],
                'deduction_ledger_id' => $ledger['pt_payable'],
                'notes' => 'Professional tax is state and slab dependent. This is only an editable demo default.'
            ),
        );

        foreach ($rows as $row) {
            $row['company_id'] = $companyId;
            $row['branch_id'] = null;
            $row['effective_from'] = '2026-04-01';
            $row['effective_to'] = null;
            $row['status'] = 'active';
            $row['created_by'] = $userId;
            $row['updated_by'] = $userId;
            $row['created_at'] = date('Y-m-d H:i:s');
            $row['updated_at'] = date('Y-m-d H:i:s');
            $row['deleted_at'] = null;

            $this->db->table($this->table)->insert($row);
        }
    }

    /**
     * Ensure component GST / TCS masters exist (additive; skips existing rule_code).
     */
    protected function ensureStandardTaxComponents($companyId, $userId = null)
    {
        $companyId = (int) $companyId;
        $ledger = array(
            'gst_input' => $this->findLedgerId($companyId, array('GSTIN'), array('GST Input Credit')),
            'gst_payable' => $this->findLedgerId($companyId, array('GSTPAY', 'TAX001'), array('GST Payable', 'GST Output Tax Payable')),
            'tcs_payable' => $this->findLedgerId($companyId, array('TCSPAY'), array('TCS Payable')),
            'tds_payable' => $this->findLedgerId($companyId, array('TDSPAY'), array('TDS Payable')),
        );

        $templates = array(
            array('CGST-9', 'cgst', 'CGST 9% (editable)', 9.0, 'exclusive'),
            array('SGST-9', 'sgst', 'SGST 9% (editable)', 9.0, 'exclusive'),
            array('IGST-18', 'igst', 'IGST 18% (editable)', 18.0, 'exclusive'),
            array('CESS-0', 'gst_cess', 'GST Cess (editable)', 0.0, 'exclusive'),
            array('TCS-1', 'tcs', 'TCS 1% (editable)', 1.0, 'exclusive'),
        );

        $now = date('Y-m-d H:i:s');
        foreach ($templates as $tpl) {
            $exists = $this->db->table($this->table)
                ->where('company_id', $companyId)
                ->where('rule_code', $tpl[0])
                ->where('deleted_at', null)
                ->countAllResults();
            if ((int) $exists > 0) {
                continue;
            }

            $row = array(
                'company_id' => $companyId,
                'branch_id' => null,
                'rule_code' => $tpl[0],
                'rule_type' => $tpl[1],
                'rule_name' => $tpl[2],
                'module_key' => 'accounts-payable,accounts-receivable,procurement,sales',
                'calculation_base' => 'taxable_amount',
                'calculation_mode' => $tpl[4],
                'rate_percent' => $tpl[3],
                'employee_rate_percent' => 0,
                'employer_rate_percent' => 0,
                'fixed_amount' => 0,
                'threshold_amount' => 0,
                'max_amount' => 0,
                'state_code' => '',
                'section_code' => '',
                'hsn_sac' => '',
                'effective_from' => '2026-04-01',
                'effective_to' => null,
                'input_ledger_id' => $ledger['gst_input'],
                'output_ledger_id' => $ledger['gst_payable'],
                'payable_ledger_id' => $tpl[1] === 'tcs' ? $ledger['tcs_payable'] : $ledger['gst_payable'],
                'expense_ledger_id' => null,
                'deduction_ledger_id' => null,
                'receivable_ledger_id' => null,
                'status' => 'active',
                'notes' => 'Standalone tax master template. Confirm rates before production use — not hardcoded in vouchers.',
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            );

            if (!$this->db->fieldExists('calculation_mode', $this->table)) {
                unset($row['calculation_mode']);
            }

            try {
                $this->db->table($this->table)->insert($row);
            } catch (\Throwable $e) {
                log_message('error', 'Finance tax component seed skipped: ' . $e->getMessage());
            }
        }
    }

    protected function findLedgerId($companyId, array $codes, array $names)
    {
        if (!$this->db->tableExists('finance_gl_accounts')) {
            return null;
        }

        $builder = $this->db->table('finance_gl_accounts')
            ->select('id')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->groupStart();

        if (!empty($codes)) {
            $builder->whereIn('account_code', $codes);
        }

        if (!empty($names)) {
            if (!empty($codes)) {
                $builder->orWhereIn('account_name', $names);
            } else {
                $builder->whereIn('account_name', $names);
            }
        }

        $builder->groupEnd();

        $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();
        return !empty($row['id']) ? (int) $row['id'] : null;
    }

    public function getData($companyId)
    {
        $rules = $this->getRules($companyId);

        return array(
            'rules' => $rules,
            'ledgers' => $this->getLedgers($companyId),
            'summary' => $this->getSummary($rules),
            'rule_types' => array(
                array('key' => 'gst', 'label' => 'GST (combined)'),
                array('key' => 'cgst', 'label' => 'CGST'),
                array('key' => 'sgst', 'label' => 'SGST'),
                array('key' => 'igst', 'label' => 'IGST'),
                array('key' => 'gst_cess', 'label' => 'GST Cess'),
                array('key' => 'tds', 'label' => 'TDS'),
                array('key' => 'tcs', 'label' => 'TCS'),
                array('key' => 'pf', 'label' => 'PF'),
                array('key' => 'esi', 'label' => 'ESI'),
                array('key' => 'professional_tax', 'label' => 'Professional Tax'),
                array('key' => 'other', 'label' => 'Other')
            ),
            'calculation_modes' => array(
                array('key' => 'exclusive', 'label' => 'Exclusive (tax on top)'),
                array('key' => 'inclusive', 'label' => 'Inclusive (tax in amount)'),
            ),
            'base_options' => array(
                array('key' => 'taxable_amount', 'label' => 'Taxable Amount'),
                array('key' => 'basic_salary', 'label' => 'Basic Salary'),
                array('key' => 'gross_salary', 'label' => 'Gross Salary'),
                array('key' => 'net_payable', 'label' => 'Net Payable'),
                array('key' => 'fixed', 'label' => 'Fixed Amount'),
                array('key' => 'custom', 'label' => 'Custom / Source Calculated')
            ),
        );
    }

    public function getRules($companyId, array $filters = array())
    {
        $builder = $this->db->table($this->table . ' r')
            ->select('r.*, input_acc.account_name AS input_ledger_name, output_acc.account_name AS output_ledger_name, payable_acc.account_name AS payable_ledger_name, expense_acc.account_name AS expense_ledger_name, deduction_acc.account_name AS deduction_ledger_name, receivable_acc.account_name AS receivable_ledger_name')
            ->join('finance_gl_accounts input_acc', 'input_acc.id = r.input_ledger_id', 'left')
            ->join('finance_gl_accounts output_acc', 'output_acc.id = r.output_ledger_id', 'left')
            ->join('finance_gl_accounts payable_acc', 'payable_acc.id = r.payable_ledger_id', 'left')
            ->join('finance_gl_accounts expense_acc', 'expense_acc.id = r.expense_ledger_id', 'left')
            ->join('finance_gl_accounts deduction_acc', 'deduction_acc.id = r.deduction_ledger_id', 'left')
            ->join('finance_gl_accounts receivable_acc', 'receivable_acc.id = r.receivable_ledger_id', 'left')
            ->where('r.company_id', (int) $companyId)
            ->where('r.deleted_at', null);

        if (!empty($filters['rule_type'])) {
            $builder->where('r.rule_type', (string) $filters['rule_type']);
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $builder->where('r.status', (string) $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('r.rule_code', $search)
                ->orLike('r.rule_name', $search)
                ->orLike('r.hsn_sac', $search)
                ->orLike('r.section_code', $search)
                ->groupEnd();
        }

        if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== null) {
            $branchId = (int) $filters['branch_id'];
            if ($branchId > 0) {
                $builder->groupStart()
                    ->where('r.branch_id', $branchId)
                    ->orWhere('r.branch_id', null)
                    ->groupEnd();
            }
        }

        return $builder->orderBy('r.status', 'ASC')
            ->orderBy('r.rule_type', 'ASC')
            ->orderBy('r.rule_code', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getLedgers($companyId)
    {
        if (!$this->db->tableExists('finance_gl_accounts')) {
            return array();
        }

        return $this->db->table('finance_gl_accounts')
            ->select('id, account_code, account_name, account_type, parent_account, status')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->orderBy('account_type', 'ASC')
            ->orderBy('account_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getSummary(array $rules)
    {
        $summary = array(
            'total' => count($rules),
            'active' => 0,
            'gst' => 0,
            'payroll' => 0,
            'mapped' => 0,
        );

        foreach ($rules as $rule) {
            if ((string) ($rule['status'] ?? '') === 'active') {
                $summary['active']++;
            }
            if ((string) ($rule['rule_type'] ?? '') === 'gst') {
                $summary['gst']++;
            }
            if (in_array((string) ($rule['rule_type'] ?? ''), array('cgst', 'sgst', 'igst', 'gst_cess'), true)) {
                $summary['gst']++;
            }
            if (in_array((string) ($rule['rule_type'] ?? ''), array('tds', 'tcs', 'pf', 'esi', 'professional_tax'), true)) {
                $summary['payroll']++;
            }
            if (!empty($rule['payable_ledger_id']) || !empty($rule['input_ledger_id']) || !empty($rule['output_ledger_id'])) {
                $summary['mapped']++;
            }
        }

        return $summary;
    }

    public function saveRule($companyId, array $payload, $userId = null, $branchId = null)
    {
        $companyId = (int) $companyId;
        $userId = $userId !== null ? (int) $userId : null;
        $branchId = $branchId !== null && (int) $branchId > 0 ? (int) $branchId : null;
        $id = isset($payload['id']) ? (int) $payload['id'] : 0;
        $now = date('Y-m-d H:i:s');

        if (isset($payload['branch_id']) && $payload['branch_id'] !== '' && $payload['branch_id'] !== null) {
            $branchId = (int) $payload['branch_id'] > 0 ? (int) $payload['branch_id'] : null;
        }

        $ruleType = $this->allowedRuleType(isset($payload['rule_type']) ? $payload['rule_type'] : 'gst');
        $ruleCode = strtoupper($this->clean(isset($payload['rule_code']) ? $payload['rule_code'] : ''));
        $ruleName = $this->clean(isset($payload['rule_name']) ? $payload['rule_name'] : '');

        if ($ruleCode === '') {
            throw new RuntimeException('Rule code is required.');
        }
        if ($ruleName === '') {
            throw new RuntimeException('Rule name is required.');
        }

        $effectiveFrom = $this->dateOrDefault(isset($payload['effective_from']) ? $payload['effective_from'] : null, date('Y-m-d'));
        $effectiveTo = $this->dateOrNull(isset($payload['effective_to']) ? $payload['effective_to'] : null);
        if ($effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            throw new RuntimeException('Effective-to date cannot be before effective-from.');
        }

        $data = array(
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'rule_code' => $ruleCode,
            'rule_type' => $ruleType,
            'rule_name' => $ruleName,
            'module_key' => $this->clean(isset($payload['module_key']) ? $payload['module_key'] : ''),
            'calculation_base' => $this->allowedBase(isset($payload['calculation_base']) ? $payload['calculation_base'] : 'taxable_amount'),
            'rate_percent' => $this->money(isset($payload['rate_percent']) ? $payload['rate_percent'] : 0),
            'employee_rate_percent' => $this->money(isset($payload['employee_rate_percent']) ? $payload['employee_rate_percent'] : 0),
            'employer_rate_percent' => $this->money(isset($payload['employer_rate_percent']) ? $payload['employer_rate_percent'] : 0),
            'fixed_amount' => $this->money(isset($payload['fixed_amount']) ? $payload['fixed_amount'] : 0),
            'threshold_amount' => $this->money(isset($payload['threshold_amount']) ? $payload['threshold_amount'] : 0),
            'max_amount' => $this->money(isset($payload['max_amount']) ? $payload['max_amount'] : 0),
            'state_code' => $this->clean(isset($payload['state_code']) ? $payload['state_code'] : ''),
            'section_code' => $this->clean(isset($payload['section_code']) ? $payload['section_code'] : ''),
            'hsn_sac' => $this->clean(isset($payload['hsn_sac']) ? $payload['hsn_sac'] : ''),
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'input_ledger_id' => $this->idOrNull(isset($payload['input_ledger_id']) ? $payload['input_ledger_id'] : null),
            'output_ledger_id' => $this->idOrNull(isset($payload['output_ledger_id']) ? $payload['output_ledger_id'] : null),
            'payable_ledger_id' => $this->idOrNull(isset($payload['payable_ledger_id']) ? $payload['payable_ledger_id'] : null),
            'expense_ledger_id' => $this->idOrNull(isset($payload['expense_ledger_id']) ? $payload['expense_ledger_id'] : null),
            'deduction_ledger_id' => $this->idOrNull(isset($payload['deduction_ledger_id']) ? $payload['deduction_ledger_id'] : null),
            'receivable_ledger_id' => $this->idOrNull(isset($payload['receivable_ledger_id']) ? $payload['receivable_ledger_id'] : null),
            'status' => $this->allowedStatus(isset($payload['status']) ? $payload['status'] : 'active'),
            'notes' => $this->clean(isset($payload['notes']) ? $payload['notes'] : ''),
            'updated_by' => $userId,
            'updated_at' => $now,
        );

        if ($this->db->fieldExists('calculation_mode', $this->table)) {
            $data['calculation_mode'] = $this->allowedCalculationMode(isset($payload['calculation_mode']) ? $payload['calculation_mode'] : 'exclusive');
        }

        if ($id > 0) {
            $existing = $this->db->table($this->table)
                ->where('id', $id)
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if (empty($existing)) {
                throw new RuntimeException('Tax/statutory rule not found.');
            }

            unset($data['company_id']);
            $this->db->table($this->table)->where('id', $id)->update($data);
            return $this->getRule($companyId, $id);
        }

        $data['created_by'] = $userId;
        $data['created_at'] = $now;
        $data['deleted_at'] = null;

        $this->db->table($this->table)->insert($data);
        $insertId = (int) $this->db->insertID();
        return $this->getRule($companyId, $insertId);
    }

    public function getRule($companyId, $id)
    {
        $rows = $this->getRules($companyId, array());
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === (int) $id) {
                return $row;
            }
        }
        return null;
    }

    public function deactivateRule($companyId, $id, $userId = null)
    {
        $existing = $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (empty($existing)) {
            throw new RuntimeException('Tax/statutory rule not found.');
        }

        $this->db->table($this->table)->where('id', (int) $id)->update(array(
            'status' => 'inactive',
            'updated_by' => $userId !== null ? (int) $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        return true;
    }

    public function calculatePreview($companyId, array $payload)
    {
        $ruleId = isset($payload['rule_id']) ? (int) $payload['rule_id'] : 0;
        if ($ruleId <= 0) {
            throw new RuntimeException('rule_id is required for preview.');
        }

        $rule = $this->getRule($companyId, $ruleId);
        if (empty($rule)) {
            throw new RuntimeException('Tax/statutory rule not found.');
        }

        $baseAmount = $this->money(isset($payload['base_amount']) ? $payload['base_amount'] : 0);
        $fixed = (float) ($rule['fixed_amount'] ?? 0);
        $rate = (float) ($rule['rate_percent'] ?? 0);
        $employeeRate = (float) ($rule['employee_rate_percent'] ?? 0);
        $employerRate = (float) ($rule['employer_rate_percent'] ?? 0);
        $mode = $this->allowedCalculationMode(isset($rule['calculation_mode']) ? $rule['calculation_mode'] : 'exclusive');
        $threshold = (float) ($rule['threshold_amount'] ?? 0);

        if ($threshold > 0 && $baseAmount < $threshold) {
            return array(
                'rule' => $rule,
                'base_amount' => $baseAmount,
                'taxable_base' => $baseAmount,
                'tax_amount' => 0.0,
                'employee_amount' => 0.0,
                'employer_amount' => 0.0,
                'total_amount' => 0.0,
                'calculation_mode' => $mode,
                'threshold_applied' => true,
                'note' => 'Base amount is below rule threshold; no tax calculated.',
            );
        }

        if ($fixed > 0) {
            $taxAmount = round($fixed, 2);
            $taxableBase = $baseAmount;
        } elseif ($mode === 'inclusive' && $rate > 0) {
            $taxableBase = round($baseAmount / (1 + ($rate / 100)), 2);
            $taxAmount = round($baseAmount - $taxableBase, 2);
        } else {
            $taxableBase = $baseAmount;
            $taxAmount = round(($baseAmount * $rate) / 100, 2);
        }

        $employeeAmount = round(($baseAmount * $employeeRate) / 100, 2);
        $employerAmount = round(($baseAmount * $employerRate) / 100, 2);

        $maxAmount = (float) ($rule['max_amount'] ?? 0);
        if ($maxAmount > 0 && $taxAmount > $maxAmount) {
            $taxAmount = round($maxAmount, 2);
        }

        return array(
            'rule' => $rule,
            'base_amount' => $baseAmount,
            'taxable_base' => $taxableBase,
            'tax_amount' => $taxAmount,
            'employee_amount' => $employeeAmount,
            'employer_amount' => $employerAmount,
            'total_amount' => round($taxAmount + $employeeAmount + $employerAmount, 2),
            'calculation_mode' => $mode,
            'threshold_applied' => false,
        );
    }

    protected function clean($value)
    {
        return trim((string) $value);
    }

    protected function money($value)
    {
        if ($value === null || $value === '') {
            return 0.00;
        }
        return round((float) $value, 4);
    }

    protected function idOrNull($value)
    {
        $id = (int) $value;
        return $id > 0 ? $id : null;
    }

    protected function dateOrDefault($value, $default)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $default;
        }
        return substr($value, 0, 10);
    }

    protected function dateOrNull($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        return substr($value, 0, 10);
    }

    protected function allowedRuleType($value)
    {
        $value = strtolower(trim((string) $value));
        $allowed = array('gst', 'cgst', 'sgst', 'igst', 'gst_cess', 'tds', 'tcs', 'pf', 'esi', 'professional_tax', 'other');
        return in_array($value, $allowed, true) ? $value : 'gst';
    }

    protected function allowedCalculationMode($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('exclusive', 'inclusive'), true) ? $value : 'exclusive';
    }

    protected function allowedBase($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('taxable_amount', 'basic_salary', 'gross_salary', 'net_payable', 'fixed', 'custom'), true) ? $value : 'taxable_amount';
    }

    protected function allowedStatus($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('active', 'inactive', 'draft'), true) ? $value : 'active';
    }
}
